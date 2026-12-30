<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\PopupNotice;
use App\Support\RichText;
use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Admin → Website content → Popup notice: the notice that pops up on the homepage (App\Support\PopupNotice). */
class PopupNoticeController extends Controller
{
    public function index()
    {
        if (!Schema::hasTable('popup_notices')) {
            return response()->view('admin.denied', ['need' => null, 'message' => 'Popup notices need the latest database migration (2026_12_30_000001). Run php artisan migrate on the server, then reload.'], 409);
        }
        $popups = DB::table('popup_notices')->orderBy('updated_at', 'desc')->orderBy('id', 'desc')->get();
        $current = PopupNotice::current();
        return view('admin.popup_notices.index', compact('popups', 'current'));
    }

    public function create()
    {
        abort_unless(Schema::hasTable('popup_notices'), 409);
        $popup = (object) ['id' => null, 'title' => '', 'body' => '', 'image' => null, 'button_text' => '', 'button_link' => '',
            'times_per_day' => PopupNotice::DEFAULT_TIMES, 'audience' => 'all', 'starts_on' => now()->toDateString(), 'ends_on' => null, 'is_active' => 1];
        return view('admin.popup_notices.form', compact('popup'));
    }

    public function store(Request $request)
    {
        abort_unless(Schema::hasTable('popup_notices'), 409);
        $data = $this->validated($request, null);
        $id = DB::table('popup_notices')->insertGetId($data + ['created_by' => Auth::id(), 'updated_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
        ActivityLog::record('popup_notice.create', 'popup_notices', $id, null, array_diff_key($data, ['body' => 1]));
        return redirect()->route('admin.popup-notices.index')->with('success', 'Popup notice saved.' . ((int) $data['is_active'] ? ' It shows on the homepage from its start date.' : ' It is switched off.'));
    }

    public function edit($id)
    {
        $popup = $this->find($id);
        return view('admin.popup_notices.form', compact('popup'));
    }

    public function update(Request $request, $id)
    {
        $popup = $this->find($id);
        $data = $this->validated($request, $popup);
        DB::table('popup_notices')->where('id', $popup->id)->update($data + ['updated_by' => Auth::id(), 'updated_at' => now()]);
        if ($popup->image && array_key_exists('image', $data) && $data['image'] !== $popup->image) {
            @unlink(public_path('uploads/popup/' . $popup->image));
        }
        ActivityLog::record('popup_notice.update', 'popup_notices', $popup->id, null, array_diff_key($data, ['body' => 1]));
        return redirect()->route('admin.popup-notices.index')->with('success', 'Popup notice saved. Visitors see the new version again, up to ' . $data['times_per_day'] . ' ' . str_plural('time', $data['times_per_day']) . ' today.');
    }

    public function toggle($id)
    {
        $popup = $this->find($id);
        DB::table('popup_notices')->where('id', $popup->id)->update(['is_active' => (int) $popup->is_active ? 0 : 1, 'updated_by' => Auth::id(), 'updated_at' => now()]);
        ActivityLog::record('popup_notice.' . ((int) $popup->is_active ? 'off' : 'on'), 'popup_notices', $popup->id);
        return back()->with('success', '“' . $popup->title . '” is ' . ((int) $popup->is_active ? 'switched off.' : 'switched on.'));
    }

    public function destroy($id)
    {
        $popup = $this->find($id);
        DB::table('popup_notices')->where('id', $popup->id)->delete();
        if ($popup->image) {
            @unlink(public_path('uploads/popup/' . $popup->image));
        }
        ActivityLog::record('popup_notice.delete', 'popup_notices', $popup->id, (array) $popup);
        return redirect()->route('admin.popup-notices.index')->with('success', 'Deleted “' . $popup->title . '”.');
    }

    private function validated(Request $request, $popup)
    {
        $request->validate([
            'title' => 'required|string|max:150',
            'body' => 'nullable|string|max:20000',
            'image' => 'nullable|file|max:3072',
            'remove_image' => 'nullable|in:1',
            'button_text' => 'nullable|string|max:60',
            'button_link' => 'nullable|string|max:500|required_with:button_text',
            'times_per_day' => 'required|integer|min:1|max:' . PopupNotice::MAX_TIMES,
            'audience' => 'required|in:' . implode(',', array_keys(PopupNotice::AUDIENCES)),
            'starts_on' => 'nullable|date_format:Y-m-d',
            'ends_on' => 'nullable|date_format:Y-m-d|after_or_equal:starts_on',
            'is_active' => 'nullable|in:1',
        ], [
            'button_link.required_with' => 'Give the button a link, or leave its text empty.',
            'ends_on.after_or_equal' => 'The end date can’t be before the start date.',
            'image.max' => 'The picture can be at most 3 MB.',
        ]);
        $link = trim((string) $request->input('button_link'));
        if ($link !== '' && !preg_match('#^(https?://|/|\#)#i', $link)) {
            throw ValidationException::withMessages(['button_link' => 'The link must start with https://, / (a page on this site) or #.']);
        }
        $body = RichText::clean((string) $request->input('body', ''));
        $data = [
            'title' => trim($request->input('title')),
            'body' => RichText::plain($body) !== '' || strpos($body, '<img') !== false ? $body : null,
            'button_text' => trim((string) $request->input('button_text')) ?: null,
            'button_link' => $link ?: null,
            'times_per_day' => (int) $request->input('times_per_day'),
            'audience' => $request->input('audience'),
            'starts_on' => $request->input('starts_on') ?: null,
            'ends_on' => $request->input('ends_on') ?: null,
            'is_active' => $request->input('is_active') ? 1 : 0,
        ];
        if ($request->hasFile('image')) {
            $data['image'] = SafeUpload::image($request->file('image'), 'uploads/popup', 'popup_');
        } elseif ($request->input('remove_image')) {
            $data['image'] = null;
        }
        if (!$data['body'] && !($data['image'] ?? ($popup->image ?? null))) {
            throw ValidationException::withMessages(['body' => 'Add a message or a picture.']);
        }
        return $data;
    }

    private function find($id)
    {
        abort_unless(Schema::hasTable('popup_notices'), 409);
        $p = DB::table('popup_notices')->where('id', (int) $id)->first();
        abort_unless($p, 404);
        return $p;
    }
}
