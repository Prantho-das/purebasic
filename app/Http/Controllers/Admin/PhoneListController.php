<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Services\Admin\EnrolmentFilters;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Phone lists (/admin/mobile_info): students' mobile and WhatsApp numbers, filtered by who they
 * are (enrolled, active, owing, never enrolled…), batch and join date, ready to copy or download
 * for SMS and WhatsApp tools. Read-only: nothing here changes a record. Downloads are logged.
 */
class PhoneListController extends Controller
{
    const WHO = [
        'all'      => 'All students',
        'enrolled' => 'Enrolled (approved)',
        'active'   => 'Subscription running',
        'expiring' => 'Ending in 7 days',
        'expired'  => 'Subscription ended',
        'pending'  => 'Enrolment pending',
        'due'      => 'Owes money',
        'never'    => 'Never enrolled',
    ];

    const NUMBERS = ['mobile' => 'Mobile', 'whatsapp' => 'WhatsApp', 'both' => 'Mobile + WhatsApp'];

    public function index(Request $request)
    {
        $f = $this->filters($request);
        $rows = $this->rows($f);

        $format = $request->query('format');
        if (in_array($format, ['csv', 'txt'], true)) {
            return $this->download($rows, $f, $format);
        }

        $numbers = $this->numbers($rows, $f);
        $perPage = 100;
        $page = max(1, (int) $request->query('page', 1));
        $items = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => url('/admin/mobile_info'), 'query' => array_filter($f, 'strlen')]);
        $this->attachBatches($items->getCollection());

        $stats = [
            'students' => $rows->count(),
            'numbers'  => count($numbers),
            'missing'  => $rows->filter(function ($r) use ($f) { return !$this->rowNumbers($r, $f); })->count(),
            'check'    => $rows->sum(function ($r) use ($f) {
                return count(array_filter($this->rowNumbers($r, $f, true), function ($n) { return !self::isBdMobile($n); }));
            }),
        ];
        $batches = DB::table('memberships')->orderBy('id', 'desc')->get(['id', 'plan']);
        $who = self::WHO;
        $numberTypes = self::NUMBERS;

        return view('admin.phone_lists.index', compact('items', 'f', 'stats', 'numbers', 'batches', 'who', 'numberTypes'));
    }

    /** Old WhatsApp list address: the same page showing WhatsApp numbers. */
    public function whatsapp()
    {
        return redirect('/admin/mobile_info?number=whatsapp');
    }

    // ------------------------------------------------------------------ filters and rows

    private function filters(Request $request)
    {
        $date = function ($v) {
            return is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        };
        $f = [
            'number' => (string) $request->query('number', 'mobile'),
            'who'    => (string) $request->query('who', 'all'),
            'batch'  => ctype_digit((string) $request->query('batch')) ? (string) (int) $request->query('batch') : '',
            'from'   => $date($request->query('from')),
            'to'     => $date($request->query('to')),
            'q'      => trim((string) $request->query('q', '')),
            'style'  => $request->query('style') === 'intl' ? 'intl' : 'local',
            'valid'  => $request->query('valid') ? '1' : '',
        ];
        if (!isset(self::NUMBERS[$f['number']])) {
            $f['number'] = 'mobile';
        }
        if (!isset(self::WHO[$f['who']])) {
            $f['who'] = 'all';
        }
        return $f;
    }

    /** Students matching the filters, oldest first (the order of the old list). */
    private function rows(array $f)
    {
        $q = DB::table('students')->select('students.id', 'students.student_id', 'students.name', 'students.email',
            'students.mobile', 'students.whatsapp_number', 'students.created_at');

        if ($f['who'] === 'never') {
            $q->whereNotIn('students.id', DB::table('batch_students')->select('student_id'));
        } elseif ($f['who'] !== 'all' || $f['batch'] !== '') {
            $enrol = DB::table('batch_students')->select('batch_students.student_id');
            if ($f['who'] === 'due') {
                $enrol->where('enroll_status', 1)->whereRaw('payable > paid');
            } elseif ($f['who'] !== 'all') {
                EnrolmentFilters::apply($enrol, ['status' => $f['who'] === 'enrolled' ? 'approved' : $f['who']]);
            }
            if ($f['batch'] !== '') {
                $enrol->where('batch_students.batch_id', (int) $f['batch']);
            }
            $q->whereIn('students.id', $enrol);
        }
        if ($f['from'] !== '') {
            $q->where('students.created_at', '>=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $q->where('students.created_at', '<=', $f['to'] . ' 23:59:59');
        }
        if ($f['q'] !== '') {
            $q->where(function ($w) use ($f) {
                EnrolmentFilters::studentSearch($w, $f['q']);
                $w->orWhere('students.student_id', 'like', '%' . addcslashes($f['q'], '%_\\') . '%');
            });
        }

        $rows = $q->orderBy('students.id')->get();
        if ($f['valid']) {
            $rows = $rows->filter(function ($r) use ($f) {
                return (bool) array_filter($this->rowNumbers($r, $f, true), [self::class, 'isBdMobile']);
            })->values();
        }
        return $rows;
    }

    /** The row's numbers for the chosen type, cleaned; with $raw the cleaned form before styling. */
    private function rowNumbers($r, array $f, $raw = false)
    {
        $list = [];
        if ($f['number'] !== 'whatsapp') {
            $list[] = $r->mobile;
        }
        if ($f['number'] !== 'mobile') {
            $list[] = $r->whatsapp_number;
        }
        $out = [];
        foreach ($list as $n) {
            $n = self::clean($n);
            if ($n !== '') {
                $out[] = $raw ? $n : self::styled($n, $f['style']);
            }
        }
        return array_values(array_unique($out));
    }

    /** Every number of the filtered students, once each (valid-only when asked), in list order. */
    private function numbers($rows, array $f)
    {
        $out = [];
        foreach ($rows as $r) {
            foreach ($this->rowNumbers($r, $f, true) as $n) {
                if (!$f['valid'] || self::isBdMobile($n)) {
                    $out[self::styled($n, $f['style'])] = true;
                }
            }
        }
        return array_map('strval', array_keys($out));   // keys like "109" come back as integers
    }

    /** Approved batches of the students on this page: id => "Batch A, Batch B". */
    private function attachBatches($rows)
    {
        $names = DB::table('batch_students as bs')->leftJoin('memberships as m', 'm.id', '=', 'bs.batch_id')
            ->whereIn('bs.student_id', $rows->pluck('id')->all())->where('bs.enroll_status', 1)
            ->orderBy('bs.id', 'desc')->get(['bs.student_id', 'm.plan', 'bs.batch_id'])
            ->groupBy('student_id');
        foreach ($rows as $r) {
            $r->batches = isset($names[$r->id])
                ? $names[$r->id]->map(function ($b) { return $b->plan ?: 'Batch #' . $b->batch_id; })->unique()->values()->all()
                : [];
        }
    }

    // ------------------------------------------------------------------ numbers

    /** Digits only, with a Bangladesh mobile written as 01XXXXXXXXX; '' for empty or "null". */
    public static function clean($n)
    {
        $n = trim((string) $n);
        if ($n === '' || strtolower($n) === 'null') {
            return '';
        }
        $plus = substr($n, 0, 1) === '+' || substr($n, 0, 2) === '00';
        $d = preg_replace('/\D+/', '', $n);
        if (preg_match('/^(?:00)?880?(1[3-9]\d{8})$/', $d, $m)) {
            return '0' . $m[1];
        }
        if (preg_match('/^(?:00)?0?(1[3-9]\d{8})$/', $d, $m)) {   // 1712…, 01712…, +01712…, 001712…
            return '0' . $m[1];
        }
        return $d === '' ? '' : ($plus ? '+' . ltrim($d, '0') : $d);
    }

    public static function isBdMobile($n)
    {
        return (bool) preg_match('/^01[3-9]\d{8}$/', $n);
    }

    /** local: 01712345678; intl: +8801712345678 (numbers that are not Bangladesh mobiles stay as they are). */
    public static function styled($n, $style)
    {
        return $style === 'intl' && self::isBdMobile($n) ? '+88' . $n : $n;
    }

    // ------------------------------------------------------------------ downloads

    private function download($rows, array $f, $format)
    {
        $numbers = $this->numbers($rows, $f);
        ActivityLog::record('phone_list.export', 'students', null, null,
            array_filter($f, 'strlen') + ['format' => $format, 'students' => $rows->count(), 'numbers' => count($numbers)]);

        $name = 'phone-list-' . $f['number'] . ($f['who'] !== 'all' ? '-' . $f['who'] : '') . ($f['batch'] !== '' ? '-batch' . $f['batch'] : '') . '-' . date('Y-m-d');

        if ($format === 'txt') {
            return response()->streamDownload(function () use ($numbers) {
                echo implode("\r\n", $numbers);
            }, $name . '.txt', ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $this->attachBatches($rows);
        $cell = function ($v) {   // a leading = + - @ would make Excel run the cell as a formula
            $v = (string) $v;
            return $v !== '' && strpos('=+-@', $v[0]) !== false ? "'" . $v : $v;
        };
        return response()->streamDownload(function () use ($rows, $f, $cell) {
            $out = fopen('php://output', 'w');
            fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM so Excel shows Bangla text correctly
            fputcsv($out, ['Name', 'Student ID', 'Mobile', 'WhatsApp', 'E-mail', 'Approved batches', 'Joined']);
            foreach ($rows as $r) {
                $mobile = self::clean($r->mobile);
                $wa = self::clean($r->whatsapp_number);
                fputcsv($out, [$cell($r->name), $r->student_id, self::styled($mobile, $f['style']), self::styled($wa, $f['style']),
                    $cell($r->email), implode(', ', $r->batches), $r->created_at ? substr($r->created_at, 0, 10) : '']);
            }
            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
