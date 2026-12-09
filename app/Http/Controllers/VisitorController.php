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
    /** Download links (table "visitors"). Every reader checks status 1, so archive hides a link everywhere. */
    public function all_books(\Illuminate\Http\Request $request)
    {
        $tab = $request->query('tab') === 'archived' ? 'archived' : 'current';
        $books = Visitor::where('status', $tab === 'archived' ? 0 : 1)->orderBy('id', 'desc')->get();
        $counts = \DB::table('visitors')->selectRaw('sum(status = 1) as current, sum(status = 0) as archived')->first();
        return view('admin.visitor.all', compact('books', 'tab', 'counts'));
    }

    public function archive($id)
    {
        $v = \DB::table('visitors')->where('id', $id)->where('status', 1)->first();
        abort_if(!$v, 404);
        \DB::table('visitors')->where('id', $id)->update(['status' => 0, 'updated_at' => Carbon::now()]);
        \App\Services\Admin\ActivityLog::record('download.archive', 'visitors', (int) $id, ['status' => 1], ['status' => 0]);
        return back()->with('success', '"' . $v->name . '" archived. It no longer shows to students.');
    }

    public function restore($id)
    {
        $v = \DB::table('visitors')->where('id', $id)->where('status', 0)->first();
        abort_if(!$v, 404);
        \DB::table('visitors')->where('id', $id)->update(['status' => 1, 'updated_at' => Carbon::now()]);
        \App\Services\Admin\ActivityLog::record('download.restore', 'visitors', (int) $id, ['status' => 0], ['status' => 1]);
        return back()->with('success', '"' . $v->name . '" restored.');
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
