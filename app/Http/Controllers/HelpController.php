<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class HelpController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $allHelp = DB::table('help')
            ->leftJoin('memberships as m', function ($joinOne) {
                $joinOne->on('help.batch_id', '=', 'm.id');
            })
            ->select('m.plan', 'help.serial', 'help.title', 'help.details', 'help.id', 'help.is_tutorial')
            ->get();
        return view('admin.batch.helpshow', compact('allHelp'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //$batch_list = DB::table('memberships')->select('id', 'plan')->get();
        //return view('admin.batch.helpadd', compact('batch_list'));
        return view('admin.batch.helpadd');

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::table('help')->insert($data);
        return redirect(url('/admin/help'))->with('success', 'Help item added.');
    }

    /**
     * Validate the help form. A tutorial stores its video link; an answer stores rich text cleaned by
     * App\Support\RichText (it is shown unescaped on the Help page and the course pages).
     */
    private function validated(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'serial' => 'nullable|integer|min:0|max:100000',
            'is_tutorial' => 'required|in:0,1',
            'video_url' => 'required_if:is_tutorial,1|nullable|url|max:500',
            'answer' => 'nullable|string|max:60000',
        ], [
            'video_url.required_if' => 'Enter the video link.',
            'video_url.url' => 'Enter a full link starting with https://',
        ]);

        $tutorial = (int) $request->input('is_tutorial') === 1;
        $details = $tutorial ? trim((string) $request->input('video_url')) : (string) \App\Support\RichText::clean($request->input('answer'));
        if (!$tutorial && $details === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['answer' => 'Write the answer.']);
        }

        return [
            'serial' => $request->input('serial'),
            'title' => trim((string) $request->input('title')),
            'details' => $details,
            'is_tutorial' => $tutorial ? 1 : 0,
        ];
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $editData = DB::table('help')
            ->leftJoin('memberships as m',function ($joinOne){
                $joinOne->on('help.batch_id', '=', 'm.id');
            })
            ->select('help.id', 'm.plan', 'help.serial', 'help.title', 'help.details', 'help.is_tutorial')
            ->where('help.id', '=', $id)
            ->get();
        return view('admin.batch.helpedit', compact('editData'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {

    }

    public function updateHelp(Request $request)
    {
        $id = (int) $request->input('helpid');
        abort_unless(DB::table('help')->where('id', $id)->exists(), 404);
        DB::table('help')->where('id', $id)->update($this->validated($request));
        return redirect(url('/admin/help'))->with('success', 'Help item saved.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
