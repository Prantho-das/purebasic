<?php

namespace App\Http\Controllers;

use App\Support\StudentPassword;
use App\Support\SafeUpload;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\PaymentService;
use Illuminate\Http\Request;
use App\Paidmember;
use App\Student;
use App\Membership;
use App\Job;
use Carbon\Carbon;

class PaidmemberController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function paidmember()
    {
        $paidmember = Paidmember:: where('status', 1)->orderBy('id', 'desc')->paginate(15);
        return view('admin.paidmember.all', compact('paidmember'));
    }

    public function approveMember($id, PaymentService $payments)
    {
        try {
            $result = $payments->approve($id);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        session()->flash('approve', 'value');
        return back();
    }


    /** Hides the payment record (status 2). It used to delete the payment and the student account. */
    public function memberdelete($id, PaymentService $payments)
    {
        try {
            $payments->archive($id);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        session()->flash('delete', 'value');
        return back();
    }

    public function memberview($id)
    {
        $data = Paidmember:: where('status', 1)->where('id', $id)->first();
        return view('admin.paidmember.view', compact('data'));
    }

    public function all_due()
    {
        $paidmember = Job:: where('status', 1)->orderBy('id', 'desc')->get();
        return view('admin.due.all', compact('paidmember'));
    }


    public function dueMember($id)
    {
        $approve = Job:: where('status', 1)->where('is_approve', 0)->where('id', $id)->update([
            'is_approve' => 1,
        ]);
        if ($approve) {
            session()->flash('approve', 'value');
            return back();
        } else {
            return back();
        }
    }


    public function duedelete($id)
    {
        $delete = Job:: where('status', 1)->where('id', $id)->delete();
        if ($delete) {
            session()->flash('delete', 'value');
            return back();
        } else {
            return back();
        }


    }

    public function dueview($id)
    {
        $data = Job:: where('status', 1)->where('id', $id)->first();
        return view('admin.due.view', compact('data'));
    }


    public function student_update(Request $request)
    {
        $id = $request->id;
        $data = [];
        $data['name'] = $request->name;
        $data['email'] = $request->email;
        $data['mobile'] = $request->mobile;
        $data['gender'] = $request->gender;
        $data['birth'] = $request->birth;
        $data['position'] = $request->position;
        $data['BMDC'] = $request->BMDC;
        $data['batch_id'] = $request->group;
        $data['medical'] = $request->medical;
        $data['batch'] = $request->batch;
        $data['sessionn'] = $request->sessionn;
        $data['levell'] = $request->levell;
        $data['fb'] = $request->fb;
        $data['address'] = $request->address;

        if ($request->has('photo')) {
            $image = $request->file('photo');


            $imageName = SafeUpload::image($image, 'uploads/user', 'lc_image', 'photo');

            $data['photo'] = $imageName;

        }

        if ($request->password != null) {

            $this->validate($request, [
                'password' => 'required|string|min:6|confirmed',
            ], [
                'password.confirmed' => 'Password did not match',
            ]);
        }
        $check = Student::where('id', $id)->first();

        if ($request->password != null) {
            $data['password'] = StudentPassword::make($request->password);
        }


        $profile = Student:: where('id', $id)->update($data);
        if ($profile) {
            session()->flash('success', 'value');
            return back();
        } else {
            return back();
        }
    }


}
