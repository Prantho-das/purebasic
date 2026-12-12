<section class="pbh-section pbh-band-white" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="pbh-wrap">
        @if ($section->setting('eyebrow'))<p class="pbh-eyebrow">{{ $section->setting('eyebrow') }}</p>@endif
        <h2 class="pbh-h2">{{ $section->title }}</h2>
        <ol class="pbh-steps">
            @foreach ($section->items as $i => $step)
                <li>
                    <span class="pbh-step-num" aria-hidden="true">{{ $i + 1 }}</span>
                    <div><h3>{{ $step['title'] }}</h3>@if (!empty($step['text']))<p>{{ $step['text'] }}</p>@endif</div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
