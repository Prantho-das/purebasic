<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;
use URL;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class BkashController extends Controller
{
    private $base_url;
    private $username;
    private $password;
    private $app_key;
    private $app_secret;

    public function __construct()
    {
        env('SANDBOX') ? $this->base_url = 'https://tokenized.sandbox.bka.sh/v1.2.0-beta' : $this->base_url = 'https://tokenized.pay.bka.sh/v1.2.0-beta';
        $this->username = env('BKASH_USERNAME');
        $this->password  = env('BKASH_PASSWORD');
        $this->app_key = env('BKASH_APP_KEY');
        $this->app_secret  = env('BKASH_APP_SECRET');
    }

    public function authHeaders(){
        return array(
            'Content-Type:application/json',
            'Authorization:' .$this->grant(),
            'X-APP-Key:'. $this->app_key 
        );
    }
         
    public function curlWithBody($url,$header,$method,$body_data){
        $curl = curl_init($this->base_url.$url);
        curl_setopt($curl,CURLOPT_HTTPHEADER, $header);
        curl_setopt($curl,CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($curl,CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl,CURLOPT_POSTFIELDS, $body_data);
        curl_setopt($curl,CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($curl, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        // Verify the gateway's certificate. Set BKASH_VERIFY_SSL=false in .env only if the server
        // has no CA bundle (then fix the server: without this check the calls can be intercepted).
        $verify = filter_var(env('BKASH_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, $verify ? 2 : 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, $verify);
        $response = curl_exec($curl);
        curl_close($curl);
        return $response;
    }

    public function grant()
    {
        $header = array(
                'Content-Type:application/json',
                'username:'.$this->username,
                'password:'.$this->password
                );

        $body_data = array('app_key'=> $this->app_key, 'app_secret'=> $this->app_secret);
    
        $response = $this->curlWithBody('/tokenized/checkout/token/grant',$header,'POST',json_encode($body_data));

        $token = json_decode($response)->id_token;

        return $token;
    }

    public function payment(Request $request)
    {
        return view('bkash.pay');
    }

    /**
     * Starts a bKash payment. The form sends "{student}_{bdId|caseId}_{itemId}_{amount}", but only
     * the type and item id are used: the student comes from the login session and the amount from
     * the database, so neither can be changed in the browser.
     */
    public function createPayment(Request $request)
    {
        $studentId = session('id');
        if (empty($studentId)) {
            return redirect()->route('login');
        }

        $parts = explode('_', (string) $request->payerReference);
        $type = isset($parts[1]) ? $parts[1] : null;
        $itemId = isset($parts[2]) ? (int) $parts[2] : 0;
        $amount = self::priceFor($type, $itemId);
        if ($amount === null) {
            return redirect()->back()->with('error', 'This course option is not available. Please choose again.');
        }

        $reference = $studentId . '_' . $type . '_' . $itemId . '_' . $amount;

        $body_data = array(
            'mode' => '0011',
            'payerReference' => $reference,
            'callbackURL' => URL::to("/") . '/bkash-callback',
            'amount' => $amount,
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => "Inv_" . Str::random(10),
        );

        $response = json_decode($this->curlWithBody('/tokenized/checkout/create', $this->authHeaders(), 'POST', json_encode($body_data)));
        if (empty($response->bkashURL)) {
            \Log::warning('bKash create failed', ['student' => $studentId, 'reference' => $reference]);
            return redirect()->back()->with('error', 'bKash is not responding right now. Please try again in a few minutes.');
        }

        return redirect($response->bkashURL);
    }

    /** Current price of a batch duration (bdId) or clinical case (caseId); null when not purchasable. */
    public static function priceFor($type, $itemId)
    {
        if ($type === 'bdId') {
            $price = DB::table('batch_duration')->where('bd_id', $itemId)->value('bd_fee');
        } elseif ($type === 'caseId') {
            $price = DB::table('lecture_sheets')->where('id', $itemId)->where('status', 1)->value('price');
        } else {
            return null;
        }

        if (!is_numeric($price) || (float) $price <= 0) {
            return null;
        }
        // bKash expects a plain amount string
        return rtrim(rtrim(number_format((float) $price, 2, '.', ''), '0'), '.');
    }

    public function executePayment($paymentID)
    {

        $header =$this->authHeaders();

        $body_data = array(
            'paymentID' => $paymentID
        );


        $response = $this->curlWithBody('/tokenized/checkout/execute',$header,'POST',json_encode($body_data));

        $res_array = json_decode($response,true);

        return $response;
    }

    public function queryPayment($paymentID)
    {

        $header =$this->authHeaders();

        $body_data = array(
            'paymentID' => $paymentID,
        );

        $response = $this->curlWithBody('/tokenized/checkout/payment/status',$header,'POST',json_encode($body_data));
        
        $res_array = json_decode($response,true);

         return $response;
    }

    public function callback(Request $request)
    {
        $allRequest = $request->all();

        if(isset($allRequest['status']) && $allRequest['status'] == 'failure'){
           return redirect('/payment_history/' . session()->get('id'));

        }else if(isset($allRequest['status']) && $allRequest['status'] == 'cancel'){
           return redirect('/payment_history/' . session()->get('id'));
        }else if(empty($allRequest['paymentID'])){
           return redirect('/payment_history/' . session()->get('id'));
        }else{
            
            $response = $this->executePayment($allRequest['paymentID']);

            $res_array = json_decode($response,true);
            
            if(!is_array($res_array) || array_key_exists("message",$res_array)){
                // if execute api failed to response
                sleep(1);
                $response = $this->queryPayment($allRequest['paymentID']);
                $res_array = json_decode($response,true);
            }

            if (is_array($res_array) && array_key_exists("statusCode", $res_array) && $res_array['statusCode'] == '0000'
                && array_key_exists("transactionStatus", $res_array) && $res_array['transactionStatus'] == 'Completed') {
                return $this->recordCompletedPayment($res_array);
            }

           return redirect('/payment_history/' . session()->get('id'));

        }

        return redirect('/payment_history/' . session()->get('id'));

    }

    /**
     * Grants what a completed bKash payment paid for. Everything comes from the gateway's answer:
     * the reference was built by createPayment on the server, the amount is what was really paid.
     * A transaction id is only ever used once, so replaying a callback changes nothing.
     */
    /**
     * The access a package payment buys. A student whose access is still running (a renewal) gets the new
     * days added after their current end date, so paying early never loses days, and keeps their start date.
     * A package with a fixed end date gives access until that date, but never shortens a later end.
     * Returns start (of the period paid for), end, access_start (for the enrolment row) and renewal.
     */
    public static function paidPeriod($enrolment, $duration, Carbon $now)
    {
        $currentEnd = null;
        if ($enrolment && (int) $enrolment->enroll_status === 1 && !empty($enrolment->subscription_end)) {
            try {
                $end = Carbon::parse($enrolment->subscription_end);
                if ($end->gt($now)) {
                    $currentEnd = $end;
                }
            } catch (\Exception $e) {
                $currentEnd = null;
            }
        }

        $from = $currentEnd ? $currentEnd->copy() : $now->copy();
        if (!empty($duration->subscription_end)) {
            $end = Carbon::parse($duration->subscription_end);
            if ($currentEnd && $currentEnd->gt($end)) {
                $end = $currentEnd->copy();
            }
        } else {
            $end = $from->copy()->addDays((int) $duration->bd_duration);
        }

        return [
            'start'        => $from->toDateTimeString(),
            'end'          => $end->toDateTimeString(),
            'access_start' => $currentEnd && !empty($enrolment->subscription_start) ? $enrolment->subscription_start : $now->toDateTimeString(),
            'renewal'      => (bool) $currentEnd,
        ];
    }

    private function recordCompletedPayment(array $res)
    {
        $parts = explode('_', isset($res['payerReference']) ? $res['payerReference'] : '');
        $studentId = isset($parts[0]) ? (int) $parts[0] : 0;
        $type = isset($parts[1]) ? $parts[1] : null;
        $itemId = isset($parts[2]) ? (int) $parts[2] : 0;
        $trxId = isset($res['trxID']) ? $res['trxID'] : null;
        $paid = isset($res['amount']) ? (float) $res['amount'] : 0;
        $context = ['trxID' => $trxId, 'student' => $studentId, 'type' => $type, 'item' => $itemId, 'amount' => $paid];

        if (!$trxId || !$studentId || !DB::table('students')->where('id', $studentId)->exists()) {
            \Log::error('bKash payment completed but could not be matched to a student', $context);
            return redirect('/payment_history/' . session()->get('id'))->with('error', 'Your payment was received but could not be matched to your account. Please contact us with transaction ID ' . $trxId . '.');
        }

        $successUrl = $type === 'bdId' ? '/payment_completed' : '/student/' . $studentId . '/watch/clinical_case/' . $itemId;

        if (DB::table('batch_subscription_history')->where('reference_id', $trxId)->exists()) {
            return redirect($successUrl); // already recorded (refresh or replay)
        }

        $price = self::priceFor($type, $itemId);
        if ($price === null || $paid + 0.001 < (float) $price) {
            \Log::error('bKash payment amount does not cover the price', $context + ['price' => $price]);
            return redirect('/payment_history/' . $studentId)->with('error', 'The amount paid does not match the course price. Please contact us with transaction ID ' . $trxId . '.');
        }

        $now = Carbon::now();

        $activated = null; // the enrolment this payment activated
        DB::transaction(function () use ($type, $itemId, $studentId, $trxId, $paid, $now, &$activated) {
            // Second check inside the transaction, with the history table locked for this trxID.
            if (DB::table('batch_subscription_history')->where('reference_id', $trxId)->lockForUpdate()->exists()) {
                return;
            }

            if ($type === 'bdId') {
                $duration = DB::table('batch_duration')->where('bd_id', $itemId)->first();

                // Latest enrolment row for this student and batch (older duplicates are left alone).
                $enrolment = DB::table('batch_students')->where('student_id', $studentId)->where('batch_id', $duration->bd_batch_id)
                    ->orderByDesc('id')->lockForUpdate()->first();
                $period = self::paidPeriod($enrolment, $duration, $now);

                $values = [
                    'fees' => $duration->bd_fee, 'payable' => $duration->bd_fee, 'paid' => $paid,
                    'enroll_at' => $period['renewal'] && !empty($enrolment->enroll_at) ? $enrolment->enroll_at : $now->toDateTimeString(),
                    'subscription_start' => $period['access_start'], 'subscription_end' => $period['end'], 'enroll_status' => 1,
                    'status' => 1, 'bd_id' => $duration->bd_id, 'reference' => $trxId, 'updated_at' => $now->toDateTimeString(),
                    'updated_by' => $studentId,
                ];
                $subscriptionEnd = $period['end'];

                $enrolmentId = $enrolment ? $enrolment->id : null;
                if ($enrolmentId) {
                    DB::table('batch_students')->where('id', $enrolmentId)->update($values);
                } else {
                    $enrolmentId = DB::table('batch_students')->insertGetId($values + [
                        'student_id' => $studentId, 'batch_id' => $duration->bd_batch_id,
                        'created_at' => $now->toDateTimeString(), 'created_by' => $studentId,
                    ]);
                }

                DB::table('batch_subscription_history')->insert(['student_id' => $studentId, 'reference_id' => $trxId, 'batch_id' => $duration->bd_batch_id,
                    'fees' => $duration->bd_fee, 'payable' => $duration->bd_fee, 'paid' => $paid,
                    'subscription_start' => $period['start'], 'subscription_end' => $subscriptionEnd, 'enroll_status' => 1, 'status' => 1,
                    'created_at' => $now->toDateTimeString(), 'updated_at' => $now->toDateTimeString(), 'created_by' => $studentId]);
                $activated = $enrolmentId;
            } else {
                DB::table('videos')->updateOrInsert(['user_id' => $studentId, 'clinical_case_id' => $itemId], ['user_id' => $studentId, 'clinical_case_id' => $itemId,
                    'paid' => $paid, 'reference' => $trxId, 'status' => 1, 'is_approved' => 1, 'created_at' => $now->toDateTimeString(), 'updated_at' => $now->toDateTimeString()]);

                DB::table('batch_subscription_history')->insert(['student_id' => $studentId, 'reference_id' => $trxId, 'case_id' => $itemId, 'paid' => $paid,
                    'created_at' => $now->toDateTimeString(), 'updated_at' => $now->toDateTimeString()]);
            }
        });

        if ($activated) {
            \App\Support\EnrolmentConfirmation::send($activated, 'Your payment of Tk ' . number_format($paid) . ' is received.');
            return redirect($successUrl)->with('enrolment', $activated);
        }
        return redirect($successUrl);
    }

    public function getRefund(Request $request)
    {
        return view('bkash.refund');
    }

    public function refundPayment(Request $request)
    {
        $header =$this->authHeaders();

        $body_data = array(
            'paymentID' => $request->paymentID,
            'trxID' => $request->trxID
        );

        $response = $this->curlWithBody('/tokenized/checkout/payment/refund',$header,'POST',json_encode($body_data));

        $res_array = json_decode($response,true);

        $message = "Refund Failed !!";

        if(!isset($res_array['refundTrxID'])){
            
            $body_data = array(
                'paymentID' => $request->paymentID,
                'amount' => $request->amount,
                'trxID' => $request->trxID,
                'sku' => 'sku',
                'reason' => 'Quality issue'
            );
    
            $response = $this->curlWithBody('/tokenized/checkout/payment/refund',$header,'POST',json_encode($body_data));
    
            $res_array = json_decode($response,true);

            // your database insert operation    

            $message = "Refund successful !!.Your Refund TrxID : ".$res_array['refundTrxID'];
        }else{
            $message = "Already Refunded !!.Your Refund TrxID : ".$res_array['refundTrxID'];
        }
        
        return view('bkash.refund')->with([
            'response' => $message,
        ]);
    }      
  

}