<?php

namespace App\Http\Controllers\Admin;

use App\Book;
use App\Http\Controllers\Controller;
use App\LectureSheet;
use App\Membership;
use App\BatchCategory;
use App\Batchpackage;
use App\Menu;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    /** Where each menu type is shown on the website. */
    const LOCATIONS = [
        'header'  => ['label' => 'Header menu',     'icon' => 'fa-window-maximize', 'hint' => 'Main navigation at the top of every page.'],
        'other'   => ['label' => 'Header – extra',  'icon' => 'fa-ellipsis-h',      'hint' => 'Secondary links shown in the header next to the main menu.'],
        'footer'  => ['label' => 'Footer menu',     'icon' => 'fa-grip-lines',      'hint' => 'Links in the website footer.'],
        'sidebar' => ['label' => 'Sidebar',         'icon' => 'fa-columns',         'hint' => 'Not shown on the website at the moment.'],
    ];

    public function index()
    {
        // All menus, active or not, so disabled items can be found and re-enabled.
        $menus = Menu::root()->with('allChildren')->orderBy('sort_order')->orderBy('id')->get()->groupBy('menu_type');
        $locations = self::LOCATIONS;
        $total = Menu::count();

        return view('admin.menus.index', compact('menus', 'locations', 'total'));
    }

    /** Who sees the item: everyone, only visitors who aren't logged in, or only logged-in students. */
    public function visibility(Request $request, Menu $menu)
    {
        $this->validate($request, ['visibility' => 'required|in:' . implode(',', array_keys(Menu::VISIBILITY))]);
        $menu->update(['visibility' => $request->input('visibility')]);
        $who = ['all' => 'everyone', 'guest' => 'visitors who are not logged in', 'student' => 'logged-in students'][$menu->visibility];
        return redirect()->to(route('admin.menus.index') . '#menu-' . $menu->id)
            ->with('success', '"' . $menu->name . '" is now shown to ' . $who . '.');
    }

    public function toggle(Menu $menu)
    {
        $menu->update(['is_active' => !$menu->is_active]);
        return back()->with('success', '"' . $menu->name . '" is now ' . ($menu->is_active ? 'shown on' : 'hidden from') . ' the website.');
    }

    /**
     * Move an item one place up or down among its siblings (same menu, same parent).
     * The whole group is renumbered 1, 2, 3… so items that shared a position get a clear order.
     */
    public function move(Menu $menu, $direction)
    {
        $siblings = Menu::where('menu_type', $menu->menu_type)
            ->where(function ($q) use ($menu) {
                $menu->parent_id ? $q->where('parent_id', $menu->parent_id) : $q->whereNull('parent_id');
            })
            ->orderBy('sort_order')->orderBy('id')->get()->values();

        $index = $siblings->search(function ($m) use ($menu) { return $m->id === $menu->id; });
        $target = $direction === 'up' ? $index - 1 : $index + 1;

        if ($index !== false && isset($siblings[$target])) {
            $moved = $siblings[$index];
            $siblings[$index] = $siblings[$target];
            $siblings[$target] = $moved;
        }

        foreach ($siblings as $position => $item) {
            if ((int) $item->sort_order !== $position + 1) {
                $item->sort_order = $position + 1;
                $item->save();
            }
        }

        return redirect()->to(route('admin.menus.index') . '#menu-' . $menu->id)
            ->with('success', '"' . $menu->name . '" moved ' . ($direction === 'up' ? 'up' : 'down') . '.');
    }

    /** Options shared by the create and edit forms. */
    private function formData(Menu $menu)
    {
        $exclude = $menu->exists ? $this->descendantIds($menu)->push($menu->id)->all() : [];

        return [
            'menu'            => $menu,
            'parents'         => Menu::whereNotIn('id', $exclude)->orderBy('menu_type')->orderBy('sort_order')->get(),
            'locations'       => self::LOCATIONS,
            'batches'         => Batchpackage::orderBy('title')->pluck('title', 'id')->toArray(),
            'batchCategories' => BatchCategory::orderBy('name')->pluck('name', 'id')->toArray(),
            // Class and Book pages don't exist on the website (their links resolve to "#"), so these
            // long lists are only loaded for an existing item that already uses one of them.
            'classes'         => $menu->model_name === 'Class' ? LectureSheet::orderBy('title')->pluck('title', 'id')->toArray() : null,
            'books'           => $menu->model_name === 'Book' ? Book::all()->sortBy('display_name', SORT_NATURAL | SORT_FLAG_CASE)->pluck('display_name', 'id')->toArray() : null,
            'sitePages'       => $this->sitePages(),
            // Slugs used by other items, so the form can suggest a unique one
            'takenSlugs'      => Menu::when($menu->exists, function ($q) use ($menu) { $q->where('id', '!=', $menu->id); })->pluck('slug')->all(),
        ];
    }

    /**
     * Every page a menu can link to, grouped for the "Choose a page" picker.
     * Paths are relative ("/about_us") so links keep working on any domain.
     * Only pages that load for visitors are listed; login-only ones are marked.
     */
    public static function sitePages()
    {
        $groups = [];

        $groups[] = [
            'key' => 'main', 'label' => 'Main pages', 'icon' => 'fa-home', 'open' => true,
            'items' => [
                ['label' => 'Home',            'url' => '/'],
                ['label' => 'About us',        'url' => '/about_us'],
                ['label' => 'All courses',     'url' => '/batches'],
                ['label' => 'Books',           'url' => '/books'],
                ['label' => 'Notices',         'url' => '/notices'],
                ['label' => 'News',            'url' => '/news'],
                ['label' => 'Help',            'url' => '/help'],
                ['label' => 'Contact',         'url' => '/contact'],
                ['label' => 'Search',          'url' => '/search'],
                ['label' => 'Privacy policy',  'url' => '/privacy-policy.html'],
            ],
        ];

        $groups[] = [
            'key' => 'account', 'label' => 'Student account', 'icon' => 'fa-user-graduate', 'open' => true,
            'items' => [
                ['label' => 'Student login',         'url' => '/student/login'],
                ['label' => 'Student registration',  'url' => '/student/register'],
                ['label' => 'Free demo registration','url' => '/demo/register'],
                ['label' => 'Question bank',         'url' => '/question_bank', 'note' => 'Students must log in'],
                ['label' => 'Exam points',           'url' => '/exam-point',    'note' => 'Students must log in'],
                ['label' => 'Result sheet',          'url' => '/result-sheet',  'note' => 'Students must log in'],
            ],
        ];

        $categories = BatchCategory::orderBy('name')->get(['id', 'name']);
        $groups[] = [
            'key' => 'categories', 'label' => 'Course categories', 'icon' => 'fa-layer-group', 'open' => false,
            'empty' => 'No course categories yet. Add them under Batch Category.',
            'items' => $categories->map(function ($c) {
                return ['label' => $c->name, 'url' => '/batches/category/' . $c->id];
            })->all(),
        ];

        // Course pages use the package's membership id (batchpackages.batch_id), see WebsiteController@batch_details
        $packages = Batchpackage::orderBy('title')->get(['id', 'batch_id', 'title', 'showing_status']);
        $groups[] = [
            'key' => 'courses', 'label' => 'Courses', 'icon' => 'fa-graduation-cap', 'open' => false,
            'empty' => 'No courses are shown on the website right now.',
            'items' => $packages->where('showing_status', 1)->map(function ($p) {
                return ['label' => $p->title, 'url' => '/batch_details/' . $p->batch_id];
            })->values()->all(),
        ];
        $groups[] = [
            'key' => 'hidden-courses', 'label' => 'Courses hidden from the website', 'icon' => 'fa-eye-slash', 'open' => false,
            'hint' => 'These are not listed on the site, but their page can still be linked.',
            'items' => $packages->where('showing_status', '!=', 1)->map(function ($p) {
                return ['label' => $p->title, 'url' => '/batch_details/' . $p->batch_id, 'note' => 'Hidden'];
            })->values()->all(),
        ];

        return $groups;
    }

    private function descendantIds(Menu $menu)
    {
        $ids = collect();
        foreach (Menu::where('parent_id', $menu->id)->get() as $child) {
            $ids->push($child->id);
            $ids = $ids->merge($this->descendantIds($child));
        }
        return $ids;
    }
    public function create()
    {
        $menu = new Menu([
            'menu_type'  => request('type', 'header'),
            'link_type'  => 'custom',
            'is_active'  => true,
            'sort_order' => (int) Menu::max('sort_order') + 1,
            'parent_id'  => request('parent'),
        ]);
        return view('admin.menus.create', $this->formData($menu));
    }

    public function store(Request $request)
    {


        $this->validate($request, [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:menus,slug',
            'menu_type' => 'required|in:header,footer,sidebar,other',
            'parent_id' => 'nullable|exists:menus,id',
            'sort_order' => 'required|integer|min:0',
            'link_type' => 'required|in:custom,model',
            'custom_url' => 'required_if:link_type,custom|nullable|string|max:500',
            'model_name' => 'required_if:link_type,model|nullable|in:Batch,Class,Book,BatchCategory',
            'batch_id' => 'required_if:model_name,Batch|nullable|exists:batchpackages,id',
            'class_id' => 'required_if:model_name,Class|nullable|exists:lecture_sheets,id',
            'batch_category_id' => 'required_if:model_name,BatchCategory|nullable|exists:batch_categories,id',
            'book_id' => 'required_if:model_name,Book|nullable|exists:books,id',
            'visibility' => 'nullable|in:' . implode(',', array_keys(Menu::VISIBILITY)),
        ]);

        // Ensure only relevant ID is set
        $data = $request->all();
        if($request->filled('is_active')){
            $data['is_active']=1;
        }else{
            $data['is_active']=0;
        }

        $data['batch_id'] = $request->model_name === 'Batch' ? $request->batch_id : null;
        $data['class_id'] = $request->model_name === 'Class' ? $request->class_id : null;
        $data['book_id'] = $request->model_name === 'Book' ? $request->book_id : null;
        $data['batch_category_id'] = $request->model_name === 'BatchCategory' ? $request->batch_category_id : null;
        unset($data['route_name']); // No longer needed
        $data['visibility'] = $request->input('visibility') ?: 'all';

        Menu::create($data);

        return redirect()->route('admin.menus.index')->with('success', 'Menu item "' . $data['name'] . '" created.');
    }

    public function show(Menu $menu)
    {
        // Not needed for simple CRUD
    }

    public function edit(Menu $menu)
    {
        return view('admin.menus.edit', $this->formData($menu));
    }

    public function update(Request $request, Menu $menu)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|unique:menus,slug,' . $menu->id,
            'menu_type' => 'required|in:header,footer,sidebar,other',
            'parent_id' => 'nullable|exists:menus,id',
            'sort_order' => 'required|integer|min:0',
            'link_type' => 'required|in:custom,model',
            'custom_url' => 'required_if:link_type,custom|nullable|string|max:500',
            'model_name' => 'required_if:link_type,model|nullable|in:Batch,Class,Book,BatchCategory',
            'batch_id' => 'required_if:model_name,Batch|nullable|exists:batchpackages,id',
            'class_id' => 'required_if:model_name,Class|nullable|exists:lecture_sheets,id',
            'batch_category_id' => 'required_if:model_name,BatchCategory|nullable|exists:batch_categories,id',
            'book_id' => 'required_if:model_name,Book|nullable|exists:books,id',
            'visibility' => 'nullable|in:' . implode(',', array_keys(Menu::VISIBILITY)),
        ]);

        $data = $request->all();
        if($request->filled('is_active')){
            $data['is_active']=1;
        }else{
            $data['is_active']=0;
        }
        $data['batch_id'] = $request->model_name === 'Batch' ? $request->batch_id : null;
        $data['class_id'] = $request->model_name === 'Class' ? $request->class_id : null;
        $data['book_id'] = $request->model_name === 'Book' ? $request->book_id : null;
        $data['batch_category_id'] = $request->model_name === 'BatchCategory' ? $request->batch_category_id : null;
        unset($data['route_name']);
        $data['visibility'] = $request->input('visibility') ?: 'all';

        $menu->update($data);

        return redirect()->route('admin.menus.index')->with('success', 'Menu item "' . $menu->name . '" updated.');
    }

    public function destroy(Menu $menu)
    {
        // Remove sub-items too, otherwise they become invisible orphans.
        $ids = $this->descendantIds($menu)->push($menu->id);
        Menu::whereIn('id', $ids)->delete();

        $extra = $ids->count() > 1 ? ' and ' . ($ids->count() - 1) . ' sub-item(s)' : '';
        return redirect()->route('admin.menus.index')->with('success', '"' . $menu->name . '"' . $extra . ' deleted.');
    }
}