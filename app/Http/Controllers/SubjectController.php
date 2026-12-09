<?php

namespace App\Http\Controllers;

use App\Category;
use App\Modeltest;
use App\Services\Admin\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Subjects (table "categories"). Lectures (lecture_sheets.category) and chapters (chapters.subject)
 * store the subject's NAME, not its id, so a subject in use is never renamed or archived here:
 * that would cut its lectures off from students.
 */
class SubjectController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function allsubject(Request $request)
    {
        $tab = $request->query('tab') === 'archived' ? 'archived' : 'current';
        $subject = $this->withUsage(DB::table('categories as c'))
            ->where('c.status', $tab === 'archived' ? 0 : 1)
            ->orderByRaw('c.serial is null, c.serial')->orderBy('c.name')
            ->get();
        $counts = DB::table('categories')->selectRaw('sum(status = 1) as current, sum(status = 0) as archived')->first();

        return view('admin.subject.all', compact('subject', 'tab', 'counts'));
    }

    public function showModelTests($id)
    {
        $model = Modeltest::where('subject', $id)->orderBy('id', 'asc')->get();
        return view('admin.subject.allmodeltests', compact('model'));
    }

    public function addsubject()
    {
        return view('admin.subject.add');
    }

    public function subjectUploads(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $data['name'];
        $data['status'] = 1;
        $data['created_at'] = Carbon::now()->toDateTimeString();
        $id = DB::table('categories')->insertGetId($data);
        ActivityLog::record('subject.create', 'categories', $id, null, $data);

        return redirect('/admin/all/subject')->with('success', 'Subject "' . $data['name'] . '" added.');
    }

    public function viewsubject($id)
    {
        $data = Category::where('status', 1)->where('id', $id)->first();
        return view('admin.subject.view', compact('data'));
    }

    public function editsubject($id)
    {
        $data = $this->withUsage(DB::table('categories as c'))->where('c.status', 1)->where('c.id', $id)->first();
        abort_if(!$data, 404);
        return view('admin.subject.edit', compact('data'));
    }

    public function subjectUpdate(Request $request)
    {
        $id = (int) $request->id;
        $before = $this->withUsage(DB::table('categories as c'))->where('c.id', $id)->first();
        abort_if(!$before, 404);
        $data = $this->validated($request, $id);

        if ($data['name'] !== $before->name && ($before->lectures + $before->chapters) > 0) {
            return back()->withInput()->with('error', 'This subject is used by ' . $before->chapters . ' chapters and '
                . $before->lectures . ' lectures, which store its name. Renaming it would hide those lectures from students, so the name was not changed.');
        }
        if ($data['name'] !== $before->name) {
            $data['slug'] = $data['name'];
        }
        $data['updated_at'] = Carbon::now()->toDateTimeString();
        DB::table('categories')->where('id', $id)->update($data);
        ActivityLog::record('subject.update', 'categories', $id,
            ['name' => $before->name, 'serial' => $before->serial, 'qb_serial' => $before->qb_serial, 'price' => $before->price], $data);

        return redirect('/admin/all/subject')->with('success', 'Subject "' . $data['name'] . '" saved.');
    }

    /** Archive (status 0) instead of delete; refused while chapters or lectures use the subject. */
    public function deletesubject($id)
    {
        $s = $this->withUsage(DB::table('categories as c'))->where('c.id', $id)->where('c.status', 1)->first();
        abort_if(!$s, 404);
        if ($s->lectures + $s->chapters > 0) {
            return back()->with('error', '"' . $s->name . '" is used by ' . $s->chapters . ' chapters and ' . $s->lectures
                . ' lectures. It can be archived only when nothing uses it.');
        }
        DB::table('categories')->where('id', $id)->update(['status' => 0, 'updated_at' => Carbon::now()]);
        ActivityLog::record('subject.archive', 'categories', (int) $id, ['status' => 1], ['status' => 0]);

        return back()->with('success', '"' . $s->name . '" archived. You can restore it from the Archived tab.');
    }

    public function restoresubject($id)
    {
        $s = DB::table('categories')->where('id', $id)->where('status', 0)->first();
        abort_if(!$s, 404);
        DB::table('categories')->where('id', $id)->update(['status' => 1, 'updated_at' => Carbon::now()]);
        ActivityLog::record('subject.restore', 'categories', (int) $id, ['status' => 0], ['status' => 1]);

        return back()->with('success', '"' . $s->name . '" restored.');
    }

    private function withUsage($query)
    {
        return $query->select('c.*')
            ->selectSub(DB::table('chapters as ch')->selectRaw('count(*)')->whereColumn('ch.cat_id', 'c.id')->where('ch.status', 1), 'chapters')
            ->selectSub(DB::table('lecture_sheets as l')->selectRaw('count(*)')->whereColumn('l.category', 'c.name')->where('l.status', 1), 'lectures');
    }

    private function validated(Request $request, $ignoreId = null)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100|regex:/^[^<>]+$/',
            'serial' => 'nullable|numeric|min:0|max:100000',
            'qb_serial' => 'nullable|numeric|min:0|max:100000',
            'price' => 'nullable|numeric|min:0|max:10000000',
        ]);
        $data['name'] = trim($data['name']);
        $dupe = DB::table('categories')->where('name', $data['name'])->when($ignoreId, function ($q) use ($ignoreId) {
            $q->where('id', '!=', $ignoreId);
        })->exists();
        if ($dupe) {
            throw \Illuminate\Validation\ValidationException::withMessages(['name' => 'A subject with this name already exists.']);
        }
        foreach (['serial', 'qb_serial', 'price'] as $k) {
            $data[$k] = isset($data[$k]) && $data[$k] !== '' ? $data[$k] : null;
        }
        return $data;
    }
}
