<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\SitePage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Admin → CMS → Pages: edit the sections of website pages such as About us.
 * Sections and fields come from config/site_pages.php.
 */
class PageController extends Controller
{
    public function index()
    {
        $pages = [];
        foreach (config('site_pages.pages', []) as $slug => $page) {
            $row = SitePage::findSlug($slug);
            $content = SitePage::contentFor($slug);
            $pages[] = [
                'slug'     => $slug,
                'page'     => $page,
                'sections' => count($page['sections']),
                'hidden'   => collect($content)->where('_visible', false)->count(),
                'updated'  => $row ? $row->updated_at : null,
            ];
        }

        return view('admin.pages.index', [
            'pages'      => $pages,
            'tableReady' => SitePage::tableReady(),
        ]);
    }

    public function edit($slug)
    {
        $page = SitePage::definition($slug);
        abort_unless($page, 404);

        $row = SitePage::findSlug($slug);

        return view('admin.pages.edit', [
            'slug'       => $slug,
            'page'       => $page,
            'content'    => SitePage::contentFor($slug),
            'icons'      => config('site_pages.icons', []),
            'updated'    => $row ? $row->updated_at : null,
            'tableReady' => SitePage::tableReady(),
        ]);
    }

    public function update(Request $request, $slug)
    {
        $page = SitePage::definition($slug);
        abort_unless($page, 404);

        if (!SitePage::tableReady()) {
            return back()->withInput()->with('error',
                'Pages can’t be saved yet because the database is not up to date. Run “php artisan migrate”, then try again.');
        }

        $request->validate($this->rules($page), [
            'image'   => 'Please choose an image file (JPG, PNG or WEBP).',
            'mimes'   => 'Please choose a :values file.',
            'max'     => 'This is too long or too large (the limit is :max).',
            'integer' => 'Please enter a whole number.',
            'min'     => 'The number must be at least :min.',
        ], $this->attributeNames($page));

        $row = SitePage::firstOrNew(['slug' => $slug]);
        $old = is_array($row->content) ? $row->content : [];
        $new = [];

        foreach ($page['sections'] as $key => $section) {
            $input = (array) $request->input("s.$key", []);
            $values = [];

            if (!empty($section['toggle'])) {
                $values['_visible'] = !empty($input['_visible']);
            }

            foreach ($section['fields'] as $name => $field) {
                switch ($field['type']) {
                    case 'image':
                        $current = $old[$key][$name] ?? null;
                        $file = $request->file("s.$key.$name");
                        if ($file && $file->isValid()) {
                            if ($current) Storage::disk('public')->delete($current);
                            $current = $file->store('pages', 'public');
                        } elseif (!empty($input[$name . '_remove']) && $current) {
                            Storage::disk('public')->delete($current);
                            $current = null;
                        }
                        $values[$name] = $current;
                        break;

                    case 'file':   // a PDF, kept under storage/app/public/pages/files with a readable name
                        $current = $old[$key][$name] ?? null;
                        $file = $request->file("s.$key.$name");
                        if ($file && $file->isValid()) {
                            if ($current) Storage::disk('public')->delete($current);
                            $base = \Illuminate\Support\Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: $name;
                            $current = $file->storeAs('pages/files', mb_substr($base, 0, 60) . '-' . \Illuminate\Support\Str::random(6) . '.pdf', 'public');
                        } elseif (!empty($input[$name . '_remove']) && $current) {
                            Storage::disk('public')->delete($current);
                            $current = null;
                        }
                        $values[$name] = $current;
                        break;

                    case 'lines':
                        $lines = preg_split('/\r\n|\r|\n/', (string) ($input[$name] ?? ''));
                        $lines = array_values(array_filter(array_map('trim', $lines), 'strlen'));
                        $values[$name] = array_slice($lines, 0, $field['max_items'] ?? 20);
                        break;

                    case 'cards':
                        $cards = [];
                        for ($i = 0; $i < ($field['count'] ?? 4); $i++) {
                            $card = $input[$name][$i] ?? [];
                            $cards[] = [
                                'icon'  => array_key_exists($card['icon'] ?? '', config('site_pages.icons', [])) ? $card['icon'] : 'check',
                                'title' => trim((string) ($card['title'] ?? '')),
                                'text'  => trim((string) ($card['text'] ?? '')),
                            ];
                        }
                        $values[$name] = $cards;
                        break;

                    case 'switch':
                        $values[$name] = !empty($input[$name]);
                        break;

                    case 'number':
                        $values[$name] = (int) ($input[$name] ?? ($field['default'] ?? 0));
                        break;

                    default: // text, textarea
                        $values[$name] = trim((string) ($input[$name] ?? ''));
                }
            }

            $new[$key] = $values;
        }

        $row->content = $new;
        $row->save();

        return redirect()->route('admin.pages.edit', $slug)
            ->with('success', '“' . $page['title'] . '” page saved. Changes are live on the website.');
    }

    /** "Founder → Photo" instead of "s.founder.photo" in error messages. */
    private function attributeNames(array $page)
    {
        $names = [];
        foreach ($page['sections'] as $key => $section) {
            foreach ($section['fields'] as $name => $field) {
                $names["s.$key.$name"] = $section['label'] . ' → ' . $field['label'];
                if ($field['type'] === 'cards') {
                    for ($i = 0; $i < ($field['count'] ?? 4); $i++) {
                        $names["s.$key.$name.$i.title"] = $section['label'] . ' → card ' . ($i + 1) . ' title';
                        $names["s.$key.$name.$i.text"] = $section['label'] . ' → card ' . ($i + 1) . ' text';
                    }
                }
            }
        }
        return $names;
    }

    /** Validation rules built from the page definition. */
    private function rules(array $page)
    {
        $rules = [];
        foreach ($page['sections'] as $key => $section) {
            foreach ($section['fields'] as $name => $field) {
                $path = "s.$key.$name";
                switch ($field['type']) {
                    case 'image':
                        $rules[$path] = 'nullable|image|mimes:jpeg,jpg,png,webp|max:3072';
                        break;
                    case 'file':
                        $rules[$path] = 'nullable|file|mimes:pdf|max:10240';
                        break;
                    case 'number':
                        $rules[$path] = 'nullable|integer|min:' . ($field['min'] ?? 0) . '|max:' . ($field['max'] ?? 1000);
                        break;
                    case 'cards':
                        $rules["$path.*.title"] = 'nullable|string|max:80';
                        $rules["$path.*.text"] = 'nullable|string|max:300';
                        break;
                    case 'text':
                    case 'textarea':
                        $rules[$path] = 'nullable|string|max:' . ($field['max'] ?? 1000);
                        break;
                    case 'lines':
                        $rules[$path] = 'nullable|string|max:3000';
                        break;
                }
            }
        }
        return $rules;
    }
}
