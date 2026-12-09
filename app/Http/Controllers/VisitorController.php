<?php

namespace App\Http\Controllers;

use App\Support\SafeUpload;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Brian2694\Toastr\Facades\Toastr;
use App\Visitor;
use Carbon\Carbon;
use Session;


class VisitorController extends Controller
{
    public function all_books()
    {
		$books=Visitor::where('status',1)->orderBy('id','desc')->get();
        return view('admin.visitor.all',compact('books'));
    }


      public function add_books()
    {
        return view('admin.visitor.add');

    }

    public function store(Request $request)
    {

        $data=[];
        $data['sl'] = $request->sl;
        $data['name'] = $request->name;
        $data['url'] = $request->url;
        $data['created_at'] = Carbon:: now()->toDateTimeString();
		
		 if ($request->has('image')) {
            $image = $request->file('image');
            $imageName = SafeUpload::image($image, 'uploads/user', 'boooks', 'image');
            $data['image'] = $imageName;
        }

        $visitor=Visitor:: insert($data);
        if ($visitor) {
            return redirect('admin/books');
        }else{
             return redirect()->back();
        }
    }

}
