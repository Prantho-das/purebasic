<?php

namespace App\Http\Controllers\Admin;

use App\Book;
use App\Http\Controllers\Controller;
use App\BatchCategory;
use App\Batchpackage;
use App\HomeSection;
use App\Membership;
use App\Mentor;
use App\Problem;
use App\Services\Admin\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SectionController extends Controller
{
    public function index()
    {
        $sections = HomeSection::orderBy('order_num')->orderBy('id')->get();
        $older = self::olderVisible($sections);
        $newVisible = $sections->filter(function ($s) { return $s->is_active && self::isNewDesign($s); })->count();
        return view('admin.sections.index', compact('sections', 'older', 'newVisible'));
    }

    /** New-design section types have their own partial; the rest are drawn by the old homepage code. */
    public static function isNewDesign(HomeSection $section)
    {
        return view()->exists('website.home.sections.' . $section->section_type);
    }

    /** Visible sections of the older design. */
    public static function olderVisible($sections)
    {
        return $sections->filter(function ($s) { return $s->is_active && !self::isNewDesign($s); })->values();
    }

    /**
     * Hide every visible older-design section in one step, once the new design is showing.
     * Only is_active changes; content is kept, and each section can be shown again with its switch.
     */
    public function hideOlder()
    {
        $sections = HomeSection::orderBy('order_num')->orderBy('id')->get();
        $older = self::olderVisible($sections);
        $newVisible = $sections->filter(function ($s) { return $s->is_active && self::isNewDesign($s); })->count();

        if ($newVisible === 0) {
            return back()->with('error', 'No new-design section is visible, so the older sections were left as they are.');
        }
        if ($older->isEmpty()) {
            return back()->with('success', 'No older section is visible.');
        }

        $ids = $older->pluck('id')->all();
        DB::transaction(function () use ($ids) {
            HomeSection::whereIn('id', $ids)->where('is_active', 1)->update(['is_active' => 0, 'updated_at' => now()]);
        });
        ActivityLog::record('home_sections.hide_older', 'home_sections', null,
            ['visible' => $ids], ['hidden' => $ids, 'titles' => $older->pluck('title')->all()]);

        return back()->with('success', count($ids) . ' older ' . (count($ids) === 1 ? 'section is' : 'sections are')
            . ' now hidden from the homepage. Their content is kept; use a section\'s switch to show it again.');
    }

    public function create()
    {
        $section = new HomeSection([
            'is_active'    => 1,
            'order_num'    => (int) HomeSection::max('order_num') + 1,
            'section_type' => request('type'),
        ]);
        return view('admin.sections.create', compact('section'));
    }

    public function store(Request $request)
    {
        $data = $this->validateSection($request);
        $data['dynamic_data'] = [];

        if ($request->hasFile('main_image')) {
            $data['main_image'] = $request->file('main_image')->store('images', 'public');
        }

        $section = HomeSection::create($data);

        return redirect()
            ->route('admin.sections.data-input', $section->id)
            ->with('success', 'Section created. Now add its content below.');
    }

    public function edit(HomeSection $section)
    {
        return view('admin.sections.edit', compact('section'));
    }

    public function update(Request $request, HomeSection $section)
    {
        $data = $this->validateSection($request);

        // Each type stores differently shaped content, so a type change starts empty.
        if ($data['section_type'] !== $section->section_type) {
            $data['dynamic_data'] = [];
        }

        if ($request->filled('remove_main_image') && $section->main_image) {
            Storage::disk('public')->delete($section->main_image);
            $data['main_image'] = null;
        }

        if ($request->hasFile('main_image')) {
            if ($section->main_image) {
                Storage::disk('public')->delete($section->main_image);
            }
            $data['main_image'] = $request->file('main_image')->store('images', 'public');
        }

        $section->update($data);
        return redirect()->route('admin.sections.index')->with('success', 'Section "' . $section->title . '" updated.');
    }

    public function destroy(HomeSection $section)
    {
        if ($section->main_image) {
            Storage::disk('public')->delete($section->main_image);
        }
        $title = $section->title;
        $section->delete();
        return redirect()->route('admin.sections.index')->with('success', 'Section "' . $title . '" deleted.');
    }

    /** Show / hide a section on the homepage with one click. */
    public function toggle(HomeSection $section)
    {
        $section->update(['is_active' => !$section->is_active]);
        $state = $section->is_active ? 'now visible on' : 'now hidden from';
        return back()->with('success', '"' . $section->title . '" is ' . $state . ' the homepage.');
    }

    /** Move a section one place up or down. */
    public function move(Request $request, HomeSection $section)
    {
        $direction = $request->input('direction') === 'up' ? -1 : 1;
        $sections  = HomeSection::orderBy('order_num')->orderBy('id')->get()->values();
        $index     = $sections->search(function ($s) use ($section) {
            return $s->id === $section->id;
        });
        $target    = $index + $direction;

        if ($index !== false && $target >= 0 && $target < $sections->count()) {
            $ordered = $sections->all();
            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

            DB::transaction(function () use ($ordered) {
                foreach ($ordered as $position => $s) {
                    if ((int) $s->order_num !== $position + 1) {
                        $s->update(['order_num' => $position + 1]);
                    }
                }
            });
        }

        return back();
    }

    public function dataInput(HomeSection $section)
    {
        $type = $section->section_type;

        $mentors = $type === 'mentor'
            ? Mentor::select('id', 'name')->orderBy('name')->get()
            : collect();

        $batches = in_array($type, ['batch', 'hero_slider'])
            ? Membership::select('id', 'plan')->orderBy('id', 'desc')->get()
            : collect();

        $batch_categories = in_array($type, ['batch_category', 'batch_finder'])
            ? BatchCategory::select('id', 'name')->orderBy('name')->get()
            : collect();

        $books = $type === 'books'
            ? Book::all()->sortBy('display_name', SORT_NATURAL | SORT_FLAG_CASE)->values()
            : collect();

        $problems = $type === 'testimonial'
            ? Problem::select('id', 'name', 'review', 'status')->orderBy('id', 'desc')->get()
            : collect();

        $notices = $type === 'notice'
            ? DB::table('notices')->select('id', 'notice', 'batch_name')->orderBy('id', 'desc')->get()
            : collect();

        // Hero editor: courses split into "on the website" and "hidden", plus link suggestions for buttons.
        $heroCourses = $type === 'hero_slider' ? $this->heroCourses($batches) : [];
        $linkOptions = $type === 'hero_slider' ? $this->linkOptions() : [];

        $trackCategories = $type === 'batch_finder' ? $this->trackCategories($batch_categories) : [];

        return view('admin.sections.data-input', compact('section', 'mentors', 'batches', 'batch_categories', 'books', 'problems', 'notices', 'heroCourses', 'linkOptions', 'trackCategories'));
    }

    /**
     * Category choices for Batch finder tracks: every category, plus category numbers that website
     * courses use but that no longer exist, each with how many website courses it holds.
     */
    private function trackCategories($categories)
    {
        $counts = Batchpackage::where('showing_status', 1)->selectRaw('batch_category, count(*) as n')
            ->groupBy('batch_category')->pluck('n', 'batch_category');
        $out = [];
        foreach ($categories as $c) {
            $n = (int) ($counts[$c->id] ?? 0);
            $out[] = ['id' => (int) $c->id, 'label' => $c->name . ' (' . $n . ' on the website)'];
        }
        $known = $categories->pluck('id')->map('intval')->all();
        foreach ($counts as $id => $n) {
            $id = (int) $id;
            if ($id > 0 && !in_array($id, $known, true)) {
                $out[] = ['id' => $id, 'label' => 'Category no. ' . $id . ', no name yet (' . (int) $n . ' on the website)'];
            }
        }
        return $out;
    }

    /**
     * Course choices for hero cards, grouped by whether the course is listed on the website.
     * The value is the membership id (what the card saves); the label prefers the website title.
     */
    private function heroCourses($memberships)
    {
        $packages = Batchpackage::get(['batch_id', 'title', 'showing_status'])->keyBy('batch_id');
        $groups = ['On the website' => [], 'Hidden from the website' => []];

        foreach ($memberships as $m) {
            $package = $packages->get($m->id);
            $label = trim($package->title ?? '') ?: ($m->plan ?: 'Course #' . $m->id);
            $group = ($package && $package->showing_status == 1) ? 'On the website' : 'Hidden from the website';
            $groups[$group][$m->id] = $label;
        }

        foreach ($groups as &$items) {
            natcasesort($items);
        }

        return array_filter($groups);
    }

    /** Pages offered as suggestions in hero link fields (same list as the menu editor). */
    private function linkOptions()
    {
        $options = [];
        foreach (MenuController::sitePages() as $group) {
            if ($group['key'] === 'hidden-courses') continue;
            foreach ($group['items'] as $item) {
                $options[] = ['url' => $item['url'], 'label' => $item['label']];
            }
        }
        return $options;
    }

    /**
     * Save the repeatable content of a section.
     *
     * Every row posts its current image path in a hidden "*_existing_image[]" field,
     * so removing or reordering rows never attaches an image to the wrong item.
     * The stored shape of dynamic_data is unchanged (the homepage reads it directly).
     */
    public function saveData(Request $request, $id)
    {
        $section = HomeSection::findOrFail($id);

        switch ($section->section_type) {
            case 'mentor':
                $request->validate([
                    'mentor_name.*'        => 'nullable|integer',
                    'mentor_image.*'       => 'nullable|image|max:2048',
                    'mentor_youtube_url.*' => ['nullable', 'regex:/(youtube\.com|youtu\.be)/i'],
                ], $this->itemMessages());
                $items = [];
                foreach ((array) $request->mentor_name as $k => $mentorId) {
                    if (empty($mentorId)) continue;
                    $item = ['mentor_id' => $mentorId, 'bio' => $request->mentor_bio[$k] ?? ''];
                    $this->attachImage($item, $request, 'mentor_image', 'mentor_existing_image', $k, 'mentors');
                    if (!empty($request->mentor_youtube_url[$k])) {
                        $item['youtube_url'] = $request->mentor_youtube_url[$k];
                    }
                    $items[] = $item;
                }
                break;

            case 'home_slider':
                $request->validate(['slide_main_image.*' => 'nullable|image|max:4096'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->slide_title as $k => $title) {
                    if (empty($title)) continue;
                    $item = [
                        'title'       => $title,
                        'subtitle'    => $request->slide_subtitle[$k] ?? '',
                        'enroll_text' => ($request->slide_enroll_text[$k] ?? null) ?: 'Click to Enroll in 30+ Free courses',
                        'enroll_link' => ($request->slide_enroll_link[$k] ?? null) ?: '#',
                    ];
                    $this->attachImage($item, $request, 'slide_main_image', 'slide_existing_image', $k, 'slider-images', 'main_image');
                    $items[] = $item;
                }
                break;

            case 'batch':
                $request->validate(['batch_image.*' => 'nullable|image|max:2048'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->batch_id as $k => $batchId) {
                    $batch = $batchId ? Membership::find($batchId) : null;
                    if (!$batch) continue;
                    $item = ['batch_id' => $batchId, 'batch_data' => $batch->toArray()];
                    $this->attachImage($item, $request, 'batch_image', 'batch_existing_image', $k, 'post-graduate-images');
                    $items[] = $item;
                }
                break;

            case 'batch_category':
                $request->validate(['batch_image.*' => 'nullable|image|max:2048'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->batch_category_id as $k => $categoryId) {
                    $category = $categoryId ? BatchCategory::find($categoryId) : null;
                    if (!$category) continue;
                    $category->total_course = Batchpackage::where('batch_category', $categoryId)->count();
                    $item = ['batch_category_id' => $categoryId, 'batch_category_data' => $category->toArray()];
                    $this->attachImage($item, $request, 'batch_image', 'batch_existing_image', $k, 'batch-category-images');
                    $items[] = $item;
                }
                break;

            case 'books':
                $request->validate(['book_image.*' => 'nullable|image|max:2048'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->book_id as $k => $bookId) {
                    $book = $bookId ? Book::find($bookId) : null;
                    if (!$book) continue;
                    $item = [
                        'book_id'   => $bookId,
                        'book_name' => $request->book_name[$k] ?? '',
                        'book_data' => $book->toArray(),
                    ];
                    $this->attachImage($item, $request, 'book_image', 'book_existing_image', $k, 'book-images');
                    $items[] = $item;
                }
                break;

            case 'hero_slider':
                $request->validate(['item_image.*.*' => 'nullable|image|max:2048'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->slide_title as $s => $title) {
                    if (empty($title)) continue;
                    $slide = [
                        'title'           => $title,
                        'promotion_title' => $request->slide_promotion_title[$s] ?? '',
                        'enroll_text'     => ($request->enroll_text[$s] ?? null) ?: 'Click To Enroll',
                        'enroll_link'     => ($request->enroll_link[$s] ?? null) ?: '#',
                        'items'           => [],
                    ];
                    foreach ((array) ($request->items[$s] ?? []) as $c => $card) {
                        $type = $card['type'] ?? 'course';
                        $cardData = ['type' => $type];

                        if ($type === 'course') {
                            $course = !empty($card['course_id']) ? Membership::find($card['course_id']) : null;
                            if (!$course) continue; // empty card: skip
                            $cardData['course_id']   = $course->id;
                            // Use the title the website shows for this course, as in the editor's course list.
                            $websiteTitle = Batchpackage::where('batch_id', $course->id)->value('title');
                            $cardData['course_name'] = trim((string) $websiteTitle) ?: ($course->plan ?? 'Course');
                            // Site-relative, so the link keeps working on any domain.
                            $cardData['course_link'] = '/batch_details/' . $course->id;
                        } else {
                            if (empty($card['custom_name'])) continue;
                            $cardData['custom_name'] = $card['custom_name'];
                            $cardData['custom_link'] = ($card['custom_link'] ?? null) ?: '#';
                        }

                        $old  = $card['existing_image'] ?? null;
                        $file = $request->file("item_image.$s.$c");
                        if ($file && $file->isValid()) {
                            if ($old) Storage::disk('public')->delete($old);
                            $cardData['image'] = $file->store('hero-items', 'public');
                        } elseif ($old) {
                            $cardData['image'] = $old;
                        }
                        $slide['items'][] = $cardData;
                    }
                    $items[] = $slide;
                }
                break;

            case 'locations':
                $request->validate([
                    'location_name.*' => 'nullable|string|max:255',
                    'location_map.*'  => 'nullable|string|max:1000',
                ]);
                $items = [];
                foreach ((array) $request->location_name as $k => $name) {
                    if (empty($name)) continue;
                    $items[] = ['name' => $name, 'map_location' => $request->location_map[$k] ?? '#'];
                }
                break;

            case 'testimonial':
                $request->validate(['testimonial_image.*' => 'nullable|image|max:2048'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->problem_id as $k => $problemId) {
                    $problem = $problemId ? Problem::find($problemId) : null;
                    if (!$problem) continue;
                    $item = ['problem_id' => $problemId, 'review_data' => $problem->toArray()];
                    $this->attachImage($item, $request, 'testimonial_image', 'testimonial_existing_image', $k, 'testimonial-images');
                    $items[] = $item;
                }
                break;

            case 'notice':
                $request->validate(['notice_image.*' => 'nullable|image|max:2048'], $this->itemMessages());
                $items = [];
                foreach ((array) $request->notice_id as $k => $noticeId) {
                    $notice = $noticeId ? DB::table('notices')->where('id', $noticeId)->first() : null;
                    if (!$notice) continue;
                    $item = ['notice_id' => $noticeId, 'notice_data' => (array) $notice];
                    $this->attachImage($item, $request, 'notice_image', 'notice_existing_image', $k, 'notice-images');
                    $items[] = $item;
                }
                break;

            case 'static_design':
                $items = [];
                foreach ((array) $request->item_type as $k => $type) {
                    $label = $request->item_label[$k] ?? '';
                    if (empty($type) || empty($label)) continue;
                    $items[] = ['type' => $type, 'label' => $label];
                }
                break;

            case 'hero_intro':
            case 'batch_finder':
            case 'features':
            case 'cta_band':
            case 'steps':
            case 'contact':
                $items = $this->structuredData($request, $section->section_type);
                $heading = trim((string) $request->input('section_title', ''));
                if ($heading !== '') {
                    $section->title = mb_substr($heading, 0, 255);
                }
                break;

            default:
                return back()->with('error', 'This section type has no editable content.');
        }

        $section->update(['dynamic_data' => $items]);

        $info = $section->type_info;
        $count = count($section->items);
        return redirect()
            ->route('admin.sections.data-input', $section->id)
            ->with('success', 'Saved! "' . $section->title . '" now has ' . $count . ' ' . $info['item'] . ($count === 1 ? '' : 's') . '.');
    }

    /** Settings fields each structured (new design) section keeps, with their maximum length. */
    const STRUCTURED_SETTINGS = [
        'hero_intro'   => ['badge' => 120, 'title_accent' => 160, 'text' => 600, 'btn1_text' => 60, 'btn1_link' => 500,
                           'btn2_text' => 60, 'btn2_link' => 500, 'courses_btn_text' => 60, 'picker_title' => 120, 'picker_text' => 200],
        'batch_finder' => ['eyebrow' => 80, 'button_text' => 40, 'empty_text' => 400, 'empty_button' => 60, 'empty_link' => 500],
        'features'     => ['eyebrow' => 80],
        'cta_band'     => ['text' => 600],
        'steps'        => ['eyebrow' => 80],
        'contact'      => ['eyebrow' => 80, 'map_title' => 80, 'map_note' => 160, 'map_link' => 1000, 'map_embed' => 4000],
    ];

    /** Builds ['settings' => [...], 'items' => [...]] for the new-design section types. */
    private function structuredData(Request $request, $type)
    {
        $limits = self::STRUCTURED_SETTINGS[$type];
        $rules = [];
        foreach ($limits as $key => $max) {
            $rules["s.$key"] = "nullable|string|max:$max";
        }
        $request->validate($rules, [
            's.*.max' => 'One of the texts is too long (at most :max characters).',
        ]);

        $settings = [];
        foreach ($limits as $key => $max) {
            $value = trim((string) $request->input("s.$key", ''));
            $settings[$key] = substr($key, -5) === '_link' ? $this->safeLink($value) : $value;
        }
        // The map embed keeps only a checked Google Maps embed address, never the pasted HTML.
        if (array_key_exists('map_embed', $settings) && $settings['map_embed'] !== '') {
            $embed = \App\HomeSection::mapEmbedUrl($settings['map_embed']);
            if ($embed === null) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    's.map_embed' => 'The map must come from Google Maps: open the place, choose Share → Embed a map → Copy HTML, and paste it here.',
                ]);
            }
            $settings['map_embed'] = $embed;
        }

        $col = function ($name, $k) use ($request) {
            return trim((string) ($request->input($name)[$k] ?? ''));
        };
        $items = [];

        switch ($type) {
            case 'hero_intro':
                foreach ((array) $request->stat_label as $k => $label) {
                    $label = trim((string) $label);
                    $source = in_array($col('stat_source', $k), ['text', 'batches', 'students'], true) ? $col('stat_source', $k) : 'text';
                    $value = mb_substr($col('stat_value', $k), 0, 30);
                    if ($label === '' || ($source === 'text' && $value === '')) continue;
                    $items[] = ['source' => $source, 'value' => $value, 'label' => mb_substr($label, 0, 60)];
                }
                break;

            case 'batch_finder':
                $categories = (array) $request->input('track_categories', []);
                foreach ((array) $request->track_name as $k => $name) {
                    $name = trim((string) $name);
                    if ($name === '') continue;
                    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($categories[$k] ?? [])))));
                    $items[] = [
                        'name'       => mb_substr($name, 0, 40),
                        'sub'        => mb_substr($col('track_sub', $k), 0, 120),
                        'icon'       => $this->iconKey($col('track_icon', $k)),
                        'categories' => $ids,
                    ];
                }
                break;

            case 'features':
                foreach ((array) $request->feature_name as $k => $name) {
                    $name = trim((string) $name);
                    if ($name === '') continue;
                    $items[] = [
                        'icon' => $this->iconKey($col('feature_icon', $k)),
                        'name' => mb_substr($name, 0, 60),
                        'desc' => mb_substr($col('feature_desc', $k), 0, 200),
                    ];
                }
                break;

            case 'cta_band':
                foreach ((array) $request->button_text as $k => $text) {
                    $text = trim((string) $text);
                    if ($text === '') continue;
                    $items[] = [
                        'text'  => mb_substr($text, 0, 60),
                        'link'  => $this->safeLink($col('button_link', $k)) ?: '#',
                        'style' => $col('button_style', $k) === 'light' ? 'light' : 'primary',
                    ];
                }
                break;

            case 'steps':
                foreach ((array) $request->step_title as $k => $title) {
                    $title = trim((string) $title);
                    if ($title === '') continue;
                    $items[] = ['title' => mb_substr($title, 0, 80), 'text' => mb_substr($col('step_text', $k), 0, 300)];
                }
                break;

            case 'contact':
                foreach ((array) $request->row_label as $k => $label) {
                    $label = trim((string) $label);
                    if ($label === '' || $col('row_value', $k) === '') continue;
                    $items[] = [
                        'label' => mb_substr($label, 0, 60),
                        'value' => mb_substr($col('row_value', $k), 0, 400),
                        'link'  => $this->safeLink($col('row_link', $k)),
                    ];
                }
                break;
        }

        return ['settings' => $settings, 'items' => $items];
    }

    private function iconKey($key)
    {
        return array_key_exists($key, \App\Support\HomeIcons::ICONS) ? $key : 'star';
    }

    /** Keeps links that are safe to put in an href: http(s), mailto, tel, site paths and #anchors. */
    private function safeLink($link)
    {
        $link = trim((string) $link);
        if ($link === '') return '';
        if (preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $link)) return $link;
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) return ''; // javascript:, data: and other schemes
        return 'https://' . $link; // "wa.me/880..." typed without a scheme
    }

    /** Use a newly uploaded file if there is one, otherwise keep the row's current image. */
    private function attachImage(array &$item, Request $request, $fileField, $existingField, $key, $dir, $target = 'image')
    {
        $file = $request->file("$fileField.$key");
        if ($file && $file->isValid()) {
            $item[$target] = $file->store($dir, 'public');
        } elseif (!empty($request->input("$existingField.$key"))) {
            $item[$target] = $request->input("$existingField.$key");
        }
    }

    /** Plain-language validation messages for the content editor. */
    private function itemMessages()
    {
        return [
            '*image*.image'              => 'Every image must be a picture file (JPG, PNG, GIF or WEBP).',
            '*image*.max'                => 'One of the images is too large. Images must be :max KB or smaller.',
            'mentor_youtube_url.*.regex' => 'Video links must be YouTube links (youtube.com or youtu.be).',
        ];
    }

    private function validateSection(Request $request)
    {
        $data = $request->validate([
            'title'        => 'required|string|max:255',
            'subtitle'     => 'nullable|string',
            'section_type' => 'required|in:' . implode(',', array_keys(HomeSection::TYPES)),
            'main_image'   => 'nullable|image|max:4096',
            'order_num'    => 'required|integer|min:0',
            'primary_link' => 'nullable|string|max:500',
        ], [
            'section_type.required' => 'Please choose what kind of section this is.',
            'section_type.in'       => 'Please choose what kind of section this is.',
        ]);

        unset($data['main_image']);
        $data['is_active'] = $request->filled('is_active') ? 1 : 0;
        return $data;
    }
}
