<?php

namespace App\Http\Controllers;

use App\Support\SafeUpload;
use App\Batchpackage;
use App\Membership;
use Illuminate\Http\Request;

class BatchpackateController extends Controller
{
     public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $datas = Batchpackage::where('status', 1)
            ->when($request->search, function ($q) use ($request) {
                $q->where('title', 'like', '%' . addcslashes($request->search, '%_\\') . '%');
            })
            ->when(in_array($request->shown, ['1', '0'], true), function ($q) use ($request) {
                $q->where('showing_status', (int) $request->shown);
            })
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->appends(request()->query());
        return view('admin.batchpackage.all', compact('datas'));
    }

    /** "Delete" archives the card (status 0, logged): the list shows status 1 only. Nothing is deleted. */
    public function batch_delete($id)
    {
        $card = Batchpackage::find($id);
        if (!$card) {
            return redirect('admin/batchPackage')->with('error', 'This course card no longer exists.');
        }
        $before = ['status' => $card->status];
        $card->status = 0;
        $card->save();
        \App\Services\Admin\ActivityLog::record('course_card.archive', 'batchpackages', $card->id, $before, ['status' => 0]);

        return redirect('admin/batchPackage')->with('success', 'Course card removed from the list. The record is kept.');
    }

    public function create()
    {
        $batch_list = Membership::latest()->get();
        return view('admin.batchpackage.add',compact('batch_list'));
    }

    public function store(Request $request)
    {
    	/*$this->validate($request,[
    		'batch_id' => 'required',
    		'title' => 'required',
    		'fild1' => 'required',
    		'fild2' => 'required',
    		'fild3' => 'required',
    		'fild4' => 'required',
    		'fild5' => 'required',
    		'fild6' => 'required',
    		'fild7' => 'required',
    		'fild8' => 'required',
    		'fild9' => 'required',
    		'fild10' => 'required',
            'link' => 'required|url',
            'showing_status' => 'required',
            'batch_category' => 'required',
    	]);*/

    	if($request->has('cover_image'))
        {
            $image = $request->file('cover_image');


            $imageName = SafeUpload::image($image, 'uploads/user', 'batch_image', 'cover_image');

            $cover_image = $imageName;
        }else{
    	    $cover_image = NULL;
        }

    	$create = Batchpackage::insert([
    		'batch_id' => $request->batch_id,
    		'title' => $request->title,
    		'fild_1' => $request->fild1,
    		'fild_2' => $request->fild2,
    		'fild_3' => $request->fild3,
    		'fild_4' => $request->fild4,
    		'fild_5' => $request->fild5,
    		'fild_6' => $request->fild6,
    		'fild_7' => $request->fild7,
    		'fild_8' => $request->fild8,
    		'fild_9' => $request->fild9,
    		'fild_10' => $request->fild10,
            'link' => $request->link,
            'promotion_video' => $request->promotion_video,
            'cover_image' => $cover_image,
			 'showing_status' => $request->showing_status,
			 'batch_category' => $request->batch_category,
    	]);
    	if ($create) {
    		return redirect('admin/batchPackage');
    	}
    }


    public function edit($id)
    {
        $batch_list = Membership::latest()->get();
    	$data = Batchpackage::with('batch')->where('id',$id)->first();
        return view('admin.batchpackage.edit',compact('data','batch_list'));
    }

    public function update(Request $request,$id)
    {
    	/*$this->validate($request,[
    		'batch_id' => 'required',
    		'title' => 'required',
    		'fild1' => 'required',
    		'fild2' => 'required',
    		'fild3' => 'required',
    		'fild4' => 'required',
    		'fild5' => 'required',
    		'fild6' => 'required',
    		'fild7' => 'required',
    		'fild8' => 'required',
    		'fild9' => 'required',
    		'fild10' => 'required',
            'link' => 'required|url',
			 'showing_status' => 'required',
			 'batch_category' => 'required',
    	]);*/

        if($request->has('cover_image'))
        {
            $image = $request->file('cover_image');


            $imageName = SafeUpload::image($image, 'uploads/user', 'batch_image', 'cover_image');

            $cover_image = $imageName;
        }else{
            // No new file chosen: keep the current cover image (it used to be wiped).
            $cover_image = Batchpackage::where('id', $id)->value('cover_image');
        }

    	$update = Batchpackage::where('id',$id)->update([
            'batch_id' => $request->batch_id,
    		'title' => $request->title,
    		'fild_1' => $request->fild1,
    		'fild_2' => $request->fild2,
    		'fild_3' => $request->fild3,
    		'fild_4' => $request->fild4,
    		'fild_5' => $request->fild5,
    		'fild_6' => $request->fild6,
    		'fild_7' => $request->fild7,
    		'fild_8' => $request->fild8,
    		'fild_9' => $request->fild9,
    		'fild_10' => $request->fild10,
            'link' => $request->link,
            'promotion_video' => $request->promotion_video,
            'cover_image' => $cover_image,
			   'showing_status' => $request->showing_status,
			   'batch_category' => $request->batch_category,
    	]);
    	// update() returns 0 when nothing changed; that is not an error
    	return redirect('admin/batchPackage');
    }
}
