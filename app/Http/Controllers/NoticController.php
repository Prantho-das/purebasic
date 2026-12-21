<?php

namespace App\Http\Controllers;

use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $name = SafeUpload::image($image, 'uploads/review', 'lc_image', 'photo');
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


           $imageName = SafeUpload::image($image, 'uploads/review', 'lc_image', 'photo');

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




    /** Notices: search, batch filter ("public" = website notice), 50 per page. */
    public function all_Notic(Request $request){
      $q = trim((string) $request->query('q', ''));
      $batch = (string) $request->query('batch', '');
      $notic = DB::table('notices as n')
        ->leftJoin('memberships as m', DB::raw('cast(m.id as char)'), '=', 'n.batch_id')
        ->where('n.status', 1)
        ->when($q !== '', function ($w) use ($q) {
          $like = '%' . addcslashes($q, '%_\\') . '%';
          $w->where(function ($x) use ($like) {
            $x->where('n.name', 'like', $like)->orWhere('n.notice', 'like', $like);
          });
        })
        ->when($batch !== '', function ($w) use ($batch) {
          $w->where('n.batch_id', $batch);
        })
        ->select('n.id', 'n.name', 'n.notice', 'n.link', 'n.batch_id', 'n.batch_name', 'n.created_at', 'm.plan')
        ->selectSub(DB::table('notification_history as h')->selectRaw('count(*)')->whereColumn('h.notice_id', 'n.id'), 'sent')
        ->orderBy('n.id', 'desc')
        ->paginate(50);
      $notic->appends(array_filter(['q' => $q, 'batch' => $batch]));
      $batches = DB::table('notices as n')->join('memberships as m', DB::raw('cast(m.id as char)'), '=', 'n.batch_id')
        ->where('n.status', 1)->distinct()->orderBy('m.id', 'desc')->get(['m.id', 'm.plan']);
      $hasPublic = DB::table('notices')->where('status', 1)->where('batch_id', 'public')->exists();
    	return view('admin.notice.all', compact('notic', 'q', 'batch', 'batches', 'hasPublic'));
    }
    /** Add a notice: to the website ("public") or to one or more batches (one row per batch, as before). */
    public function add_Notic(){
      return $this->noticeForm(new Notice());
    }

    public function notic_Uploads(Request $request){
      if (!$request->filled('audience')) {   // older callers send only batch[]: no batch meant the website
        $request->merge(['audience' => $request->input('batch') ? 'batches' : 'public']);
      }
      $this->validate($request, $this->noticeRules() + [
        'audience' => 'required|in:public,batches',
        'batch'    => 'required_if:audience,batches|array',
        'batch.*'  => 'integer|exists:memberships,id',
      ], $this->noticeMessages() + [
        'batch.required_if' => 'Choose at least one batch, or send it to the website.',
      ]);
      $notice = $this->noticeFields($request);
      $now = Carbon::now()->toDateTimeString();
      $targets = $request->input('audience') === 'batches' ? array_values(array_unique(array_map('intval', (array) $request->input('batch')))) : ['public'];

      $ids = DB::transaction(function () use ($targets, $notice, $now) {
        $ids = [];
        foreach ($targets as $batch) {
          $ids[] = DB::table('notices')->insertGetId($notice + [
            'batch_id'   => (string) $batch,
            'batch_name' => $batch === 'public' ? null : DB::table('batchpackages')->where('batch_id', $batch)->value('title'),
            'status'     => 1,
            'created_at' => $now,
            'updated_at' => $now,
          ]);
        }
        return $ids;
      });
      foreach ($ids as $i => $id) {
        \App\Services\Admin\ActivityLog::record('notice.create', 'notices', $id, null, $notice + ['batch_id' => (string) $targets[$i]]);
      }

      $where = $targets === ['public'] ? 'on the website' : 'to ' . count($targets) . ' ' . str_plural('batch', count($targets));
      return redirect('/admin/all/notice')->with('success', 'Notice “' . str_limit($notice['name'], 60) . '” sent ' . $where . '.');
    }

    public function view_notic($id){
      $data = Notice::where('status', 1)->find($id);
      if (!$data) {
        return $this->noticeGone($id);
      }
      $readCount = DB::table('notification_history')->where('notice_id', $id)->count();
      return view('admin.notice.view', compact('data', 'readCount'));
    }

    public function edit_notic($id){
      $data = Notice::where('status', 1)->find($id);
      return $data ? $this->noticeForm($data) : $this->noticeGone($id);
    }

    /** A notice that no longer exists: back to the list, saying who deleted it and when (from the activity log). */
    private function noticeGone($id){
      $log = DB::table('admin_activity_log as l')->leftJoin('users as u', 'u.id', '=', 'l.user_id')
        ->where('l.action', 'notice.delete')->where('l.subject_id', (int) $id)
        ->orderBy('l.id', 'desc')->first(['l.before', 'l.created_at', 'u.name']);
      if (!$log) {
        return redirect('/admin/all/notice')->with('error', 'Notice #' . (int) $id . ' doesn’t exist.');
      }
      $title = json_decode((string) $log->before, true)['notice']['name'] ?? '';
      return redirect('/admin/all/notice')->with('error', 'Notice #' . (int) $id . ($title !== '' ? ' “' . str_limit($title, 60) . '”' : '')
        . ' was deleted ' . Carbon::parse($log->created_at)->format('d M Y, g:i A') . ($log->name ? ' by ' . $log->name : '')
        . '. Its text is kept in the activity log.');
    }

    /** Save an edit. By default it shows as new to students again (their "read" marks are cleared, as before). */
    public function notic_Update(Request $request){
      $data = Notice::where('status', 1)->find((int) $request->input('id'));
      if (!$data) {
        return $this->noticeGone((int) $request->input('id'));
      }
      $this->validate($request, $this->noticeRules(), $this->noticeMessages());

      $fields = $this->noticeFields($request);
      if ($data->batch_id !== 'public') {
        $fields['batch_name'] = DB::table('batchpackages')->where('batch_id', $data->batch_id)->value('title') ?? $data->batch_name;
      }
      $before = array_intersect_key($data->getAttributes(), $fields);
      $changed = array_filter($fields, function ($v, $k) use ($before) { return (string) $v !== (string) ($before[$k] ?? ''); }, ARRAY_FILTER_USE_BOTH);

      $cleared = 0;
      if ($changed) {
        DB::table('notices')->where('id', $data->id)->update($changed + ['updated_at' => Carbon::now()->toDateTimeString()]);
      }
      if ($request->input('mark_unread') && $changed) {
        $cleared = DB::table('notification_history')->where('notice_id', $data->id)->delete();
      }
      if ($changed) {
        \App\Services\Admin\ActivityLog::record('notice.update', 'notices', $data->id,
          array_intersect_key($before, $changed), $changed + ['read_marks_cleared' => $cleared]);
      }

      return redirect('/admin/all/notice')->with('success', $changed
        ? 'Notice “' . str_limit($fields['name'], 60) . '” saved' . ($cleared ? ' and shown as new to ' . $cleared . ' ' . str_plural('student', $cleared) . ' again.' : '.')
        : 'Nothing changed.');
    }

    private function noticeForm(Notice $data){
      $batches = Membership::where('status', 1)->orderBy('id', 'desc')->get(['id', 'plan', 'show']);
      $readCount = $data->exists ? DB::table('notification_history')->where('notice_id', $data->id)->count() : 0;
      return view('admin.notice.form', compact('data', 'batches', 'readCount'));
    }

    private function noticeRules(){
      return [
        'title' => 'required|string|max:255',
        'notic' => 'nullable|string|max:60000',
        'link'  => 'nullable|string|max:1000',
      ];
    }

    private function noticeMessages(){
      return ['title.required' => 'Please enter a title.'];
    }

    /** Title, cleaned rich text (it is shown unescaped on the Notices page) and link. */
    private function noticeFields(Request $request){
      $link = trim((string) $request->input('link'));
      return [
        'name'   => trim((string) $request->input('title')),
        'notice' => (string) \App\Support\RichText::clean($request->input('notic')),
        'link'   => $link === '' ? null : $link,
      ];
    }

    /**
     * Delete a notice and its delivery rows (as before: that is what takes it off students' feeds).
     * The full rows go to the activity log first, so a mistaken delete can be put back by hand.
     */
    public function delete_notic($id){
      $n = DB::table('notices')->where('status', 1)->where('id', $id)->first();
      abort_if(!$n, 404);
      $history = DB::table('notification_history')->where('notice_id', $id)->get();
      DB::transaction(function () use ($id) {
        DB::table('notification_history')->where('notice_id', $id)->delete();
        DB::table('notices')->where('id', $id)->delete();
      });
      \App\Services\Admin\ActivityLog::record('notice.delete', 'notices', (int) $id,
        ['notice' => (array) $n, 'notification_history' => $history->map(function ($r) { return (array) $r; })->all()], null);
      return back()->with('success', 'Notice "' . str_limit($n->name, 60) . '" deleted.');
    }
}
