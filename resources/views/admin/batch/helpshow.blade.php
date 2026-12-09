@extends('layouts.admin')
{{-- Help items shown to students: tutorials (video links) and answers. --}}
@section('content')
    @component('admin.components.page-header', ['title' => 'Help videos', 'sub' => number_format($allHelp->count()) . ' ' . str_plural('item', $allHelp->count())])
        <a href="{{ url('/admin/help/add') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add help item</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        @if($allHelp->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-question-circle', 'title' => 'No help items yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th class="num" style="width:1%">Order</th><th>Title</th><th>Type</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($allHelp->sortBy('serial') as $h)
                        @php($isUrl = (bool) preg_match('#^https?://#i', trim((string) $h->details)))
                        <tr>
                            <td class="num tabular">{{ $h->serial }}</td>
                            <td style="max-width: 620px">
                                <span class="ad-cell-main">{{ $h->title }}</span>
                                <div class="ad-cell-sub">
                                    @if($isUrl)<a href="{{ trim($h->details) }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit(trim($h->details), 70) }}</a>
                                    @else{{ \Illuminate\Support\Str::limit($h->details, 140) }}@endif
                                </div>
                            </td>
                            <td>@include('admin.components.chip', $h->is_tutorial ? ['tone' => 'info', 'label' => 'Tutorial video'] : ['tone' => 'neutral', 'label' => 'Answer'])</td>
                            <td class="ad-col-actions"><a href="{{ url('/admin/help/update/' . $h->id) }}" class="btn btn-secondary btn-sm">Edit</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
