<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Read-only list of the website's admission form (table `admission`). The form's BMDC no., session,
 * college, address, payment method and transaction ID are stored only there, so this is the one
 * place an admin can see them. Nothing here writes to the database.
 */
class AdmissionFormController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $batch = ctype_digit((string) $request->query('batch')) ? (int) $request->query('batch') : null;

        $forms = DB::table('admission as a')
            ->leftJoin('students as s', 's.id', '=', 'a.pb_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'a.batch_id')
            ->when($q !== '', function ($w) use ($q) {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
                $w->where(function ($o) use ($like, $q) {
                    foreach (['a.name', 'a.phone_number', 'a.email', 'a.bmdc', 'a.transaction_id', 'a.college', 's.student_id'] as $col) {
                        $o->orWhere($col, 'like', $like);
                    }
                    if (ctype_digit($q)) {
                        $o->orWhere('a.pb_id', (int) $q);
                    }
                });
            })
            ->when($batch, function ($w) use ($batch) {
                $w->where('a.batch_id', $batch);
            })
            ->select('a.*', 's.name as student_name', 's.student_id as student_code', 'm.plan')
            ->orderBy('a.id', 'desc')
            ->paginate(50);
        $forms->appends(array_filter(['q' => $q, 'batch' => $batch]));

        $batches = DB::table('admission as a')->join('memberships as m', 'm.id', '=', 'a.batch_id')
            ->distinct()->orderBy('m.id', 'desc')->get(['m.id', 'm.plan']);
        $total = DB::table('admission')->count();

        return view('admin.admission_forms.index', compact('forms', 'q', 'batch', 'batches', 'total'));
    }
}
