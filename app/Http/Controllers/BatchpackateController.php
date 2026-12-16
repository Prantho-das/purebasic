<?php

namespace App\Http\Controllers;

use App\BatchCategory;
use App\Batchpackage;
use App\Membership;
use App\Services\Admin\ActivityLog;
use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Course cards (table batchpackages): what the website shows for each batch.
 *
 * The numbered columns keep their old meaning (see App\Batchpackage). Old cards used fild_4 … fild_10 as
 * free-text feature lines, so link fields accept any text and are never rewritten unless the admin changes them.
 * Empty values are stored the way the readers expect: fild_7 and fild_8 as the text 'null' (the week numbering
 * reads a real NULL as week 0), the link fields as NULL (a 'null' text showed a broken "Join" button).
 */
class BatchpackateController extends Controller
{
    /** Form input => column, with how an empty value is stored. */
    const FIELDS = [
        'title'           => ['title', ''],
        'coverage'        => ['fild_1', null],
        'fees'            => ['fild_2', null],
        'duration'        => ['fild_3', null],
        'content_link'    => ['fild_4', null],
        'schedule_link'   => ['fild_5', null],
        'group_link'      => ['fild_6', null],
        'root_batch'      => ['fild_7', 'null'],
        'week_from'       => ['fild_8', 'null'],
        'live_link'       => ['fild_9', null],
        'extra_line'      => ['fild_10', null],
        'more_link'       => ['link', null],
        'promotion_video' => ['promotion_video', null],
    ];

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
            ->when(ctype_digit((string) $request->category), function ($q) use ($request) {
                $q->where('batch_category', (int) $request->category);
            })
            ->orderBy('id', 'desc')
            ->paginate(20)
            ->appends(request()->query());
        $categories = BatchCategory::pluck('name', 'id');
        return view('admin.batchpackage.all', compact('datas', 'categories'));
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
        ActivityLog::record('course_card.archive', 'batchpackages', $card->id, $before, ['status' => 0]);

        return redirect('admin/batchPackage')->with('success', 'Course card removed from the list. The record is kept.');
    }

    public function create(Request $request)
    {
        $card = (new Batchpackage)->forceFill(['showing_status' => 1, 'batch_category' => 2, 'status' => 1]);
        if ($request->filled('batch') && ($batch = Membership::find($request->batch))) {
            $card->batch_id = $batch->id;
            $card->title = $batch->plan;
        }
        return $this->form($card);
    }

    public function store(Request $request)
    {
        $card = new Batchpackage;
        $data = $this->validated($request, $card);
        $card->forceFill($data);
        $card->status = 1;
        $card->save();
        ActivityLog::record('course_card.create', 'batchpackages', $card->id, null, $data);

        return redirect('admin/batchPackage/edit/' . $card->id)->with('success', 'Course card “' . $card->title . '” added.');
    }

    public function edit($id)
    {
        return $this->form(Batchpackage::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $card = Batchpackage::findOrFail($id);
        $data = $this->validated($request, $card);

        $before = [];
        $after = [];
        foreach ($data as $col => $value) {
            $old = $card->getOriginal($col);
            if ((string) $old !== (string) $value || ($old === null) !== ($value === null)) {
                $before[$col] = $old;
                $after[$col] = $value;
            }
        }
        if ($after) {
            $card->forceFill($after);
            $card->save();
            ActivityLog::record('course_card.update', 'batchpackages', $card->id, $before, $after);
        }

        return redirect('admin/batchPackage/edit/' . $card->id)->with('success', $after ? 'Course card saved.' : 'Nothing changed.');
    }

    private function form(Batchpackage $card)
    {
        $batches = Membership::orderBy('id', 'desc')->get(['id', 'plan', 'status']);
        $categories = BatchCategory::orderBy('name')->get(['id', 'name', 'status']);
        $usedBy = Batchpackage::where('status', 1)->where('id', '!=', (int) $card->id)->pluck('id', 'batch_id');
        return view('admin.batchpackage.form', compact('card', 'batches', 'categories', 'usedBy'));
    }

    /** Validated columns => values, ready to save. */
    private function validated(Request $request, Batchpackage $card)
    {
        $categoryIds = BatchCategory::pluck('id')->map(function ($id) { return (string) $id; })->all();
        if ($card->exists) {
            $categoryIds[] = (string) $card->batch_category;   // keep a category that no longer exists
        }
        if (!$categoryIds) {
            $categoryIds = ['1', '2'];
        }

        $request->validate([
            'batch_id'        => 'required|integer|exists:memberships,id',
            'title'           => 'required|string|max:255',
            'batch_category'  => 'required|in:' . implode(',', array_unique($categoryIds)),
            'coverage'        => 'nullable|string|max:255',
            'fees'            => 'nullable|string|max:2000',
            'duration'        => 'nullable|string|max:255',
            'content_link'    => 'nullable|string|max:255',
            'schedule_link'   => 'nullable|string|max:255',
            'group_link'      => 'nullable|string|max:255',
            'live_link'       => 'nullable|string|max:255',
            'root_batch'      => 'nullable|string|max:255',
            'week_from'       => 'nullable|string|max:255',
            'extra_line'      => 'nullable|string|max:255',
            'more_link'       => 'nullable|string|max:2000',
            'promotion_video' => 'nullable|string|max:255',
            'cover_image'     => 'nullable|file|max:4096',
        ], [
            'batch_id.required' => 'Choose the batch this card sells.',
            'batch_id.exists'   => 'That batch no longer exists.',
            'cover_image.max'   => 'The cover photo must be 4 MB or smaller.',
        ]);

        $errors = [];
        $batchId = (int) $request->input('batch_id');
        $taken = Batchpackage::where('status', 1)->where('batch_id', $batchId)->where('id', '!=', (int) $card->id)->value('id');
        if ($taken) {
            $errors['batch_id'] = 'Course card #' . $taken . ' already sells this batch. Edit that card instead.';
        }

        $data = ['batch_id' => $batchId, 'batch_category' => (int) $request->input('batch_category')];
        foreach (self::FIELDS as $input => list($col, $empty)) {
            $value = trim((string) $request->input($input));
            $data[$col] = $value === '' ? $empty : $value;
        }

        // Root batch and starting week drive the student's lesson list: a changed value must be a batch id / week number.
        // Old cards hold feature text in these two columns; it is kept as long as it isn't changed.
        $root = $data['fild_7'];
        if ($root !== 'null' && $root !== (string) $card->getOriginal('fild_7')) {
            if (!ctype_digit($root) || !Membership::whereKey((int) $root)->exists()) {
                $errors['root_batch'] = 'Choose a batch from the list, or leave it on “This batch”.';
            } elseif ((int) $root === $batchId) {
                $data['fild_7'] = 'null';
            }
        }
        $week = $data['fild_8'];
        if ($week !== 'null' && $week !== (string) $card->getOriginal('fild_8')) {
            if (!ctype_digit($week) || (int) $week < 1 || (int) $week > 60) {
                $errors['week_from'] = 'Enter a week number from 1 to 60, or leave it blank.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $data['showing_status'] = $request->input('showing_status') ? 1 : 0;

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = SafeUpload::image($request->file('cover_image'), 'uploads/user', 'batch_image', 'cover_image');
        } elseif ($request->input('remove_cover')) {
            $data['cover_image'] = null;   // the file stays on disk
        } elseif (!$card->exists) {
            $data['cover_image'] = null;
        }

        return $data;
    }
}
