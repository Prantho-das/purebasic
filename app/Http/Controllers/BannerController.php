<?php

namespace App\Http\Controllers;

use App\Services\Admin\ActivityLog;
use App\Support\SafeUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Batch banners (table banners: image, batch_id, status). The image file is
 * never deleted: replacing it keeps the old file on disk.
 */
class BannerController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $datas = DB::table('banners as b')->leftJoin('memberships as m', 'm.id', '=', 'b.batch_id')
            ->select('b.*', 'm.plan')->orderBy('b.id', 'desc')->get();
        return view('admin.banner.all', compact('datas'));
    }

    public function create(Request $request)
    {
        $banner = (object) ['id' => null, 'image' => null, 'batch_id' => $request->query('batch'), 'status' => 1];
        return $this->form($banner);
    }

    public function store(Request $request)
    {
        $data = $this->data($request, null);
        $data['updated_at'] = now();
        $id = DB::table('banners')->insertGetId($data);
        ActivityLog::record('banner.create', 'banners', $id, null, $data);
        return redirect('admin/banner/edit/' . $id)->with('success', 'Banner added.');
    }

    public function edit($id)
    {
        $banner = DB::table('banners')->where('id', $id)->first();
        abort_if(!$banner, 404);
        return $this->form($banner);
    }

    public function update(Request $request, $id)
    {
        $banner = DB::table('banners')->where('id', $id)->first();
        abort_if(!$banner, 404);

        $data = $this->data($request, $banner);
        $before = $after = [];
        foreach ($data as $k => $val) {
            if ((string) $banner->$k !== (string) $val || ($banner->$k === null) !== ($val === null)) {
                $before[$k] = $banner->$k;
                $after[$k] = $val;
            }
        }
        if (!$after) {
            return redirect('admin/banner/edit/' . $id)->with('success', 'Nothing changed.');
        }
        DB::table('banners')->where('id', $id)->update($after + ['updated_at' => now()]);
        ActivityLog::record('banner.update', 'banners', (int) $id, $before, $after);
        return redirect('admin/banner/edit/' . $id)->with('success', 'Saved.');
    }

    public function delete($id)
    {
        // Row logged; the image file is kept.
        $b = DB::table('banners')->where('id', $id)->first();
        abort_if(!$b, 404);
        DB::table('banners')->where('id', $id)->delete();
        ActivityLog::record('banner.delete', 'banners', (int) $id, (array) $b, null);
        return redirect('admin/banner')->with('success', 'Banner deleted. Its image file was kept.');
    }

    private function form($banner)
    {
        $batches = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();
        return view('admin.banner.form', compact('banner', 'batches'));
    }

    /** Validated columns. The image is required when there is none yet; a new one replaces it (old file kept). */
    private function data(Request $request, $banner)
    {
        $this->validate($request, [
            'image' => ($banner && $banner->image ? 'nullable' : 'required') . '|file|max:4096',
            'batch_id' => 'nullable|integer|exists:memberships,id',
        ], [
            'image.required' => 'Choose an image.',
            'image.max' => 'The image must be 4 MB or smaller.',
            'batch_id.exists' => 'Choose a batch from the list.',
        ]);

        $data = [
            'batch_id' => $request->filled('batch_id') ? (int) $request->input('batch_id') : null,
            'status' => $request->has('status') ? 1 : 0,
        ];
        if ($request->hasFile('image')) {
            $data['image'] = SafeUpload::image($request->file('image'), 'uploads/banner', 'banner-image', 'image');
        }
        return $data;
    }
}
