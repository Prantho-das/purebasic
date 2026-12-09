<?php

namespace App\Http\Controllers\Admin;

use App\Contactus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Admin → CMS → Messages: what visitors sent with the website's contact form. */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $query = Contactus::query();

        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                foreach (['name', 'email', 'phone', 'subject', 'message'] as $col) {
                    $w->orWhere($col, 'like', '%' . $q . '%');
                }
            });
        }
        if ($request->input('status') === 'new') {
            $query->where('status', Contactus::STATUS_NEW);
        } elseif ($request->input('status') === 'read') {
            $query->where('status', '!=', Contactus::STATUS_NEW);
        }

        $messages = $query->orderBy('id', 'desc')->paginate(25)->appends($request->only('q', 'status'));

        $stats = [
            'total'     => Contactus::count(),
            'new'       => Contactus::where('status', Contactus::STATUS_NEW)->count(),
            'thisMonth' => Contactus::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('admin.messages.index', compact('messages', 'stats'));
    }

    // Opening a message marks it as read.
    public function show(Contactus $message)
    {
        if ($message->isNew()) {
            $message->status = Contactus::STATUS_READ;
            $message->save();
        }

        return view('admin.messages.show', compact('message'));
    }

    public function markUnread(Contactus $message)
    {
        $message->status = Contactus::STATUS_NEW;
        $message->save();

        return redirect()->route('admin.messages.index')->with('success', 'Message from ' . $message->name . ' marked as unread.');
    }

    public function destroy(Contactus $message)
    {
        $name = $message->name;
        $message->delete();

        return redirect()->route('admin.messages.index')->with('success', 'Message from ' . $name . ' deleted.');
    }
}
