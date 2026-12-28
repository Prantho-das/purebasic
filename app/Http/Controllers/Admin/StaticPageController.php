<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\StaticPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Website content → Static pages: paste HTML (or upload an .html file), choose an
 * address, publish. The page is then live at /{slug} (StaticPageController, the fallback route).
 */
class StaticPageController extends Controller
{
    public function index(Request $request)
    {
        if (!StaticPages::ready()) {
            return $this->notReady();
        }
        $pages = DB::table('static_pages as p')
            ->leftJoin('users as u', 'u.id', '=', 'p.updated_by')
            ->select('p.id', 'p.title', 'p.slug', 'p.layout', 'p.status', 'p.updated_at', 'u.name as updated_by_name', DB::raw('LENGTH(p.html) AS size'))
            ->orderBy('p.updated_at', 'desc')->orderBy('p.id', 'desc')
            ->get();
        return view('admin.static_pages.index', compact('pages'));
    }

    public function create()
    {
        if (!StaticPages::ready()) {
            return $this->notReady();
        }
        $page = (object) ['id' => null, 'title' => '', 'slug' => '', 'html' => '', 'layout' => 'full', 'meta_description' => null, 'status' => 0];
        return view('admin.static_pages.form', compact('page'));
    }

    public function store(Request $request)
    {
        abort_unless(StaticPages::ready(), 409);
        $data = $this->validated($request, null);
        $now = now();
        $id = DB::table('static_pages')->insertGetId($data + [
            'created_by' => Auth::id(), 'updated_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
        ]);
        $page = DB::table('static_pages')->find($id);
        ActivityLog::record('static_page.create', 'static_pages', $id, null, StaticPages::snapshot($page));
        return redirect()->route('admin.static-pages.edit', $id)->with('success', $this->savedNote($page));
    }

    public function edit($id)
    {
        $page = $this->find($id);
        return view('admin.static_pages.form', compact('page'));
    }

    public function update(Request $request, $id)
    {
        $page = $this->find($id);
        $data = $this->validated($request, $page->id);
        $before = StaticPages::snapshot($page);
        DB::table('static_pages')->where('id', $page->id)->update($data + ['updated_by' => Auth::id(), 'updated_at' => now()]);
        $fresh = DB::table('static_pages')->find($page->id);
        $after = StaticPages::snapshot($fresh);
        $changed = array_keys(array_diff_assoc(array_map('strval', $after), array_map('strval', $before)));
        if (!$changed) {
            return redirect()->route('admin.static-pages.edit', $page->id)->with('success', 'Nothing changed.');
        }
        ActivityLog::record('static_page.update', 'static_pages', $page->id,
            array_intersect_key($before, array_flip($changed)), array_intersect_key($after, array_flip($changed)));
        $note = $this->savedNote($fresh);
        if ($fresh->slug !== $page->slug) {
            $note .= ' The old address /' . $page->slug . ' no longer works.';
        }
        return redirect()->route('admin.static-pages.edit', $page->id)->with('success', $note);
    }

    public function destroy($id)
    {
        $page = $this->find($id);
        DB::table('static_pages')->where('id', $page->id)->delete();
        $full = json_encode($page);
        // keep the HTML too when it fits (the log column is TEXT, 64 KB)
        ActivityLog::record('static_page.delete', 'static_pages', $page->id, strlen($full) < 60000 ? (array) $page : StaticPages::snapshot($page));
        return redirect()->route('admin.static-pages.index')->with('success', 'Deleted “' . $page->title . '”. /' . $page->slug . ' no longer works.');
    }

    private function validated(Request $request, $exceptId)
    {
        $limit = StaticPages::sizeText(StaticPages::MAX_BYTES);
        $request->validate([
            'title' => 'required|string|max:150',
            'slug' => 'nullable|string|max:100',
            'html' => 'nullable|string|max:' . StaticPages::MAX_BYTES,
            'layout' => 'required|in:' . implode(',', StaticPages::LAYOUTS),
            'meta_description' => 'nullable|string|max:300',
            'status' => 'required|in:0,1',
        ], [
            'html.max' => 'The HTML can be at most ' . $limit . '.',
        ]);

        $html = (string) $request->input('html', '');
        $file = $request->file('html_file');
        if ($file) {
            // checked here rather than with rules, so each problem gets a message that says what to do
            if (!$file->isValid()) {
                $tooBig = in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
                throw ValidationException::withMessages(['html_file' => $tooBig
                    ? 'This server takes files up to ' . StaticPages::sizeText(StaticPages::maxUploadBytes()) . ' (PHP upload_max_filesize). Paste the HTML into the box instead, or raise that limit on the server.'
                    : 'The file didn’t upload. Please try again.']);
            }
            if (!in_array(strtolower($file->getClientOriginalExtension()), ['html', 'htm'], true)) {
                throw ValidationException::withMessages(['html_file' => 'Upload an .html or .htm file.']);
            }
            if ($file->getSize() > StaticPages::MAX_BYTES) {
                throw ValidationException::withMessages(['html_file' => 'The HTML file is ' . StaticPages::sizeText($file->getSize()) . '; the limit is ' . $limit . '. Put large images in a folder on the site and link to them instead of keeping them inside the HTML.']);
            }
            $html = (string) file_get_contents($file->getRealPath());
            $html = preg_replace('/^\xEF\xBB\xBF/', '', $html);   // drop a UTF-8 byte-order mark
        }
        $slug = StaticPages::slugify($request->input('slug') ?: $request->input('title'));
        $layout = $request->input('layout');

        $errors = [];
        if ($slug === '') {
            $errors['slug'] = 'Give the page an address, e.g. offer-2027.';
        } elseif ($problem = StaticPages::slugProblem($slug, $exceptId)) {
            $errors['slug'] = $problem;
        }
        if (trim($html) === '' && (int) $request->input('status') === 1) {
            $errors['html'] = 'Add the page’s HTML before publishing.';
        }
        if ($layout === 'site' && StaticPages::isDocument($html)) {
            $errors['layout'] = 'This HTML is a whole page (it has <html>). Choose “Full page”, or paste only the part inside <body>.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $meta = trim((string) $request->input('meta_description', ''));
        return [
            'title' => trim($request->input('title')),
            'slug' => $slug,
            'html' => $html,
            'layout' => $layout,
            'meta_description' => $meta !== '' ? $meta : null,
            'status' => (int) $request->input('status'),
        ];
    }

    private function savedNote($page)
    {
        return (int) $page->status
            ? 'Saved. The page is live at ' . StaticPages::url($page->slug) . '.'
            : 'Saved as a draft. Only signed-in admins can open it.';
    }

    private function find($id)
    {
        abort_unless(StaticPages::ready(), 409);
        $page = DB::table('static_pages')->where('id', (int) $id)->first();
        abort_unless($page, 404);
        return $page;
    }

    private function notReady()
    {
        return response()->view('admin.denied', ['need' => null,
            'message' => 'Static pages need the latest database migration (2026_12_28_000001). Run php artisan migrate on the server, then reload.'], 409);
    }
}
