{{-- One option's text, as on the exam page: a typed \n splits lines, "src:path" is a picture. --}}
@foreach (explode('\n', (string) $text) as $seg)
    @if (\Illuminate\Support\Str::startsWith($seg, 'src:'))
        <img src="/{{ ltrim(str_replace('src:', '', $seg), '/') }}" alt="" style="max-width:100%;border-radius:6px">
    @else
        {!! \App\Support\RichText::option($seg) !!}
    @endif
@endforeach
