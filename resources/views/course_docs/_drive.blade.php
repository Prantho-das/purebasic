{{-- A Google Drive file/folder (or any link) for the whole document: embedded when Drive allows it. --}}
@php
    $Docs = \App\Services\Admin\CourseDocuments::class;
    $embed = $Docs::driveEmbed($url);
    $type = $Docs::driveType($url);
@endphp
<section class="drive" aria-label="{{ $title }}">
    <div class="drive__head">
        <strong>{{ $title }}</strong>
        <a class="btn btn--ghost no-print" href="{{ $url }}" target="_blank" rel="noopener noreferrer">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
            {{ $type === 'folder' ? 'Open folder' : ($type ? 'Open in Google Drive' : 'Open') }}
        </a>
    </div>
    @if($embed)
        <iframe src="{{ $embed }}" title="{{ $title }}" loading="lazy" allow="autoplay"></iframe>
    @endif
</section>
