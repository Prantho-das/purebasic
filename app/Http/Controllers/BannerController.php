<?php

namespace App\Http\Controllers;

use App\Banner;
use Illuminate\Http\Request;
use Image;
class BannerController extends Controller
{
     public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $datas = \DB::table('banners as b')->leftJoin('memberships as m', 'm.id', '=', 'b.batch_id')
            ->select('b.*', 'm.plan')->orderBy('b.id', 'desc')->get();
        return view('admin.banner.all', compact('datas'));
    }

    public function create()
    {
    	return view('admin.banner.add');
    }

    public function store(Request $request)
    {
    	$this->validate($request,[
    		'image' => 'required|image',
    	]);

    	if($request->hasFile('image')){
    		$image=$request->file('image');
    		$imageName='banner-image'.time().'.'.\App\Support\SafeUpload::imageExtension($image, 'image');
    		Image::make($image)->save('/home/purebasic/public_html/uploads/banner/'.$imageName);
    		$create =  Banner::insert([
    			'image'=> $imageName,
    			'batch_id' => $request->batch_id,
    		]);
    		return redirect()->back();
    	}
    }
    
    
    public function edit($id)
    {
        $data = Banner::where('id',$id)->first();
        return view('admin.banner.edit',compact('data'));
    }
    
    
    public function update(Request $request,$id)
    {
        
        
        $update = Banner::where('id',$id)->update([
            'batch_id' => $request->batch_id,
    	]);
    	
    	if ($update) {
            return redirect('admin/banner');
    	}

    }
    
    

    public function delete($id)
    {
        // Row logged; the image file is kept.
        $b = \DB::table('banners')->where('id', $id)->first();
        abort_if(!$b, 404);
        \DB::table('banners')->where('id', $id)->delete();
        \App\Services\Admin\ActivityLog::record('banner.delete', 'banners', (int) $id, (array) $b, null);
        return back()->with('success', 'Banner deleted. Its image file was kept.');
    }
}
