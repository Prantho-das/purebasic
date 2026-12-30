<?php

namespace App\Http\Controllers;

use App\Support\StudentPassword;
use App\Otp\Otp;
use App\BatchPromotion;
use App\BatchStudent;
use App\Chapter;
use App\LectureSheet;
use App\Membership;
use App\Paidmember;
use App\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Image;
use Mail;
use Session;
use Illuminate\Support\Facades\Validator;

class StudentController extends Controller
{
    public function register()
    {
        // Same page as login, with the registration tab open
        return view('website.login', ['startRegister' => true]);
    }

    public function register_form(Request $request)
    {

        // Replace the $this->validate() call with manual validation
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:students,email',
            'mobile' => 'required|unique:students,mobile',
            'password' => 'required|min:6|confirmed',
            'country' => 'required'
        ], [
            'name.required' => 'plase enter your name',
            'email.required' => 'plase enter your email',
            'email.unique' => 'This email already exist',
            'mobile.required' => 'plase enter your mobile',
            'mobile.unique' => 'This mobile already exist',
            'password.required' => 'plase enter password',
            'password.confirmed' => 'password did not match',
        ]);

        if ($validator->fails()) {

            // Redirect to a new URL with a new parameter (e.g., 'error=1') and flash old input/errors
            return redirect('/student/login?registration=fail')
                ->withErrors($validator)
                ->withInput($request->except('password')); // Exclude password from old input for security
        }
        $data = $request->only(['name', 'email', 'mobile', 'country']);

        $data['otp'] = rand(1000, 9999);
        $data['password'] = StudentPassword::make($request->password);

        //dd($data);
        $student = Student::create($data);

        // SMS OTP only for BD User
        if ($request->country == 'Bangladesh') {
            $otp = new Otp;
            $otp->otp($student);
            // // return $otp;
        } else {
            Mail::send('website.mail.otp', ['otp' => $data['otp']], function ($mail) use ($request) {
                $mail->from(config('mail.from.address'), config('mail.from.name'));
                $mail->to($request->email)->subject('Purebasic Registration OTP!');
            });
        }

        if ($student) {
            session()->flash('success', 'Registration request successful, Please verify your account');

            return redirect('/student/otp/' . $student->id . '/reg');
        } else {
            return back();
        }
    }

    public function password($id, $method)
    {
        $student = Student::where('id', $id)->first();
        return view('website.password', compact('student', 'method'));
    }

    public function password_verify(Request $request, $id, $method)
    {
        $this->validate($request, [
            'password' => 'required',
        ]);

        $student = Student::where('id', $id)->first() ?? abort(404);

        if (StudentPassword::verify($student, $request->password)) {
            // No login code for this student (Admin → Students → Login code): logged in now
            if (!\App\Support\LoginCode::required($student)) {
                return $this->finishLogin($student, $request);
            }
            $loginOTP = rand(1000, 9999);

            $update = Student::where('id', $student->id)->update([
                'otp' => $loginOTP,
            ]);

            if ($method == 'phone') {
                $otp = new Otp;
                $otp->otp($id);
            }  /* else{
                  Mail::send('website.mail.otp', ['otp' => $loginOTP], function ($mail) use ($student) {
                      $mail->from('contact@purebasic.com.bd');
                      $mail->to($student->email)->subject('Purebasic Login OTP!');
                  });
              }*/

            return redirect('/student/otp/' . $id . '/login');
        } else {
            session()->flash('error', 'Password not matched !');
            return redirect()->back();
        }
    }

    public function otp($id, $is_login)
    {
        $student = Student::where('id', $id)->first();
        $number = $student->mobile;
        $otp = $student->otp;
        $otpRequired = $student->otp_required;
        return view('website.otp', compact('student', 'is_login', 'number', 'otp', 'otpRequired', 'id'));
    }

    public function otp_verify(Request $request, $id, $is_login)
    {
        $this->validate($request, [
            'otp' => 'required',
        ]);

        $student = Student::where('id', $id)->first() ?? abort(404);

        if ((string) $student->otp !== '' && $student->otp == $request->otp) {
            return $this->finishLogin($student, $request, $is_login == 'reg');
        } else {
            session()->flash('error', 'Your Otp Invalid !');
            return redirect()->back();
        }
    }

    /**
     * Log the student in: device check (refused before any login token is made), a new login
     * token, the session, then back to where they were going (e.g. the Enroll they clicked).
     * Used after a correct login code, and after a correct password when no code is needed.
     */
    private function finishLogin($student, Request $request, $registering = false)
    {
        if ($refused = \App\Support\StudentDevice::check($student->id, $request)) {
            return redirect('/student/login')->with('error', $refused);
        }
        $student->api_token = Str::random(60);
        $student->otp = null;
        if ($registering) {
            $student->student_id = $this->generateStudentID($student->id);
        }
        $student->save();
        $this->make_student_login($student);
        return redirect(\App\Support\StudentIntended::pull('/home'));
    }

    private function make_student_login($student)
    {
        Session::put('id', $student->id);
        Session::put('login_type', 'student');
        Session::put('is_student_login', true);
        Session::put('name', $student->name);
        Session::put('api_token', $student->api_token);
        Session::put('student_info', $student->toArray());
    }

    public function login()
    {
        return view('website.login');
    }

    /**
     * Forgot password
     */
    public function resetPassword()
    {
        return view('website.reset_password');
    }

    public function resetOtp(Request $request)
    {
        $this->validate($request, [
            'email' => ['required']
        ]);

        $email = $request->email;

        $is_email = False;
        // Check email or mobile number
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $is_email = True;
        }

        if ($is_email) {
            $login = Student::where('email', $email)->where('status', 1)->first();
        } else {
            $login = Student::where('mobile', $email)->where('status', 1)->first();
        }

        if ($login) {
            // Asking again before the wait is over keeps the code already sent
            if ($this->resetCodeWait($login->id) === 0) {
                $this->sendResetCode($login, $is_email);
            }

            return redirect('/student/reset_otp/' . $login->id . '/reset_password');
        } else {
            Session::flash('error', 'OTP is not valid');
            return back();
        }
    }

    /** Seconds a student waits before asking for another password reset code. */
    const RESET_CODE_WAIT = 120;

    public function showResetPassword($id)
    {
        // Opening or refreshing this page never sends a code; only resetOtp and resendResetOtp do
        if (session('reset_code.id') != $id) {
            return redirect()->route('reset_password');
        }

        $student = Student::where('id', $id)->first() ?? abort(404);
        $wait = $this->resetCodeWait($id);
        return view('website.reset_otp', compact('student', 'wait'));
    }

    public function resendResetOtp($id)
    {
        if (session('reset_code.id') != $id) {
            return redirect()->route('reset_password');
        }

        $student = Student::where('id', $id)->where('status', 1)->first() ?? abort(404);
        if ($this->resetCodeWait($id) === 0) {
            $this->sendResetCode($student, session('reset_code.by_email'));
            session()->flash('success', 'We sent you a new code. The old one no longer works.');
        }

        return redirect()->route('set_opt_password', $id);
    }

    /** Seconds left before this visitor can ask for another reset code; 0 = can ask now. */
    private function resetCodeWait($id)
    {
        if (session('reset_code.id') != $id) {
            return 0;
        }

        return max(0, session('reset_code.sent_at') + self::RESET_CODE_WAIT - Carbon::now()->timestamp);
    }

    /** New reset code by SMS, and by email too when the student typed an email address. */
    private function sendResetCode($student, $byEmail)
    {
        $student->otp = rand(1000, 9999);
        $student->save();

        app(Otp::class)->otp($student->id);
        if ($byEmail) {
            Mail::send('website.mail.otp', ['otp' => $student->otp], function ($mail) use ($student) {
                $mail->from('contact@purebasic.com.bd');
                $mail->to($student->email)->subject('Purebasic Password Reset OTP!');
            });
        }

        session(['reset_code' => ['id' => $student->id, 'sent_at' => Carbon::now()->timestamp, 'by_email' => (bool) $byEmail]]);
    }

    public function submitResetPass(Request $request, $id)
    {
        $this->validate($request, [
            'otp' => 'required',
            'password' => 'required|confirmed'
        ], [
            'otp.required' => 'plase enter OTP',
            'password.required' => 'plase enter password',
            'password.confirmed' => 'password did not match',
        ]);

        $student = Student::where('id', $id)->first() ?? abort(404);
        if ($student->otp == $request->otp) {
            $student_verify = Student::where('id', $id)->where('otp', $request->otp)->update([
                'otp' => NULL,
                'password' => StudentPassword::make($request->password)
            ]);

            session()->forget('reset_code');
            session()->flash('success', 'Password reset successfully please login');
            return redirect('/student/login');
        } else {
            session()->flash('error', 'Your Otp Invalid !');
            return redirect()->back();
        }
    }

    public function loginSubmit(Request $request)
    {
        /*$this->validate($request, [
            'email' => ['required'],
            'password' => ['required','min:6'],
        ]);*/
        $this->validate($request, [
            'email' => ['required'],
        ]);
        $email = $request->email;
        // $password = md5($request->password);

        $is_email = False;
        // Check email or mobile number
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $is_email = True;
        }

        if ($is_email) {
            $login = Student::where('email', $email)->where('status', '!=', '0')->first(); // archived students (status 0) cannot log in
            $method = 'email';
        } else {
            $login = Student::where('mobile', $email)->where('status', '!=', '0')->first(); // archived students (status 0) cannot log in
            $method = 'phone';
        }

        $loginOTP = rand(1000, 9999);

        if ($login) {
            // Refused devices are told now, before a login code is sent
            if ($refused = \App\Support\StudentDevice::check($login->id, $request, false)) {
                return redirect('/student/login')->with('error', $refused)->withInput($request->only('email'));
            }
            $isPassword = Student::where('id', $login->id)->value('password');

            if (!is_null($isPassword)) {
                return redirect('/student/password/' . $login->id . '/login/' . $method);
            }

            $update = Student::where('id', $login->id)->update([
                'otp' => $loginOTP,
            ]);

            if (!$is_email) {
                $otp = new Otp;
                $otp->otp($login->id);
            } else {
                Mail::send('website.mail.otp', ['otp' => $loginOTP], function ($mail) use ($login) {
                    $mail->from('contact@purebasic.com.bd');
                    $mail->to($login->email)->subject('Purebasic Login OTP!');
                });
            }

            return redirect('/student/otp/' . $login->id . '/login');
        } else {
            $registrationData = [];

            if ($is_email) {
                $registrationData['email'] = $request->email;
            } else {
                $registrationData['mobile'] = $request->email;
            }

            $registrationData['otp'] = $loginOTP;
            $student = Student::insertGetId($registrationData);

            // SMS OTP only for BD User
            if (!$is_email) {
                $otp = new Otp;
                $otp->otp($student);
            } else {
                Mail::send('website.mail.otp', ['otp' => $registrationData['otp']], function ($mail) use ($request) {
                    $mail->from(config('mail.from.address'), config('mail.from.name'));
                    $mail->to($request->email)->subject('Purebasic Registration OTP!');
                });
            }

            return redirect('/student/otp/' . $student . '/reg');
        }
    }

    public function logout()
    {
        Session::flush();
        return redirect('/home');
    }

    public function profile($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/home');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/home');
        }

        $courses = BatchStudent::where('student_id', $id)->with('course')->latest('updated_at')->get()->chunk(3);

        return view('user.student_profile', compact('profile', 'courses'));
    }

    public function profileUp(Request $request)
    {
        // Always the signed-in student: the form's hidden "id" used to let anyone edit any profile.
        $id = session('id');
        $current = Student::find($id);
        if (!$current) {
            return redirect()->route('login');
        }
        if ($request->filled('id') && (string) $request->input('id') !== (string) $id) {
            return back()->with('error', 'You can only edit your own profile.');
        }

        $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'mobile' => 'nullable|string|max:30',
            'photo' => 'nullable|file|max:4096',
        ]);

        // Mobile and e-mail are login names: refuse a change to one another account already uses.
        foreach (['mobile' => 'mobile number', 'email' => 'e-mail address'] as $field => $label) {
            $value = trim((string) $request->input($field));
            if ($value !== '' && $value !== (string) $current->{$field}
                && Student::where($field, $value)->where('id', '!=', $id)->exists()) {
                return back()->withInput()->withErrors([$field => "This {$label} is already used by another account."]);
            }
        }

        $data = [];
        $data['name'] = $request->name;
        $data['email'] = $request->email;
        $data['mobile'] = $request->mobile;
        $data['gender'] = $request->gender;
        $data['birth'] = $request->birth;
        $data['position'] = $request->position;
        $data['qualification'] = $request->qualification;
        $data['BMDC'] = $request->BMDC;
        // The profile form has no group field: setting batch_id from it blanked the student's batch on every save
        if ($request->filled('group')) {
            $data['batch_id'] = $request->group;
        }
        $data['medical'] = $request->medical;
        $data['batch'] = $request->batch;
        $data['sessionn'] = $request->sessionn;
        $data['levell'] = $request->levell;
        $data['fb'] = $request->fb;
        $data['address'] = $request->address;
        $data['country'] = trim((string) $request->country) !== '' ? trim($request->country) : 'Bangladesh'; // the default country
        $data['whatsapp_number'] = $request->whatsapp_number;

        if ($request->hasFile('photo')) {
            $imageName = \App\Support\SafeUpload::image($request->file('photo'), 'uploads/user', 'lc_image', 'photo');

            $data['photo'] = $imageName;
        }

        $profile = Student::where('id', $id)->update($data);
        if ($profile) {
            session()->flash('profile', 'value');
            return redirect('/student/profile/' . $id);
        } else {
            return back();
        }
    }

    public function batchEnroll($id)
    {
        /** Check is user loign or not, if not login redirect to registration */
        if (!session::has('id')) {
            \App\Support\StudentIntended::remember(request());
            return redirect('student/login');
        }

        $batch_info = Membership::where('id', $id)->first();

        if (empty($batch_info)) {
            session()->flash('error', 'Batch not found');
            return redirect('/home');
        }

        $current_date = date('Y-m-d H:i:s');
        $has_promotions = BatchPromotion::where('batch_id', $id)->where('status', 1)->whereRaw("'$current_date' between start_at and end_at")->first();

        if ($has_promotions) {
            $batch_info->promotion_active = True;
            $batch_info->payable_amount = $has_promotions->payable_amount;
        } else {
            $batch_info->promotion_active = False;
            $batch_info->payable_amount = $batch_info->ammount;
        }

        /** enrol for batch and store payment data */
        // Latest enrolment of any status (0 pending, 1 approved, 2 rejected/blocked), so a blocked student can't start a new one
        $has_enrolled = BatchStudent::where('student_id', session()->get('id'))->where('batch_id', $id)->whereIn('enroll_status', [0, 1, 2])->latest('id')->first();
        // $has_enrolled =  BatchStudent::where('student_id',session()->get('id'))->where('batch_id',$id)->whereIn('enroll_status',[0,1])->whereRaw("'$current_date' between subscription_start and subndscription_end")->first();
        if ($has_enrolled) {
            // Payment approval pending
            if ($has_enrolled->enroll_status == 0) {
                if (($has_enrolled->payable - $has_enrolled->paid) > 0) {
                    session()->flash('error', 'You have already enrolled for this course, Please make sure your payment');
                    return redirect('/updateInfo/' . session()->get('id') . '/batch/' . $id);
                }

                session()->flash('error', 'You have already enrolled for this course, Please wait for payment approval');
                return redirect('/student/profile/' . session()->get('id'));
            } elseif ($has_enrolled->enroll_status == 2) {
                // Rejected or blocked by an admin: leave it as it is
                session()->flash('error', 'Your enrolment have been blocked for this course, Please contact with Purebasic admin');
                return redirect('/student/profile/' . session()->get('id'));
            } elseif (empty($has_enrolled->subscription_end) || $has_enrolled->subscription_end >= $current_date) {
                // Approved and still running (or approved without an end date): nothing to do
                session()->flash('error', 'You have already subscribed for this course');
                return redirect('/student/profile/' . session()->get('id'));
            } else {
                // Approved but the subscription has ended: renew. The status stays approved,
                // so the student keeps access until the renewal payment is approved.
                $has_enrolled->updated_at = date('Y-m-d H:i:s');
                $has_enrolled->updated_by = session()->get('id');
                $has_enrolled->save();
            }
        } else {
            // New Enrollment
            $has_enrolled = new BatchStudent();
            $has_enrolled->student_id = session()->get('id');
            $has_enrolled->batch_id = $id;
            $has_enrolled->fees = $batch_info->ammount;
            $has_enrolled->payable = $batch_info->payable_amount;
            $has_enrolled->paid = 0;
            $has_enrolled->enroll_at = date('Y-m-d H:i:s');
            $has_enrolled->enroll_status = 0;
            $has_enrolled->created_at = date('Y-m-d H:i:s');
            $has_enrolled->created_by = session()->get('id');
            $has_enrolled->save();
            session()->flash('success', 'You have successfully enrolled, choose & pay for your subscription');
        }

        return redirect('/updateInfo/' . session()->get('id') . '/batch/' . $id);
    }

    /**
     * "Your details" step between Enroll and payment (/updateInfo/{student}/batch/{batch}), also used
     * before a clinical case (/updateInfo/{student}/case/{case}). Asks only for what the account is
     * missing, plus WhatsApp (and a courier address when the batch sends lecture notes).
     * Only the logged-in student's own account: the student id in the address is checked.
     */
    public function updateInfo($userId, $type, $id)
    {
        if ((int) session()->get('id') !== (int) $userId) {
            return redirect('/updateInfo/' . session()->get('id') . '/' . $type . '/' . $id);
        }
        abort_unless(in_array($type, ['batch', 'case'], true), 404);

        $student = Student::where('status', 1)->where('id', $userId)->first() ?? abort(404);

        if ($type == 'case') {
            $clinical_case = LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);
            if (!empty($student->password)) {
                return view('website.case_subscription', compact('clinical_case', 'userId'));
            }
            $batch = null;
            $courier = 0;
            $title = $clinical_case->title ?? 'Clinical case';
        } else {
            $batch = Membership::where('id', $id)->first() ?? abort(404);
            $courier = (int) $batch->courier;
            $title = $batch->plan;
        }

        $enrolment = $type == 'batch'
            ? BatchStudent::where('student_id', $userId)->where('batch_id', $id)->latest('id')->first()
            : null;

        return view('website.updateInfo', compact('student', 'userId', 'type', 'id', 'courier', 'batch', 'title', 'enrolment'));
    }

    public function postUpdateInfo($userId, $type, $id, Request $request)
    {
        if ((int) session()->get('id') !== (int) $userId) {
            session()->flash('error', 'Unauthorized access');
            return redirect('/student/profile/' . session()->get('id'));
        }
        abort_unless(in_array($type, ['batch', 'case'], true), 404);

        $student = Student::where('status', 1)->where('id', $userId)->first() ?? abort(404);
        $courier = $type == 'batch' ? (int) (Membership::where('id', $id)->value('courier') ?? abort(404)) : 0;
        if ($type == 'case') {
            LectureSheet::where('id', $id)->where('status', 1)->first() ?? abort(404);
        }

        // Fields the account already has are not asked for and cannot be changed here
        // (phone and e-mail are the login: they change on the profile page).
        $rules = ['whatsapp_number' => ['required', 'string', 'regex:/^\+?[0-9][0-9 \-]{5,19}$/']];
        if (empty($student->name)) {
            $rules['name'] = 'required|string|max:255';
        }
        if (empty($student->mobile)) {
            $rules['phone_number'] = ['required', 'string', 'regex:/^\+?[0-9][0-9 \-]{5,19}$/', 'unique:students,mobile,' . $student->id];
        }
        if (empty($student->email)) {
            $rules['email'] = 'required|email|max:255|unique:students,email,' . $student->id;
        }
        if (empty($student->password)) {
            $rules['password'] = 'required|string|min:6|max:100|confirmed';
        }
        if ($courier == 1) {
            $rules['address'] = 'nullable|string|max:500';
        }

        $data = $request->validate($rules, [
            'whatsapp_number.required' => 'Please enter your WhatsApp number.',
            'whatsapp_number.regex'    => 'Enter a WhatsApp number with digits only, for example 01712345678 or +8801712345678.',
            'phone_number.regex'       => 'Enter a phone number with digits only, for example 01712345678.',
            'phone_number.unique'      => 'This phone number is already used by another account. Log in with it or use a different number.',
            'email.unique'             => 'This e-mail address is already used by another account.',
            'password.min'             => 'The password must be at least 6 characters.',
            'password.confirmed'       => 'The two passwords do not match.',
        ]);

        $update = ['whatsapp_number' => trim($data['whatsapp_number'])];
        if (isset($data['name'])) $update['name'] = trim($data['name']);
        if (isset($data['phone_number'])) $update['mobile'] = preg_replace('/[ \-]/', '', $data['phone_number']);
        if (isset($data['email'])) $update['email'] = trim($data['email']);
        if (isset($data['password'])) $update['password'] = StudentPassword::make($data['password']);
        if ($courier == 1 && trim((string) ($data['address'] ?? '')) !== '') $update['address'] = trim($data['address']);

        DB::table('students')->where('id', $userId)->update($update);
        if (isset($update['name'])) {
            Session::put('name', $update['name']);
        }

        if ($type == 'batch') {
            return redirect('/payment/' . $id);
        }
        $clinical_case = LectureSheet::where('id', $id)->where('status', 1)->first();
        return view('website.case_subscription', compact('clinical_case', 'userId'));
    }

    public function old_batchEnroll($id)
    {
        /** Check is user loign or not, if not login redirect to registration */
        if (!session::has('id')) {
            \App\Support\StudentIntended::remember(request());
            return redirect('student/login');
        }

        $batch_info = Membership::where('id', $id)->first();

        if (empty($batch_info)) {
            session()->flash('error', 'Batch not found');
            return redirect('/home');
        }

        $current_date = date('Y-m-d H:i:s');
        $has_promotions = BatchPromotion::where('batch_id', $id)->where('status', 1)->whereRaw("'$current_date' between start_at and end_at")->first();

        if ($has_promotions) {
            $batch_info->promotion_active = True;
            $batch_info->payable_amount = $has_promotions->payable_amount;
        } else {
            $batch_info->promotion_active = False;
            $batch_info->payable_amount = $batch_info->ammount;
        }

        /** enrol for batch and store payment data */
        // Latest enrolment of any status (0 pending, 1 approved, 2 rejected/blocked), so a blocked student can't start a new one
        $has_enrolled = BatchStudent::where('student_id', session()->get('id'))->where('batch_id', $id)->whereIn('enroll_status', [0, 1, 2])->latest('id')->first();
        // $has_enrolled =  BatchStudent::where('student_id',session()->get('id'))->where('batch_id',$id)->whereIn('enroll_status',[0,1])->whereRaw("'$current_date' between subscription_start and subscription_end")->first();
        if ($has_enrolled) {
            // Payment approval pending
            if ($has_enrolled->enroll_status == 0) {
                if (($has_enrolled->payable - $has_enrolled->paid) > 0) {
                    session()->flash('error', 'You have already enrolled for this course, Please make sure your payment');
                    return redirect('/payment/' . $id);
                }

                session()->flash('error', 'You have already enrolled for this course, Please wait for payment approval');
                return redirect('/student/profile/' . session()->get('id'));
            } elseif ($has_enrolled->enroll_status == 2) {
                // Rejected or blocked by an admin: leave it as it is
                session()->flash('error', 'Your enrolment have been blocked for this course, Please contact with Purebasic admin');
                return redirect('/student/profile/' . session()->get('id'));
            } elseif (empty($has_enrolled->subscription_end) || $has_enrolled->subscription_end >= $current_date) {
                // Approved and still running (or approved without an end date): nothing to do
                session()->flash('error', 'You have already subscribed for this course');
                return redirect('/student/profile/' . session()->get('id'));
            } else {
                // Approved but the subscription has ended: renew. The status stays approved,
                // so the student keeps access until the renewal payment is approved.
                $has_enrolled->updated_at = date('Y-m-d H:i:s');
                $has_enrolled->updated_by = session()->get('id');
                $has_enrolled->save();
            }
        } else {
            // New Enrollment
            $has_enrolled = new BatchStudent();
            $has_enrolled->student_id = session()->get('id');
            $has_enrolled->batch_id = $id;
            $has_enrolled->fees = $batch_info->ammount;
            $has_enrolled->payable = $batch_info->payable_amount;
            $has_enrolled->paid = 0;
            $has_enrolled->enroll_at = date('Y-m-d H:i:s');
            $has_enrolled->enroll_status = 0;
            $has_enrolled->created_at = date('Y-m-d H:i:s');
            $has_enrolled->created_by = session()->get('id');
            $has_enrolled->save();
            session()->flash('success', 'You have successfully enrolled, choose & pay for your subscription');
        }
        return redirect('/old_payment/' . $id);
    }

    public function moduleSubcategoryEnroll($id, $module_id, $subcategory_id)
    {
        /** Check is user loign or not, if not login redirect to registration */
        if (!session::has('id')) {
            \App\Support\StudentIntended::remember(request());
            return redirect('student/login');
        }

        $batch_info = Membership::where('id', $id)->first();
        $fee = Chapter::where('id', $subcategory_id)->where('cat_id', $module_id)->where('status', 1)->value('fee');

        if (empty($batch_info)) {
            session()->flash('error', 'Batch not found');
            return redirect('/home');
        }

        $current_date = date('Y-m-d H:i:s');

        /** enrol for batch and store payment data */
        $has_enrolled = BatchStudent::where('student_id', session()->get('id'))->where('batch_id', $id)->where('module_id', $module_id)->where('module_subcategory_id', $subcategory_id)->whereIn('enroll_status', [0, 1, 2])->latest('id')->first();

        if ($has_enrolled && $has_enrolled->enroll_status == 2) {
            // Rejected or blocked by an admin: no new enrolment
            session()->flash('error', 'Your enrolment have been blocked for this course, Please contact with Purebasic admin');
            return redirect('/student/profile/' . session()->get('id'));
        }

        if (!$has_enrolled) {
            // New Enrollment
            $has_enrolled = new BatchStudent();
            $has_enrolled->student_id = session()->get('id');
            $has_enrolled->batch_id = $id;
            $has_enrolled->module_id = $module_id;
            $has_enrolled->module_subcategory_id = $subcategory_id;
            $has_enrolled->fees = $fee;
            $has_enrolled->payable = $fee;
            $has_enrolled->paid = 0;
            $has_enrolled->enroll_at = date('Y-m-d H:i:s');
            $has_enrolled->enroll_status = 0;
            $has_enrolled->created_at = date('Y-m-d H:i:s');
            $has_enrolled->created_by = session()->get('id');
            $has_enrolled->save();
            session()->flash('success', 'You have successfully enrolled, choose & pay for your subscription');
        }
        return redirect('/payment/batch/' . $id . '/module/' . $module_id . '/subcategory/' . $subcategory_id);
    }

    function liveClass($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/home');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/home');
        }

        $enrolledBatches = DB::table('batch_students as a')
            ->join('batchpackages as b', function ($joinOne) {
                $joinOne->on('a.batch_id', '=', 'b.batch_id');
            })
            ->where('a.student_id', '=', $id)
            ->where('a.enroll_status', 1)
            ->where('a.subscription_end', '>=', NOW())
            ->select('a.batch_id', 'a.subscription_end', 'b.title', 'b.fild_9')
            ->latest('a.enroll_at')
            ->get();

        return view('user.live_class_by_user', compact('profile', 'enrolledBatches'));
    }

    function lecture($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/home');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();

        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/home');
        }

        $enrolledBatches = DB::table('batch_students as a')
            ->join('batchpackages as b', function ($joinOne) {
                $joinOne->on('a.batch_id', '=', 'b.batch_id');
            })
            ->where('a.student_id', '=', $id)
            ->where('a.enroll_status', 1)
            ->where('a.subscription_end', '>=', NOW())
            ->select('a.batch_id', 'a.subscription_end', 'b.title', 'b.fild_5')
            ->latest('a.enroll_at')
            ->get();

        return view('user.lecture_by_user', compact('profile', 'enrolledBatches'));
    }

    function discussion($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/home');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/home');
        }

        $enrolledBatches = DB::table('batch_students as a')
            ->join('batchpackages as b', function ($joinOne) {
                $joinOne->on('a.batch_id', '=', 'b.batch_id');
            })
            ->where('a.student_id', '=', $id)
            ->where('a.enroll_status', 1)
            ->where('a.subscription_end', '>=', NOW())
            ->select('a.batch_id', 'a.subscription_end', 'b.title', 'b.fild_6')
            ->latest('a.enroll_at')
            ->get();

        return view('user.discussion_by_user', compact('profile', 'enrolledBatches'));
    }

    function exam($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/home');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/home');
        }

        $enrolledBatches = DB::table('batch_students as a')
            ->join('batchpackages as b', function ($joinOne) {
                $joinOne->on('a.batch_id', '=', 'b.batch_id');
            })
            ->where('a.student_id', '=', $id)
            ->where('a.enroll_status', 1)
            ->where('a.subscription_end', '>=', NOW())
            ->select('a.batch_id', 'a.subscription_end', 'b.title')
            ->latest('a.enroll_at')
            ->get();

        return view('user.exam_by_user', compact('profile', 'enrolledBatches'));
    }

    function paymentHistory($id)
    {
        if (session()->get('id') != $id) {
            Session::flash('error', 'Unauthorized access');
            return redirect('/home');
        }

        $profile = Student::where('status', 1)->where('id', $id)->first();
        if (empty($profile)) {
            Session::flush('error', 'No user found');
            return redirect('/home');
        }

        // Payment history is a tab of the profile now. bKash sends students here after a failed or
        // cancelled payment with a message, so keep it for the next page.
        session()->reflash();
        return redirect('/student/profile/' . $id . '#payments');
    }

    /** After a bKash payment: what was bought, the access period and the next steps. */
    function paymentCompleted()
    {
        $studentId = session()->get('id');
        $enrolments = DB::table('batch_students')->where('student_id', $studentId)->where('enroll_status', 1);
        // The enrolment this payment activated (set by the bKash callback), else the latest one changed
        $e = session()->has('enrolment')
            ? (clone $enrolments)->where('id', session('enrolment'))->first()
            : null;
        $e = $e ?: $enrolments->orderBy('updated_at', 'desc')->orderBy('id', 'desc')->first();

        $done = null;
        if ($e) {
            $batch = DB::table('memberships')->where('id', $e->batch_id)->first();
            $payment = $e->reference
                ? DB::table('batch_subscription_history')->where('student_id', $studentId)->where('reference_id', $e->reference)->orderBy('id', 'desc')->first()
                : null;
            $done = (object) [
                'batchId' => $e->batch_id,
                'name' => $batch ? \App\Batchpackage::tidy($batch->plan) : 'Your course',
                'start' => $e->subscription_start ? Carbon::parse($e->subscription_start) : null,
                'end' => $e->subscription_end ? Carbon::parse($e->subscription_end) : null,
                'days' => \App\Support\EnrolmentConfirmation::daysLeft($e),
                'paid' => $payment ? (float) $payment->paid : null,
                'paidAt' => $payment ? Carbon::parse($payment->created_at) : null,
                'reference' => $e->reference,
                'group' => \App\Support\EnrolmentConfirmation::groupLink($e->batch_id),
                'mobile' => DB::table('students')->where('id', $studentId)->value('mobile'),
            ];
        }

        return view('user.payment_completed', ['done' => $done, 'studentId' => $studentId]);
    }

    function payment($id)
    {
        /** Check is user loign or not, if not login redirect to registration */
        if (!session::has('id'))
            return redirect('student/login');

        $batch_info = Membership::where('id', $id)->first();

        if (empty($batch_info)) {
            session()->flash('error', 'Batch not found');
            return redirect('/home');
        }

        $current_date = date('Y-m-d H:i:s');

        /** enrol for batch and store payment data */
        // the latest enrolment: an older one may be an expired or rejected attempt
        $has_enrolled = BatchStudent::where('student_id', session()->get('id'))->where('batch_id', $id)->latest('id')->first();
        // $has_enrolled =  BatchStudent::where('student_id',session()->get('id'))->where('batch_id',$id)->whereIn('enroll_status',[0,1])->whereRaw("'$current_date' between subscription_start and subscription_end")->first();
        // Not enrolled
        if (empty($has_enrolled)) {
            session()->flash('error', 'You have not enroll this batch, Please enroll');
            return redirect('/batches');
        }

        $batch_info->payable_amount = $has_enrolled->payable - $has_enrolled->paid;
        $student = Student::where('status', 1)->where('id', session::get('id'))->first();

        // BT Modification for selecting batch duration start

        $selectBatchDuration = DB::table('batch_duration as d')
            ->leftJoin('memberships as m', function ($joinOne) {
                $joinOne->on('d.bd_batch_id', '=', 'm.id');
            })
            ->where('d.bd_batch_id', '=', $id)
            ->select('d.bd_id', 'd.bd_batch_id', 'm.plan', 'd.bd_duration', 'd.bd_fee', 'd.information', 'd.subscription_end')
            ->orderBy('d.bd_fee')
            ->get();

        // BT Modification for selecting batch duration end

        /** Check transactions validation */
        //        $has_pending_member = Paidmember::where('student_id',session()->get('id'))->where('batch_id',$id)->where('is_approve',0)->first();
        //        if($has_pending_member)
        //        {
        //            session()->flash('error','You have pending payment request for this course');
        //            return redirect('/student/profile/'.session()->get('id'));
        //        }

        $userId = session::get('id');
        $batchId = $id;

        session::put('batchId', $batchId);

        $enrolment = $has_enrolled;
        return view('website.membership', compact('batch_info', 'student', 'selectBatchDuration', 'userId', 'batchId', 'enrolment'));

        // return view('website.membership_old', compact('batch_info', 'student', 'selectBatchDuration', 'userId', 'batchId'));
    }

    function old_payment($id)
    {
        /** Check is user loign or not, if not login redirect to registration */
        if (!session::has('id'))
            return redirect('student/login');

        $batch_info = Membership::where('id', $id)->first();

        if (empty($batch_info)) {
            session()->flash('error', 'Batch not found');
            return redirect('/home');
        }

        $current_date = date('Y-m-d H:i:s');

        /** enrol for batch and store payment data */
        $has_enrolled = BatchStudent::where('student_id', session()->get('id'))->where('batch_id', $id)->first();
        // $has_enrolled =  BatchStudent::where('student_id',session()->get('id'))->where('batch_id',$id)->whereIn('enroll_status',[0,1])->whereRaw("'$current_date' between subscription_start and subscription_end")->first();
        // Not enrolled
        if (empty($has_enrolled)) {
            session()->flash('error', 'You have not enroll this batch, Please enroll');
            return redirect('/batches');
        }

        $batch_info->payable_amount = $has_enrolled->payable - $has_enrolled->paid;
        $student = Student::where('status', 1)->where('id', session::get('id'))->first();

        // BT Modification for selecting batch duration start

        $selectBatchDuration = DB::table('batch_duration as d')
            ->leftJoin('memberships as m', function ($joinOne) {
                $joinOne->on('d.bd_batch_id', '=', 'm.id');
            })
            ->where('d.bd_batch_id', '=', $id)
            ->select('d.bd_id', 'd.bd_batch_id', 'm.plan', 'd.bd_duration', 'd.bd_fee')
            ->get();

        // BT Modification for selecting batch duration end

        /** Check transactions validation */
        //        $has_pending_member = Paidmember::where('student_id',session()->get('id'))->where('batch_id',$id)->where('is_approve',0)->first();
        //        if($has_pending_member)
        //        {
        //            session()->flash('error','You have pending payment request for this course');
        //            return redirect('/student/profile/'.session()->get('id'));
        //        }

        $userId = session::get('id');
        $batchId = $id;

        return view('website.membership_old', compact('batch_info', 'student', 'selectBatchDuration', 'userId', 'batchId'));
    }

    function module_subcategory_payment($id, $module_id, $subcategory_id)
    {
        /** Check is user loign or not, if not login redirect to registration */
        if (!session::has('id'))
            return redirect('student/login');

        $batch_info = Membership::where('id', $id)->first();

        if (empty($batch_info)) {
            session()->flash('error', 'Batch not found');
            return redirect('/home');
        }

        $current_date = date('Y-m-d H:i:s');

        /** enrol for batch and store payment data */
        $has_enrolled = BatchStudent::where('student_id', session()->get('id'))->where('batch_id', $id)->where('module_id', $module_id)->where('module_subcategory_id', $subcategory_id)->first();

        // Not enrolled
        if (empty($has_enrolled)) {
            session()->flash('error', 'You have not enrolled, Please enroll');
            return redirect('/batches');
        }

        $batch_info->payable_amount = $has_enrolled->payable - $has_enrolled->paid;
        $student = Student::where('status', 1)->where('id', session::get('id'))->first();

        // BT Modification for selecting batch duration start

        $selectBatchDuration = DB::table('batch_duration as d')
            ->leftJoin('memberships as m', function ($joinOne) {
                $joinOne->on('d.bd_batch_id', '=', 'm.id');
            })
            ->where('d.bd_batch_id', '=', $id)
            ->select('d.bd_id', 'd.bd_batch_id', 'm.plan', 'd.bd_duration', 'd.bd_fee')
            ->get();

        // BT Modification for selecting batch duration end

        /** Check transactions validation */
        //        $has_pending_member = Paidmember::where('student_id',session()->get('id'))->where('batch_id',$id)->where('is_approve',0)->first();
        //        if($has_pending_member)
        //        {
        //            session()->flash('error','You have pending payment request for this course');
        //            return redirect('/student/profile/'.session()->get('id'));
        //        }

        return view('website.module_subcategory_membership', compact('batch_info', 'module_id', 'subcategory_id', 'student', 'selectBatchDuration'));
    }

    function due($id)
    {
        $data = Membership::where('status', 1)->get();
        $student = Student::where('status', 1)->where('id', $id)->first();
        return view('website.due', compact('data', 'student'));
    }

    public function demo_register()
    {
        $data = Membership::where('status', 1)->where('id', 6)->get();
        return view('website.demo', compact('data'));
    }

    public function demo_insert(Request $request)
    {
        $this->validate($request, [
            'name' => 'required',
            'email' => 'required|unique:students,email',
            'mobile' => 'required',
            'medical' => 'required',
            'password' => 'required',
            'password' => 'required|min:6|confirmed',
        ], [
            'name.required' => 'plase enter your name',
            'email.required' => 'plase enter your email',
            'email.unique' => 'This email already exist',
            'mobile.required' => 'plase enter your mobile',
            'medical.required' => 'plase enter your medical',
            'password.required' => 'plase enter password',
            'password.confirmed' => 'password did not match',
        ]);

        $data = [];
        $data['student_id'] = '';
        $data['name'] = $request->name;
        $data['email'] = $request->email;
        $data['mobile'] = $request->mobile;
        $data['gender'] = '';
        $data['birth'] = '';
        $data['position'] = '';
        $data['BMDC'] = '';
        $data['batch_id'] = 6;
        $data['medical'] = '';
        $data['batch'] = '';
        $data['sessionn'] = '';
        $data['levell'] = '';
        $data['fb'] = '';
        $data['address'] = '';
        $data['password'] = StudentPassword::make($request->password);

        $student = Student::insertGetId($data);

        Paidmember::insert([
            'student_id' => $student,
            'batch_id' => 6,
            'transaction' => 'demo',
            'mar' => 'bkash',
            'created_at' => Carbon::now()->toDateTimeString(),
            'is_approve' => 1,
        ]);

        if ($student) {
            // Demo accounts are logged in straight away, with a proper login token
            $demo = Student::find($student);
            $demo->api_token = Str::random(60);
            $demo->save();
            $this->make_student_login($demo);
            session()->flash('success', 'value');
            return redirect('/home');
        } else {
            return back();
        }
    }

    public function updateBulkStudentID()
    {
        $students = Student::whereNotNull('updated_at')->get();
        foreach ($students as $student) {
            $student->student_id = $this->generateStudentID($student->id);
            $student->save();
        }

        echo 'Update Successfully';
    }

    private function generateStudentID($id)
    {
        return sprintf('%06d', $id);
    }

    public function notice($id)
    {
        if (Session::get('id')) {
            $history = DB::table('notification_history')->updateOrInsert([
                'user_id' => Session::get('id'),
                'notice_id' => $id,
            ], [
                'user_id' => Session::get('id'),
                'notice_id' => $id,
            ]);

            $notice = DB::table('notices')->where('id', $id)->first(['batch_id', 'link']);
            $link = $notice ? trim((string) $notice->link) : '';

            // No link (or a website notice): show it on the Notices page
            if ($link === '') {
                return redirect(route('notices') . '#notice-' . (int) $id);
            }
            return redirect(str_replace('batch_id', $notice->batch_id, $link));
        }
    }

    /** Header bell / Notices page: mark every notice of the student's courses as read. */
    public function noticesReadAll(Request $request)
    {
        $n = \App\Support\StudentNotices::markAllRead(Session::get('id'));
        if ($request->expectsJson()) {
            return response()->json(['marked' => $n, 'unread' => 0]);
        }
        return back();
    }

    public function ask($user_id)
    {
        if (Session::get('id') == $user_id) {
            return view('user.ask_by_user');
        }

        return redirect('/home');
    }

    public function edit_ask($user_id, $question_id)
    {
        if (Session::get('id') == $user_id) {
            $question = DB::table('posts')->where('user_id', $user_id)->where('id', $question_id)->value('question');

            return view('user.edit_ask_by_user', compact('question', 'question_id'));
        }

        return redirect('/home');
    }

    public function asked($user_id)
    {
        $profile = Student::where('status', 1)->where('id', $user_id)->first();
        $profile_type = $profile->user_type;

        if (Session::get('id') == $user_id) {
            $user_asked = DB::table('posts')->where('user_id', $user_id)->select('id', 'user_id', 'question', 'answer', 'updated_at')->latest('updated_at')->get();
            $other_asked = DB::table('posts')->where('user_id', '!=', $user_id)->select('id', 'user_id', 'question', 'answer', 'updated_at')->latest('updated_at')->get();

            return view('user.asked_by_user', compact('user_asked', 'other_asked', 'profile_type'));
        }

        return redirect('/home');
    }

    public function post_ask(Request $request, $user_id)
    {
        if (Session::get('id') == $user_id) {
            $this->validate($request, [
                'question' => 'required',
            ], [
                'question.required' => 'plase write your question',
            ]);

            $data = $request->only(['question']);
            $data['user_id'] = $user_id;
            $data['created_at'] = Carbon::now()->toDateTimeString();
            $data['updated_at'] = Carbon::now()->toDateTimeString();

            $post_ask = DB::table('posts')->insert($data);

            if ($post_ask) {
                return redirect('/asked/user/' . $user_id);
            }
        }

        return redirect('/home');
    }

    public function post_edit_ask(Request $request, $user_id, $question_id)
    {
        if (Session::get('id') == $user_id) {
            $this->validate($request, [
                'question' => 'required',
            ], [
                'question.required' => 'plase write your question',
            ]);

            $data = $request->only(['question']);
            $data['updated_at'] = Carbon::now()->toDateTimeString();

            $post_edit_ask = DB::table('posts')->where('id', $question_id)->where('user_id', $user_id)->update($data);

            if ($post_edit_ask) {
                return redirect('/asked/user/' . $user_id);
            }
        }

        return redirect('/home');
    }

    public function delete_ask($user_id, $question_id)
    {
        if (Session::get('id') == $user_id) {
            $delete_ask = DB::table('posts')->where('id', $question_id)->where('user_id', $user_id)->delete();

            if ($delete_ask) {
                return redirect('/asked/user/' . $user_id);
            }
        }

        return redirect('/home');
    }

    public function answer_ask($user_id, $question_id)
    {
        $profile = Student::where('status', 1)->where('id', $user_id)->first();
        $profile_type = $profile->user_type;

        if (Session::get('id') == $user_id) {
            $answer = DB::table('posts')->where('id', $question_id)->first();
            $all = DB::table('posts')->where('id', $question_id)->select('id', 'user_id', 'question', 'answer')->get();

            if ($answer->user_id == $user_id) {
                $data['new_count'] = 0;
                DB::table('posts')->where('id', $question_id)->update($data);
            }

            return view('user.answer_by_user', compact('all', 'profile_type'));
        }

        return redirect('/home');
    }

    public function answer_question($user_id, $question_id)
    {
        $profile = Student::where('status', 1)->where('id', $user_id)->first();

        if (Session::get('id') == $user_id && $profile->user_type == 'mentor') {
            $questionDetails = DB::table('posts')->where('id', $question_id)->select('user_id', 'question', 'answer')->get();

            return view('user.answer_question_by_user', compact('questionDetails', 'question_id'));
        }

        return redirect('/home');
    }

    public function post_answer_question(Request $request, $user_id, $question_id)
    {
        $profile = Student::where('status', 1)->where('id', $user_id)->first();

        if (Session::get('id') == $user_id && $profile->user_type == 'mentor') {
            $this->validate($request, [
                'answer' => 'required',
            ], [
                'answer.required' => 'plase write your question',
            ]);

            $data = $request->only(['answer']);
            $data['mentor_id'] = $user_id;
            $data['answer_count'] = 1;
            $data['new_count'] = 1;
            $data['updated_at'] = Carbon::now()->toDateTimeString();

            $post_answer_question = DB::table('posts')->where('id', $question_id)->update($data);

            if ($post_answer_question) {
                return redirect('/user/' . $user_id . '/question/' . $question_id . '/answer');
            }
        }

        return redirect('/home');
    }

    public function studentLogin(Request $request)
    {
        $this->validate($request, [
            'email' => 'required',
            'password' => 'required',
        ]);

        $email = $request->email;
        $is_email = false;
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $is_email = True;
        }

        if ($is_email) {
            $login = Student::where('email', $email)->where('status', '!=', '0')->first(); // archived students (status 0) cannot log in
        } else {
            $login = Student::where('mobile', $email)->where('status', '!=', '0')->first(); // archived students (status 0) cannot log in
        }
        if ($login) {
            if (StudentPassword::verify($login, $request->password)) {
                if ($refused = \App\Support\StudentDevice::check($login->id, $request, false)) {
                    return redirect('/student/login')->with('error', $refused)->withInput($request->only('email'));
                }
                // No login code for this student (Admin → Students → Login code): logged in now
                if (!\App\Support\LoginCode::required($login)) {
                    return $this->finishLogin($login, $request);
                }
                $loginOTP = rand(1000, 9999);
                $id = $login->id;
                $update = Student::where('id', $login->id)->update([
                    'otp' => $loginOTP,
                ]);
                if (!$is_email) {
                    $otp = new Otp;
                    $otp->otp($login->id);
                } else {
                    Mail::send('website.mail.otp', ['otp' => $loginOTP], function ($mail) use ($login) {
                        $mail->from('contact@purebasic.com.bd');
                        $mail->to($login->email)->subject('Purebasic Login OTP!');
                    });
                }
                // Not logged in yet: the session is only created after the SMS code is checked (otp_verify)
                return redirect('/student/otp/' . $id . '/login');
            } else {
                session()->flash('error', 'Invalid password, please try again');
                return redirect('/student/login')->withInput($request->only('email'));
            }
        }

        session()->flash('error', 'We could not find an account with that mobile number or email.');
        return redirect('/student/login')->withInput($request->only('email'));
    }
}
