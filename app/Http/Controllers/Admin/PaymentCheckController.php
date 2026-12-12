<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\PaymentCheckService;
use Illuminate\Http\Request;

/** Admin → Payments → Payment checks: review duplicate and unlinked payments. */
class PaymentCheckController extends Controller
{
    public function index(Request $request, PaymentCheckService $checks)
    {
        $groups = $checks->groups();
        $kinds = PaymentCheckService::KINDS;
        $kind = isset($kinds[$request->query('kind')]) ? $request->query('kind') : 'twice';
        $view = in_array($request->query('show'), ['checked', 'fixed'], true) ? $request->query('show') : 'open';

        $counts = [];
        foreach ($kinds as $k => $label) {
            $counts[$k] = collect($groups[$k])->filter(function ($g) { return !$g->review; })->count();
        }
        $all = collect($groups[$kind]);
        $open = $all->filter(function ($g) { return !$g->review; })->values();
        $checked = $all->filter(function ($g) { return $g->review; })->values();
        $fixed = collect($checks->removedGroups());

        $list = $view === 'checked' ? $checked : ($view === 'fixed' ? $fixed : $open);
        $ready = PaymentCheckService::ready();

        return view('admin.payment_checks.index', compact('kinds', 'kind', 'view', 'counts', 'list', 'open', 'checked', 'fixed', 'ready'));
    }

    public function ok(Request $request, PaymentCheckService $checks)
    {
        $data = $request->validate(['kind' => 'required|string', 'ref' => 'required|string|max:120', 'note' => 'nullable|string|max:1000']);
        try {
            $checks->markOk($data['kind'], $data['ref'], $data['note'] ?? null);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Marked as checked. It is listed under "Checked" and can be undone.');
    }

    public function removeCopy(Request $request, $id, PaymentCheckService $checks)
    {
        $data = $request->validate(['lower_paid' => 'nullable|boolean', 'note' => 'nullable|string|max:1000']);
        try {
            $adjust = $checks->removeCopy((int) $id, !empty($data['lower_paid']), $data['note'] ?? null);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Payment #' . (int) $id . ' removed as a duplicate'
            . ($adjust ? ' and ৳' . number_format($adjust) . ' taken off the enrolment\'s paid amount' : '') . '. Undo it under "Fixed".');
    }

    public function undo($id, PaymentCheckService $checks)
    {
        try {
            $r = $checks->undo((int) $id);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', $r->action === 'removed' ? 'Undone: the payment is back and the paid amount restored.' : 'Undone: the item is back in the list to check.');
    }
}
