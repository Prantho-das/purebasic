@extends('layouts.admin')
{{-- One notice as students see it, with who it went to and how many read it. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => str_limit($data->name, 80),
        'sub' => 'Notice #' . $data->id . ' · sent ' . optional($data->created_at)->format('j M Y, g:i a'),
    ])
        <a href="{{ url('/admin/all/notice') }}" class="btn btn-secondary btn-sm">Back to notices</a>
        <a href="{{ url('/admin/edit/notice/' . $data->id) }}" class="btn btn-primary btn-sm">Edit</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-grid-main">
        <section class="ad-card" aria-label="Notice">
            <div class="ad-card__body">
                <h2 class="h5 mb-3">{{ $data->name }}</h2>
                <div class="ad-rich">{!! \App\Support\RichText::show($data->notice) !!}</div>
                @if($data->link)
                    <p class="mt-3 mb-0"><a href="{{ $data->link }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i>Open link</a>
                        <span class="ad-cell-sub ml-2">{{ str_limit($data->link, 60) }}</span></p>
                @endif
            </div>
        </section>
        <aside>
            <section class="ad-card">
                <div class="ad-card__body">
                    <p class="ad-cell-sub mb-1">Sent to</p>
                    <p class="mb-3">
                        @if($data->batch_id === 'public')
                            The website (everyone)
                        @else
                            <a href="{{ url('/admin/batch_student?status=active&batch=' . $data->batch_id) }}">{{ $data->batch->plan ?? $data->batch_name ?? 'Batch #' . $data->batch_id }}</a>
                        @endif
                    </p>
                    <p class="ad-cell-sub mb-1">Read by</p>
                    <p class="mb-3 tabular">{{ number_format($readCount) }} {{ str_plural('student', $readCount) }}</p>
                    <p class="ad-cell-sub mb-1">Last changed</p>
                    <p class="mb-0">{{ optional($data->updated_at ?: $data->created_at)->format('j M Y, g:i a') ?: '—' }}</p>
                </div>
            </section>
        </aside>
    </div>
@endsection
