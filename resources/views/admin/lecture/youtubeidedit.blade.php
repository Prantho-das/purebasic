@extends('layouts.admin')
{{-- Lectures without a YouTube id. The app plays lectures by this id; the id is suggested from the stored website player when it has one. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Missing YouTube ids',
        'sub' => number_format($total_left) . ' current ' . str_plural('lecture', $total_left) . ' without one' . ($total_left > $taks->count() ? ' · showing the newest ' . $taks->count() : ''),
    ])
        <a href="{{ url('/admin/lecture-sheet') }}" class="btn btn-secondary btn-sm">Back to lectures</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        @if($taks->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-check-circle', 'title' => 'Every current lecture has a YouTube id'])
        @else
            <form method="post" action="{{ url('/admin/update/youtubevideoid') }}">
                @csrf
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead>
                        <tr>
                            <th>Lecture</th>
                            <th style="width: 34%">YouTube address or id</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($taks as $t)
                            <tr>
                                <td>
                                    <a class="ad-cell-main" href="{{ url('/admin/edit/lecture-sheet/' . $t->id) }}">{{ $t->title }}</a>
                                    <div class="ad-cell-sub">#{{ $t->id }} · {{ str_replace('_', ' ', $t->category) }}{{ $t->suggested ? ' · id read from the website player' : ' · no website player' }}</div>
                                </td>
                                <td>
                                    <label for="yt-{{ $t->id }}" class="sr-only">YouTube id for {{ $t->title }}</label>
                                    <input id="yt-{{ $t->id }}" type="text" name="youtube_video_id[{{ $t->id }}]" class="form-control form-control-sm" value="{{ $t->suggested }}" maxlength="200" placeholder="Leave blank to skip">
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="ad-card__body d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px">
                    <span class="ad-cell-sub">Filled boxes are saved; blank ones are skipped.</span>
                    <button type="submit" class="btn btn-primary">Save ids</button>
                </div>
            </form>
        @endif
    </div>
@endsection
