<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Student;

class UserController extends Controller
{
    public function __construct(){
    	$this->middleware('auth');
    }





    public function allstudent(){
      $alluser=Student:: where('status',1)->orderBy('id','desc')->get();
      return view('admin.student.all',compact('alluser'));
    }


    public function student_approve($id){
      $approve=Student:: where('status',1)->where('id',$id)->where('is_approve',0)->update([
        'is_approve'=>1,
      ]);
      if ($approve) {
        session()->flash('approve');
        return back();
      }else{
        return back();
      }
    }

    public function student_pending($id){
      $approve=Student:: where('status',1)->where('is_approve',1)->where('id',$id)->update([
        'is_approve'=>0,
      ]);
      if ($approve) {
        session()->flash('pending');
        return back();
      }else{
        return back();
      }
    }
}
