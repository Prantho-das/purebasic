<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Services\Admin\CourseDocuments as Docs;
use App\Support\RichText;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Courses → Class schedules / Course content. One controller for both kinds; the route
 * passes {kind} as a default ('schedule' or 'content'). Laravel hands route values over by
 * position and defaults come after the URL's own parameters, so {id} comes before $kind.
 *
 * A document is built from weeks or sections (rich-text notes, optional Google Drive links) or is
 * simply a Google Drive file/folder, and is published at /class-schedule/{slug} or
 * /course-content/{slug}. "Use on course cards" writes that address into the cards' existing
 * schedule link (fild_5) or content link (fild_4); the old value is kept in the activity log.
 */
class CourseDocumentController extends Controller
{
    public function index(Request $request, $kind)
    {
        $k = Docs::kind($kind);
        if (!$this->ready()) {
            return response()->view('admin.denied', ['need' => null, 'message' => $k['plural'] . ' need the latest database migration (2026_12_13_000001). Run it on the server, then reload.'], 409);
        }
        $q = trim((string) $request->query('q', ''));
        $docs = DB::table('course_documents as d')
            ->leftJoin('users as u', 'u.id', '=', 'd.updated_by')
            ->where('d.kind', $kind)
            ->when($q !== '', function ($w) use ($q) {
                $w->where('d.title', 'like', '%' . addcslashes($q, '%_\\') . '%');
            })
            ->select('d.*', 'u.name as updated_by_name',
                DB::raw('(SELECT COUNT(*) FROM course_document_items i WHERE i.document_id = d.id) AS item_count'),
                DB::raw('(SELECT MIN(starts_on) FROM course_document_items i WHERE i.document_id = d.id) AS first_day'),
                DB::raw('(SELECT MAX(COALESCE(ends_on, exam_on, starts_on)) FROM course_document_items i WHERE i.document_id = d.id) AS last_day'))
            ->orderBy('d.updated_at', 'desc')
            ->get();
        foreach ($docs as $d) {
            $d->cards = Docs::cardsUsing($d);
        }
        return view('admin.course_docs.index', compact('k', 'docs', 'q'));
    }

    public function create(Request $request, $kind)
    {
        $k = Docs::kind($kind);
        abort_unless($this->ready(), 409);
        $others = DB::table('course_documents')->where('kind', $kind)->orderBy('updated_at', 'desc')->get(['id', 'title']);
        $doc = (object) ['id' => null, 'kind' => $kind, 'title' => '', 'slug' => '', 'heading' => $kind === 'schedule' ? 'PURE BASIC Post Graduation Batch Schedule' : '',
            'intro' => null, 'drive_url' => null, 'status' => 0];
        return view('admin.course_docs.create', compact('k', 'doc', 'others'));
    }

    public function store(Request $request, $kind)
    {
        $k = Docs::kind($kind);
        abort_unless($this->ready(), 409);
        $source = $request->input('source', 'blank');

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'source' => 'in:blank,copy,import',
            'copy_from' => 'required_if:source,copy|nullable|integer',
            'copy_start' => 'nullable|date_format:Y-m-d',
            'import_html' => 'required_if:source,import|nullable|string|max:500000',
            'import_year' => 'required_if:source,import|nullable|integer|min:2015|max:2100',
        ], [
            'copy_from.required_if' => 'Choose which ' . strtolower($k['label']) . ' to copy.',
            'import_html.required_if' => 'Paste the page’s HTML to import.',
            'import_year.required_if' => 'Give the year of the first week.',
        ]);

        $heading = $kind === 'schedule' ? 'PURE BASIC Post Graduation Batch Schedule' : null;
        $intro = null;
        $drive = null;
        $rows = [];
        if ($source === 'copy') {
            $from = DB::table('course_documents')->where('kind', $kind)->where('id', $data['copy_from'])->first();
            abort_unless($from, 404);
            $heading = $from->heading;
            $intro = $from->intro;
            $drive = $from->drive_url;
            foreach (Docs::items($from->id) as $it) {
                $rows[] = array_intersect_key((array) $it, array_flip(['title', 'starts_on', 'ends_on', 'live_on', 'exam_on', 'topics', 'videos', 'minutes', 'body', 'link_url', 'link_label']));
            }
            if ($kind === 'schedule' && !empty($data['copy_start']) && $rows && $rows[0]['starts_on']) {
                $rows = Docs::shiftRows($rows, Carbon::parse($rows[0]['starts_on'])->diffInDays(Carbon::parse($data['copy_start']), false));
            }
        } elseif ($source === 'import') {
            list($importedHeading, $rows) = Docs::importScheduleHtml($data['import_html'], $data['import_year']);
            if (!$rows) {
                return back()->withInput()->withErrors(['import_html' => 'No weeks found. The page needs “week-card” blocks like the current schedule pages.']);
            }
            $heading = $importedHeading ?: $heading;
        }

        $id = DB::transaction(function () use ($kind, $data, $heading, $intro, $drive, $rows) {
            $now = now();
            $id = DB::table('course_documents')->insertGetId([
                'kind' => $kind, 'title' => $data['title'], 'slug' => Docs::uniqueSlug($data['title']),
                'heading' => $heading, 'intro' => $intro, 'drive_url' => $drive, 'status' => 0,
                'created_by' => Auth::id(), 'updated_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
            ]);
            Docs::saveItems($id, $rows);
            return $id;
        });

        $doc = DB::table('course_documents')->find($id);
        ActivityLog::record($kind . '.create', 'course_documents', $id, null, Docs::snapshot($doc, $rows) + ['source' => $source]);
        $msg = 'Created as a draft' . ($rows ? ' with ' . count($rows) . ' ' . strtolower(count($rows) === 1 ? $k['item'] : $k['items']) : '') . '. Check it, then publish.';
        return redirect(Docs::adminUrl($kind, $id . '/edit'))->with('success', $msg);
    }

    public function edit($id, $kind)
    {
        $k = Docs::kind($kind);
        $doc = $this->find($kind, $id);
        $items = Docs::items($doc->id);
        $cards = Docs::cardsUsing($doc);
        $allCards = DB::table('batchpackages')->where('status', 1)->orderBy('id', 'desc')
            ->get(['id', 'batch_id', 'title', $k['card_field'] . ' as link']);
        return view('admin.course_docs.edit', compact('k', 'doc', 'items', 'cards', 'allCards'));
    }

    public function update(Request $request, $id, $kind)
    {
        $k = Docs::kind($kind);
        $doc = $this->find($kind, $id);
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'heading' => 'nullable|string|max:200',
            'intro' => 'nullable|string|max:200000',
            'drive_url' => ['nullable', 'string', 'max:500', 'regex:#^https?://#i', 'url'],
            'status' => 'required|in:0,1',
            'items' => 'nullable|array',
        ], [
            'drive_url.regex' => 'The Google Drive link must be a full web address (https://…).',
            'drive_url.url' => 'The Google Drive link must be a full web address (https://…).',
        ]);
        list($rows, $itemErrors) = Docs::itemsFromInput($kind, $request->input('items', []));
        if ($itemErrors) {
            return back()->withInput()->withErrors($itemErrors);
        }
        if ((int) $data['status'] === 1 && !$rows && empty($data['drive_url'])) {
            return back()->withInput()->withErrors(['status' => 'Add at least one ' . strtolower($k['item']) . ' or a Google Drive link before publishing.']);
        }

        $beforeItems = Docs::items($doc->id);
        $before = Docs::snapshot($doc, $beforeItems);

        DB::transaction(function () use ($doc, $data, $rows) {
            DB::table('course_documents')->where('id', $doc->id)->update([
                'title' => $data['title'],
                'heading' => isset($data['heading']) ? trim($data['heading']) ?: null : null,
                'intro' => RichText::clean($data['intro'] ?? ''),
                'drive_url' => isset($data['drive_url']) ? trim($data['drive_url']) ?: null : null,
                'status' => (int) $data['status'],
                'updated_by' => Auth::id(), 'updated_at' => now(),
            ]);
            Docs::saveItems($doc->id, $rows);
        });

        $fresh = DB::table('course_documents')->find($doc->id);
        $after = Docs::snapshot($fresh, $rows);
        $changedBefore = [];
        $changedAfter = [];
        foreach ($after as $key => $v) {
            if ($before[$key] !== $v) {
                $changedBefore[$key] = $before[$key];
                $changedAfter[$key] = $v;
            }
        }
        if ($changedAfter) {
            ActivityLog::record($kind . '.update', 'course_documents', $doc->id, $changedBefore, $changedAfter);
        }
        $note = (int) $fresh->status === 1 ? 'Saved. The page is live.' : 'Saved as a draft. Only signed-in admins can open the page.';
        return redirect(Docs::adminUrl($kind, $doc->id . '/edit'))->with('success', $changedAfter ? $note : 'Nothing changed.');
    }

    /** Point the chosen course cards' schedule/content link at this document's page. */
    public function attach(Request $request, $id, $kind)
    {
        $k = Docs::kind($kind);
        $doc = $this->find($kind, $id);
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('cards', []))));
        if (!$ids) {
            return back()->with('error', 'Tick at least one course card.');
        }
        if (!(int) $doc->status) {
            return back()->with('error', 'Publish it first: students can’t open a draft.');
        }
        $url = Docs::publicUrl($doc);
        $field = $k['card_field'];
        $cards = DB::table('batchpackages')->whereIn('id', $ids)->get(['id', 'title', $field]);
        $changed = 0;
        foreach ($cards as $c) {
            if ($c->$field === $url) {
                continue;
            }
            DB::table('batchpackages')->where('id', $c->id)->update([$field => $url]);
            ActivityLog::record('course_card.' . $k['public'] . '_link', 'batchpackages', $c->id, [$field => $c->$field], [$field => $url, 'document' => $doc->title]);
            $changed++;
        }
        return back()->with('success', $changed
            ? 'Linked ' . $changed . ' course ' . str_plural('card', $changed) . ' to this ' . strtolower($k['label']) . '. Their old links are kept in the activity log.'
            : 'Those cards already link here.');
    }

    public function destroy($id, $kind)
    {
        $k = Docs::kind($kind);
        $doc = $this->find($kind, $id);
        $cards = Docs::cardsUsing($doc);
        if ($cards->count()) {
            return back()->with('error', 'Used by ' . $cards->count() . ' course ' . str_plural('card', $cards->count()) . ' (' . $cards->pluck('title')->implode(', ') . '). Give them another ' . $k['card_label'] . ' first.');
        }
        $items = Docs::items($doc->id);
        $snapshot = Docs::snapshot($doc, $items);
        $full = json_encode(['document' => $doc, 'items' => $items]);
        DB::transaction(function () use ($doc) {
            DB::table('course_document_items')->where('document_id', $doc->id)->delete();
            DB::table('course_documents')->where('id', $doc->id)->delete();
        });
        // keep everything that fits; the log column is TEXT (64 KB)
        ActivityLog::record($kind . '.delete', 'course_documents', $doc->id, strlen($full) < 60000 ? json_decode($full, true) : $snapshot);
        return redirect(Docs::adminUrl($kind))->with('success', 'Deleted “' . $doc->title . '”. Its content is kept in the activity log.');
    }

    private function find($kind, $id)
    {
        abort_unless($this->ready(), 409);
        $doc = DB::table('course_documents')->where('kind', $kind)->where('id', $id)->first();
        abort_unless($doc, 404);
        return $doc;
    }

    private function ready()
    {
        return Schema::hasTable('course_documents');
    }
}
