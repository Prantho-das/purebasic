<?php

namespace App\Http\Controllers\Admin;

use App\BatchCategory;
use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Course categories (batch_categories). Course cards pick one (batchpackages.batch_category); the website's
 * courses page lists active categories that have visible cards as filter links (/batches/category/{id}), and the
 * home page's categories section shows active ones only. Inactive categories stay listed here so they can be
 * switched back on. A category used by course cards,
 * or with sub-categories, can't be deleted.
 */
class BatchCategoryController extends Controller
{
    const TYPES = ['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Hybrid'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', $request->query('search', '')));
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';

        $categories = BatchCategory::with('parent')
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($x) use ($q) {
                    $like = '%' . addcslashes($q, '%_\\') . '%';
                    $x->where('name', 'like', $like)->orWhere('slug', 'like', $like);
                });
            })
            ->when($status !== 'all', function ($w) use ($status) {
                $w->where('status', $status === 'active' ? 1 : 0);
            })
            ->orderByDesc('status')->orderBy('name')
            ->paginate(50);
        $categories->appends(array_filter(['q' => $q, 'status' => $status === 'all' ? null : $status]));

        $ids = $categories->pluck('id')->all();
        $cards = $ids ? DB::table('batchpackages')->whereIn('batch_category', $ids)
            ->selectRaw('batch_category, count(*) as n, sum(showing_status = 1) as shown')->groupBy('batch_category')->get()->keyBy('batch_category') : collect();
        $children = $ids ? BatchCategory::whereIn('parent_id', $ids)->selectRaw('parent_id, count(*) as n')->groupBy('parent_id')->pluck('n', 'parent_id') : collect();
        $counts = BatchCategory::selectRaw('count(*) as all_n, sum(status = 1) as active, sum(status = 0) as inactive')->first();

        $missing = $this->missing();

        return view('admin.batch-categories.index', compact('categories', 'cards', 'children', 'counts', 'q', 'status', 'missing'));
    }

    public function create(Request $request)
    {
        // ?for=N: create the category that course cards already point to as number N (it doesn't exist).
        $for = $this->missing()->firstWhere('id', (int) $request->query('for'));
        return view('admin.batch-categories.form', ['category' => new BatchCategory(['status' => 1, 'type' => 'online']), 'parents' => $this->parents(null), 'for' => $for]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }
        $category = new BatchCategory();
        $category->forceFill($data);
        // Keep the number that course cards already use, but only for a number that is used and missing.
        if ($request->filled('for_id') && ($for = $this->missing()->firstWhere('id', (int) $request->input('for_id')))) {
            $category->id = $for->id;
        }
        $category->save();
        ActivityLog::record('category.create', 'batch_categories', $category->id, null, $category->only(array_keys($data)));

        return redirect()->route('admin.batch-categories.index')->with('success', 'Category "' . $category->name . '" added.');
    }

    /** There is no separate detail page; the edit page shows everything about a category. */
    public function show(BatchCategory $batchCategory)
    {
        return redirect()->route('admin.batch-categories.edit', $batchCategory->id);
    }

    public function edit(BatchCategory $batchCategory)
    {
        return view('admin.batch-categories.form', [
            'category' => $batchCategory,
            'parents' => $this->parents($batchCategory),
            'cardCount' => DB::table('batchpackages')->where('batch_category', $batchCategory->id)->count(),
            'childCount' => $batchCategory->children()->count(),
        ]);
    }

    public function update(Request $request, BatchCategory $batchCategory)
    {
        $data = $this->validated($request, $batchCategory);
        $before = $batchCategory->only(array_keys($data));
        // A replaced or removed image file is kept on disk (uploaded media is never deleted).
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        } elseif ((bool) $request->input('remove_image')) {
            $data['image'] = null;
        }
        $batchCategory->update($data);
        ActivityLog::record('category.update', 'batch_categories', $batchCategory->id, $before, $batchCategory->only(array_keys($data)));

        return redirect()->route('admin.batch-categories.index')->with('success', 'Category "' . $batchCategory->name . '" saved.');
    }

    public function destroy(BatchCategory $batchCategory)
    {
        $cards = DB::table('batchpackages')->where('batch_category', $batchCategory->id)->count();
        if ($cards > 0) {
            return back()->with('error', '"' . $batchCategory->name . '" is used by ' . $cards . ' course ' . str_plural('card', $cards) . '. Move them to another category, or switch this one off instead.');
        }
        if ($batchCategory->children()->count() > 0) {
            return back()->with('error', '"' . $batchCategory->name . '" has sub-categories. Move or delete them first.');
        }

        $row = $batchCategory->toArray();
        $batchCategory->delete();   // its image file is kept
        ActivityLog::record('category.delete', 'batch_categories', $row['id'], $row, null);

        return redirect()->route('admin.batch-categories.index')->with('success', 'Category "' . $row['name'] . '" deleted.');
    }

    /**
     * Category numbers that course cards point to but that don't exist as a category
     * (e.g. after the table was emptied): [id, cards, sample card titles].
     */
    private function missing()
    {
        return DB::table('batchpackages as b')->leftJoin('batch_categories as c', 'c.id', '=', 'b.batch_category')
            ->whereNull('c.id')->where('b.batch_category', '>', 0)
            ->groupBy('b.batch_category')
            ->selectRaw('b.batch_category as id, count(*) as cards, substring_index(group_concat(b.title order by b.id desc separator \'||\'), \'||\', 3) as samples')
            ->orderByDesc('cards')->get()
            ->map(function ($m) { $m->id = (int) $m->id; $m->samples = array_filter(explode('||', (string) $m->samples)); return $m; });
    }

    /** Top-level categories that can be a parent (not the category itself). */
    private function parents($category)
    {
        return BatchCategory::whereNull('parent_id')
            ->when($category && $category->id, function ($w) use ($category) {
                $w->where('id', '!=', $category->id);
            })
            ->orderBy('name')->get(['id', 'name', 'status']);
    }

    private function validated(Request $request, $category)
    {
        // The address name is optional: it is made from the name when left blank.
        // Names in Bangla have no Latin letters to make one from, so they get "category-" and a short code.
        $slug = Str::slug((string) ($request->input('slug') ?: $request->input('name')));
        if ($slug === '' && trim((string) $request->input('name')) !== '') {
            $slug = 'category-' . substr(md5(trim((string) $request->input('name'))), 0, 6);
        }
        $request->merge(['slug' => $slug]);
        $id = $category ? $category->id : 'NULL';

        $data = $request->validate([
            'name' => 'required|string|max:100|unique:batch_categories,name,' . $id,
            'slug' => 'required|string|max:100|unique:batch_categories,slug,' . $id,
            'description' => 'nullable|string|max:2000',
            'type' => 'required|in:' . implode(',', array_keys(self::TYPES)),
            'parent_id' => 'nullable|integer|exists:batch_categories,id',
            'fee_range' => 'nullable|string|max:50',
            'image' => 'nullable|image|max:2048',
        ], [
            'name.unique' => 'Another category already has this name.',
            'slug.unique' => 'Another category already uses this address name.',
            'slug.required' => 'Enter a name.',
        ]);

        if ($category && (int) $request->input('parent_id') === (int) $category->id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => 'A category can\'t be its own parent.']);
        }
        if ($category && $request->filled('parent_id') && $category->children()->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['parent_id' => 'This category has sub-categories, so it must stay top-level.']);
        }

        unset($data['image']);
        $data['parent_id'] = $request->filled('parent_id') ? (int) $request->input('parent_id') : null;
        // an unticked checkbox sends nothing, so read it explicitly
        $data['status'] = $request->input('status') ? 1 : 0;

        return $data;
    }
}
