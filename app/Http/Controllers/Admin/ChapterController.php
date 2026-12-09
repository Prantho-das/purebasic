<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\Concerns\ReturnsToList;
use App\Services\Admin\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Chapters belong to a subject by chapters.cat_id; lectures belong to a chapter by lecture_sheets.cp_id.
 * The student site lists only chapters with status 1, so archiving hides a chapter (and the way to
 * its lectures) exactly as deleting did, but can be undone. Nothing is deleted.
 */
class ChapterController extends Controller
{
    use ReturnsToList;

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'archived' ? 'archived' : 'current';
        $subject = ctype_digit((string) $request->query('subject')) ? (int) $request->query('subject') : null;
        $q = trim((string) $request->query('q', $request->query('search', '')));

        $base = DB::table('chapters as ch')
            ->when($subject, function ($w) use ($subject) {
                $w->where('ch.cat_id', $subject);
            })
            ->when($q !== '', function ($w) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $w->where(function ($x) use ($q, $like) {
                    $x->where('ch.name', 'like', $like);
                    if (ctype_digit($q)) {
                        $x->orWhere('ch.id', (int) $q);
                    }
                });
            });
        $counts = (clone $base)->selectRaw('sum(ch.status = 1) as current, sum(ch.status = 0) as archived')->first();

        $chapters = $base->where('ch.status', $tab === 'archived' ? 0 : 1)
            ->leftJoin('categories as c', 'c.id', '=', 'ch.cat_id')
            ->select('ch.id', 'ch.cat_id', 'ch.name', 'ch.literature', 'ch.serial', 'ch.qb_serial', 'ch.price', 'c.name as subject_name')
            ->selectSub(DB::table('lecture_sheets as l')->selectRaw('count(*)')->whereColumn('l.cp_id', 'ch.id')->where('l.status', 1), 'lectures')
            ->orderBy('c.name')->orderByRaw('ch.serial is null, ch.serial')->orderBy('ch.id')
            ->paginate(50);
        $chapters->appends(array_filter(['tab' => $tab === 'archived' ? 'archived' : null, 'subject' => $subject, 'q' => $q]));

        $categories = DB::table('categories')->where('status', 1)->orderBy('name')->get(['id', 'name']);

        return view('admin.chapter.add', compact('chapters', 'categories', 'tab', 'subject', 'q', 'counts'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $data['subject'] = DB::table('categories')->where('id', $data['cat_id'])->value('name');
        $data['status'] = 1;
        $data['created_at'] = Carbon::now();
        $id = DB::table('chapters')->insertGetId($data);
        ActivityLog::record('chapter.create', 'chapters', $id, null, $data);

        return redirect('/admin/chapter/create?subject=' . $data['cat_id'])->with('success', 'Chapter "' . $data['name'] . '" added.');
    }

    public function edit($id)
    {
        $data = DB::table('chapters as ch')->leftJoin('categories as c', 'c.id', '=', 'ch.cat_id')
            ->where('ch.id', $id)->select('ch.*', 'c.name as subject_name')
            ->selectSub(DB::table('lecture_sheets as l')->selectRaw('count(*)')->whereColumn('l.cp_id', 'ch.id')->where('l.status', 1), 'lectures')
            ->first();
        abort_if(!$data, 404);
        $back = $this->listUrl('admin/chapter/create');
        return view('admin.chapter.edit', compact('data', 'back'));
    }

    public function update(Request $request, $id)
    {
        $before = DB::table('chapters')->where('id', $id)->first();
        abort_if(!$before, 404);
        $data = $this->validated($request, false);
        $data['updated_at'] = Carbon::now();
        DB::table('chapters')->where('id', $id)->update($data);
        ActivityLog::record('chapter.update', 'chapters', (int) $id,
            array_intersect_key((array) $before, $data), $data);

        $back = $request->input('back');
        $list = url('admin/chapter/create');
        $target = is_string($back) && ($back === $list || strpos($back, $list . '?') === 0) ? $back : 'admin/chapter/create';
        return redirect($target)->with('success', 'Chapter "' . $data['name'] . '" saved.');
    }

    public function archive($id)
    {
        $ch = DB::table('chapters')->where('id', $id)->where('status', 1)->first();
        abort_if(!$ch, 404);
        DB::table('chapters')->where('id', $id)->update(['status' => 0, 'updated_at' => Carbon::now()]);
        ActivityLog::record('chapter.archive', 'chapters', (int) $id, ['status' => 1], ['status' => 0]);
        return back()->with('success', '"' . $ch->name . '" archived. You can restore it from the Archived tab.');
    }

    public function restore($id)
    {
        $ch = DB::table('chapters')->where('id', $id)->where('status', 0)->first();
        abort_if(!$ch, 404);
        DB::table('chapters')->where('id', $id)->update(['status' => 1, 'updated_at' => Carbon::now()]);
        ActivityLog::record('chapter.restore', 'chapters', (int) $id, ['status' => 0], ['status' => 1]);
        return back()->with('success', '"' . $ch->name . '" restored.');
    }

    private function validated(Request $request, $withSubject)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'literature' => 'nullable|string|max:1000',
            'serial' => 'nullable|integer|min:0|max:100000',
            'qb_serial' => 'nullable|numeric|min:0|max:100000',
            'price' => 'nullable|numeric|min:0|max:10000000',
        ];
        if ($withSubject) {
            $rules['cat_id'] = 'required|integer|exists:categories,id';
        }
        $data = $request->validate($rules, ['cat_id.required' => 'Choose a subject.']);
        $data['name'] = trim($data['name']);
        foreach (['literature', 'serial', 'qb_serial', 'price'] as $k) {
            $data[$k] = isset($data[$k]) && $data[$k] !== '' ? $data[$k] : null;
        }
        return $data;
    }
}
