<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SubscriberController extends Controller
{

    public function index(Request $request)
    {
        $subscribers = $this->filtered($request)->orderBy('id', 'DESC')->paginate(25)->appends($request->only('q', 'status'));

        $stats = [
            'total'     => \App\Subscriber::count(),
            'active'    => \App\Subscriber::where('is_active', '!=', 0)->count(),
            'thisMonth' => \App\Subscriber::where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('admin.subscriber.index', compact('subscribers', 'stats'));
    }

    /** Download the (filtered) list as a CSV file that opens in Excel. */
    public function export(Request $request)
    {
        $rows = $this->filtered($request)->orderBy('id', 'DESC')->get(['email', 'phone', 'is_active', 'created_at']);
        $filename = 'subscribers-' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM so Excel shows Bangla text correctly
            fputcsv($out, ['Email', 'Phone', 'Status', 'Subscribed on']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->email, $r->phone, $r->is_active ? 'Active' : 'Inactive', (string) $r->created_at]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request)
    {
        $query = \App\Subscriber::query();
        if ($q = trim((string) $request->input('q'))) {
            $query->where(function ($w) use ($q) {
                $w->where('email', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
            });
        }
        if ($request->input('status') === 'active') {
            $query->where('is_active', '!=', 0);
        } elseif ($request->input('status') === 'inactive') {
            $query->where('is_active', 0);
        }
        return $query;
    }
    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'email' => 'nullable|string',
            'phone' => 'nullable|string',
        ]);
        if (!$request->email && !$request->phone) {
            session()->flash('error', 'Please provide at least an email or phone number to subscribe.');
            return redirect()->back();
        }
        
        \App\Subscriber::create([
            'email' => $request->email,
            'phone' => $request->phone,
            'is_active' => 1,
        ]);

        session()->flash('success', 'Thank you for subscribing!');

        return redirect()->back();
    }

    public function destroy(\App\Subscriber $subscriber)
    {
        $subscriber->delete();

        return redirect()->back()->with('success', 'Subscriber ' . ($subscriber->email ?: $subscriber->phone) . ' removed.');
    }
}