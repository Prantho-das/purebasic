<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Notic;
use App\Reaply;
use App\Problem;
use App\Membership;
use App\Notice;
use Carbon\Carbon;
use Image;

class NoticController extends Controller
{
    public function __construct(){
    	$this->middleware('auth');
    }

    public function allNotic(){
    	$notic=Notic:: where('status',1)->orderBy('id','desc')->get();
    	return view('admin.notic.all',compact('notic'));
    }
    public function addNotic(){
    	return view('admin.notic.add');
    }

    public function noticUploads(Request $request){
    	$this->validate($request,[
    		'photo'=>'required',
    	],[
    		'photo.required'=>'Please enter photo',
    	]);

    	$data=[];
    	$data['notic']='';
    	$data['created_at']=Carbon:: now()->toDateTime();
    	      if ($request->has('photo')) {
           $image = $request->file('photo');


           $imageName = 'lc_image'.str_random().'.'.$image->getClientOriginalExtension();
           $image->move(public_path('uploads/user/'),$imageName);

           $data['notic']=$imageName;

        }

    	$notic=Notic:: insertGetId($data);


    	if ($notic) {
    		session()->flash('success','value');
    		return redirect('/admin/all/photos');
    	}else{
    		session()->flash('error','value');
    		return back();
    	}
    }

    public function viewnotic($id){
      $data=Notic:: where('status',1)->where('id',$id)->first();
      return view('admin.notic.view',compact('data'));
    }

    public function editnotic($id){
      $data=Notic:: where('status',1)->where('id',$id)->first();
      return view('admin.notic.edit',compact('data'));
    }
    public function noticUpdate(Request $request){
        $id=$request->id;




        if ($request->hasFile('photo')) {
        $image=$request->file('photo');
        $imageName='photos-'.$id.time().'.'.$image->getClientOriginalExtension();
        Image:: make($image)->save('uploads/user/'.$imageName);
        $update= Notic:: where('id',$id)->update([
          'notic'=>$imageName,
        ]);


      }


        if ($update) {
            session()->flash('update','value');
            return redirect('/admin/all/photos');
        }else{
            session()->flash('error','value');
            return back();
        }
    }

    public function deletenotic($id){
      $notic=Notic:: where('status',1)->where('id',$id)->delete();
      if ($notic) {
        session()->flash('delete','value');
            return back();
        }else{
            session()->flash('error','value');
            return back();
        }
    }


    // ---------------------------------------------------------------- reviews (CMS)

    public function allreview(){
        $reviews = Problem::where('status', 1)->orderBy('id', 'desc')->get();
        $usage = $this->reviewUsage();
        return view('admin.review.all', compact('reviews', 'usage'));
    }

    public function addreview(){
        return view('admin.review.add', ['data' => new Problem()]);
    }

    public function reviewUploads(Request $request){
        $this->validate($request, $this->reviewRules(), $this->reviewMessages());

        $review = new Problem();
        $review->name = $request->name;
        $review->review = $request->review;
        $review->photo = $request->hasFile('photo') ? $this->storeReviewPhoto($request) : '';
        $review->status = 1;
        $review->save();

        return redirect('/admin/all/review')->with('success', 'Review by "' . $review->name . '" added.');
    }

    /** The old read-only page is replaced by the edit form. */
    public function viewreview($id){
        return redirect('/admin/edit/review/' . $id);
    }

    public function editreview($id){
        $data = Problem::where('status', 1)->findOrFail($id);
        $usedIn = $this->reviewUsage()[$data->id] ?? [];
        return view('admin.review.edit', compact('data', 'usedIn'));
    }

    public function updatereview($id, Request $request){
        $review = Problem::where('status', 1)->findOrFail($id);
        $this->validate($request, $this->reviewRules(), $this->reviewMessages());

        $review->name = $request->name;
        $review->review = $request->review;
        if ($request->hasFile('photo')) {
            $this->deleteReviewPhoto($review->photo);
            $review->photo = $this->storeReviewPhoto($request);
        }
        $review->save();

        // Testimonial sections keep a copy of the review; refresh it so the homepage shows the edit.
        $this->syncTestimonials($review->id, $review->toArray());

        return redirect('/admin/all/review')->with('success', 'Review by "' . $review->name . '" updated.');
    }

    public function deletereview($id){
        $review = Problem::where('status', 1)->findOrFail($id);
        $this->deleteReviewPhoto($review->photo);
        $review->delete();
        $removed = $this->syncTestimonials($review->id, null);

        return back()->with('success', 'Review by "' . $review->name . '" deleted'
            . ($removed ? ' and removed from the homepage.' : '.'));
    }

    /** review id => [titles of testimonial sections showing it] */
    private function reviewUsage(){
        $map = [];
        foreach (\App\HomeSection::where('section_type', 'testimonial')->get() as $section) {
            foreach ((array) $section->dynamic_data as $row) {
                if (!empty($row['problem_id'])) {
                    $map[$row['problem_id']][] = $section->title;
                }
            }
        }
        return array_map('array_unique', $map);
    }

    /** Update (or with null, remove) a review inside testimonial sections. Returns how many were touched. */
    private function syncTestimonials($reviewId, $data){
        $touched = 0;
        foreach (\App\HomeSection::where('section_type', 'testimonial')->get() as $section) {
            $rows = (array) $section->dynamic_data;
            $changed = false;
            foreach ($rows as $k => $row) {
                if (($row['problem_id'] ?? null) == $reviewId) {
                    if ($data === null) { unset($rows[$k]); } else { $rows[$k]['review_data'] = $data; }
                    $changed = true;
                    $touched++;
                }
            }
            if ($changed) {
                $section->update(['dynamic_data' => array_values($rows)]);
            }
        }
        return $touched;
    }

    private function reviewRules(){
        return [
            'name'   => 'required|string|max:255',
            'review' => 'required|string|max:5000',
            'photo'  => 'nullable|image|max:2048',
        ];
    }

    private function reviewMessages(){
        return [
            'name.required'   => 'Please enter the student’s name.',
            'review.required' => 'Please enter the review text.',
            'photo.image'     => 'The photo must be an image file (JPG, PNG, GIF or WEBP).',
            'photo.max'       => 'The photo must be 2 MB or smaller.',
        ];
    }

    private function storeReviewPhoto(Request $request){
        $image = $request->file('photo');
        $name = 'lc_image' . str_random() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/review/'), $name);
        return $name;
    }

    private function deleteReviewPhoto($name){
        $path = public_path('uploads/review/' . $name);
        if ($name && is_file($path)) {
            @unlink($path);
        }
    }

    public function allNews(){
        $news=Reaply:: where('status',1)->orderBy('id','desc')->get();
        return view('admin.news.all',compact('news'));
    }
    public function addNews(){
        return view('admin.news.add');
    }

     public function NewsUploads(Request $request){


        $data=[];
        $data['title']=$request->title;
        $data['link']=$request->links;
        $data['details']=$request->details;
        $data['photo']='';
        $data['created_at']=Carbon:: now()->toDateTime();

              if ($request->has('photo')) {
           $image = $request->file('photo');


           $imageName = 'lc_image'.str_random().'.'.$image->getClientOriginalExtension();
           $image->move(public_path('uploads/review/'),$imageName);

           $data['photo']=$imageName;

        }

        $review=Reaply:: insertGetId($data);



        if ($review) {
            session()->flash('success','value');
            return redirect('/admin/all/news');
        }else{
            session()->flash('error','value');
            return back();
        }
    }

     public function viewNews($id){
      $data=Reaply:: where('status',1)->where('id',$id)->first();
      return view('admin.news.view',compact('data'));
    }

    public function deleteNews($id){
      $notic=Reaply:: where('status',1)->where('id',$id)->delete();
      if ($notic) {
        session()->flash('delete','value');
            return back();
        }else{
            session()->flash('error','value');
            return back();
        }
    }




    public function all_Notic(){
    	$notic=Notice:: where('status',1)->orderBy('id','desc')->get();
    	return view('admin.notice.all',compact('notic'));
    }
    public function add_Notic(){
      $data = Membership::where('status', 1)->where('show', 1)->get();
    	return view('admin.notice.add',compact('data'));
    }

    public function notic_Uploads(Request $request){
    	$this->validate($request,[
    		'title'=>'required',
    	],[
    		'title.required'=>'Please enter title',
    	]);

	if($request->batch){
      foreach ($request->batch as $key => $batch) {
        $notic=  Notice::insert([
              'name' => $request->title,
              'notice' => $request->notic,
              'link' =>$request->link,
              'created_at' => Carbon:: now()->toDateTime(),
              'updated_at' => Carbon:: now()->toDateTime(),
              'batch_id' => $batch,
              'batch_name' => DB::table('batchpackages')->where('batch_id', $batch)->value('title'),
          ]);
      }}else{
		$notic=  Notice::insert([
              'name' => $request->title,
              'notice' => $request->notic,
              'link' =>$request->link,
              'created_at' => Carbon:: now()->toDateTime(),
              'batch_id' => 'public',
          ]);
	}


    	if ($notic) {
    		session()->flash('success','value');
    		return redirect('/admin/all/notice');
    	}else{
    		session()->flash('error','value');
    		return back();
    	}
    }

    public function view_notic($id){
      $data=Notice:: where('status',1)->where('id',$id)->first();
      return view('admin.notice.view',compact('data'));
    }

    public function edit_notic($id){
      $data=Notice:: where('status',1)->where('id',$id)->first();
      return view('admin.notice.edit',compact('data'));
    }
    public function notic_Update(Request $request){
        $id=$request->id;

        $data=[];
        $data['name']=$request->title;
        $data['notice']=$request->notic;
        $data['link']=$request->link;
        $data['updated_at'] = Carbon:: now()->toDateTime();
        
        $batch_id =Notice::where('id',$id)->value('batch_id');
        $data['batch_name'] = DB::table('batchpackages')->where('batch_id', $batch_id)->value('title');



        
        $update =  Notice::where('id',$id)->update($data);
        $notification_history = DB::table('notification_history')->where('notice_id', $id)->delete();
    	   

        if ($update) {
            session()->flash('update','value');
            return redirect('/admin/all/notice');
        }else{
            session()->flash('error','value');
            return back();
        }
    }

    public function delete_notic($id){
      $notic=Notice:: where('status',1)->where('id',$id)->delete();
      $notification_history = DB::table('notification_history')->where('notice_id', $id)->delete();
      if ($notic) {
        session()->flash('delete','value');
            return back();
        }else{
            session()->flash('error','value');
            return back();
        }
    }
}
