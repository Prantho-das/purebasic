{{--
    The player markup of one lecture: its uploaded video, else YouTube, else the stored embed.
    @include('partials.lecture_player', ['sheet' => $sheet])          (element id "player")
    The page then makes it a Plyr player (new Plyr('#player', ...)) and includes partials.video_guard.
    Rules: App\Support\LectureVideo. Plyr plays both kinds with the same controls.
--}}
@php
    $lvId = $playerId ?? 'player';
    $lvKind = \App\Support\LectureVideo::kind($sheet);
@endphp
@if ($lvKind === 'file')
    <video id="{{ $lvId }}" class="lv-video" playsinline controls preload="metadata"
           controlsList="nodownload" disablePictureInPicture oncontextmenu="return false;" data-lv-file
           @if (\App\Support\LectureVideo::youtubeId($sheet)) data-poster="https://i.ytimg.com/vi/{{ \App\Support\LectureVideo::youtubeId($sheet) }}/hqdefault.jpg" @endif>
        <source src="{{ \App\Support\LectureVideo::streamUrl($sheet) }}" type="{{ \App\Support\LectureVideo::mime($sheet) }}">
        Your browser cannot play this video.
    </video>
@elseif ($lvKind === 'youtube')
    <div class="plyr__video-embed" id="{{ $lvId }}">
        <iframe src="https://www.youtube.com/embed/{{ \App\Support\LectureVideo::youtubeId($sheet) }}?origin={{ urlencode(url('/')) }}&amp;iv_load_policy=3&amp;modestbranding=1&amp;playsinline=1&amp;showinfo=0&amp;rel=0&amp;enablejsapi=1"
                title="{{ $sheet->title }}" allowfullscreen allowtransparency allow="autoplay; encrypted-media; picture-in-picture"></iframe>
    </div>
@elseif ($lvKind === 'embed')
    <div class="plyr__video-embed" id="{{ $lvId }}">{!! $sheet->video !!}</div>
@else
    <div id="{{ $lvId }}" class="lv-none">No video has been added to this lecture yet.</div>
@endif
<style>
    /* Uploaded videos fill their frame like YouTube does, letterboxed when the shape differs */
    .plyr--html5 .plyr__video-wrapper { height: 100%; background: #000; }
    .plyr--html5 video { width: 100%; height: 100%; object-fit: contain; }
    .lv-none { display: flex; align-items: center; justify-content: center; min-height: 200px; height: 100%; padding: 24px; text-align: center;
        color: #cbd5e1; background: #0e2a47; font: 500 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
</style>
