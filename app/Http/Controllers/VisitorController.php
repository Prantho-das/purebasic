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
        $link = new Visitor();
        $link->forceFill(['status' => 1, 'sl' => (int) Visitor::max(\DB::raw('CAST(sl AS UNSIGNED)')) + 1]);
        return view('admin.visitor.form', compact('link'));
    }

    public function store(Request $request)
    {
        $data = $this->linkData($request, null);
        $data['status'] = 1;
        $data['created_at'] = Carbon::now()->toDateTimeString();
        $id = \DB::table('visitors')->insertGetId($data);
        \App\Services\Admin\ActivityLog::record('download.create', 'visitors', $id, null, $data);
        return redirect()->route('downloads.edit', $id)->with('success', 'Link added.');
    }

    public function edit($id)
    {
        $link = Visitor::findOrFail($id);
        return view('admin.visitor.form', compact('link'));
    }

    public function update(Request $request, $id)
    {
        $link = \DB::table('visitors')->where('id', $id)->first();
        abort_if(!$link, 404);
        $before = $after = [];
        foreach ($this->linkData($request, $link) as $k => $val) {
            if ((string) $link->$k !== (string) $val) {
                $before[$k] = $link->$k;
                $after[$k] = $val;
            }
        }
        if (!$after) {
            return redirect()->route('downloads.edit', $id)->with('success', 'Nothing changed.');
        }
        \DB::table('visitors')->where('id', $id)->update($after + ['updated_at' => Carbon::now()]);
        \App\Services\Admin\ActivityLog::record('download.update', 'visitors', (int) $id, $before, $after);
        return redirect()->route('downloads.edit', $id)->with('success', 'Saved.');
    }

    /** Validated columns. A new image replaces the shown one; the old file stays on disk. */
    private function linkData(Request $request, $link)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'url' => ['required', 'max:255', 'regex:#^https?://\S+$#i'],
            'sl' => 'nullable|integer|min:0|max:99999',
            'image' => 'nullable|file|max:4096',
        ], [
            'name.required' => 'Enter the name students see.',
            'url.required' => 'Enter the download address.',
            'url.regex' => 'Enter a full address starting with http:// or https://.',
            'sl.integer' => 'Order must be a whole number.',
            'image.max' => 'The image must be 4 MB or smaller.',
        ]);
        $data = [
            'name' => trim($request->input('name')),
            'url' => trim($request->input('url')),
            'sl' => $request->filled('sl') ? (string) (int) $request->input('sl') : null,
        ];
        if ($request->hasFile('image')) {
            $data['image'] = SafeUpload::image($request->file('image'), 'uploads/user', 'boooks', 'image');
        }
        return $data;
    }
}
