<div class="cms-card">
    <div class="row">
        @include('admin.sections.settings._text', ['key' => 'eyebrow', 'label' => 'Small label above the heading', 'placeholder' => 'Contact'])
        <div class="col-md-6">@include('admin.sections.settings._title', ['label' => 'Heading', 'hint' => 'This section can be linked to as #contact.'])</div>
        @include('admin.sections.settings._text', ['key' => 'map_link', 'label' => 'Google Maps link', 'placeholder' => 'https://www.google.com/maps?q=…', 'max' => 1000, 'col' => 'col-12', 'hint' => 'Opens Google Maps in a new tab. With no embedded map below, leave both empty to hide the map card.'])
        @include('admin.sections.settings._text', ['key' => 'map_title', 'label' => 'Map button text', 'placeholder' => 'Open in Google Maps'])
        @include('admin.sections.settings._text', ['key' => 'map_note', 'label' => 'Map card small text', 'placeholder' => 'Green Road, Dhaka'])
    </div>
</div>

@php $embedNow = \App\HomeSection::mapEmbedUrl(old('s.map_embed', $settings['map_embed'] ?? '')); @endphp
<div class="cms-card">
    <div class="row">
        <div class="col-lg-6 cms-field">
            <label class="cms-label" for="s-map_embed">Embedded map</label>
            <textarea id="s-map_embed" name="s[map_embed]" class="form-control" rows="5" maxlength="4000"
                      placeholder='<iframe src="https://www.google.com/maps/embed?pb=…"></iframe>'>{{ old('s.map_embed', $settings['map_embed'] ?? '') }}</textarea>
            <div class="cms-hint">
                In Google Maps open the place, choose <strong>Share → Embed a map → Copy HTML</strong> and paste it here.
                Leave empty for the plain "Open in Google Maps" card.
            </div>
            <div class="mt-2 d-flex flex-wrap" style="gap:8px">
                <button type="button" class="btn btn-secondary btn-sm" id="map-from-link">Use the location of the Maps link</button>
                <button type="button" class="btn btn-secondary btn-sm" id="map-clear">Remove map</button>
            </div>
            <div class="cms-hint" id="map-msg" role="status"></div>
        </div>
        <div class="col-lg-6 cms-field">
            <span class="cms-label">Preview</span>
            <div id="map-preview" style="position:relative;height:260px;border-radius:12px;overflow:hidden;background:#EEF6F5;border:1px solid #DDE7E6">
                <iframe id="map-frame" title="Map preview" referrerpolicy="no-referrer-when-downgrade"
                        style="border:0;width:100%;height:100%;{{ $embedNow ? '' : 'display:none' }}" @if ($embedNow) src="{{ $embedNow }}" @endif></iframe>
                <p id="map-empty" style="position:absolute;inset:0;margin:0;display:{{ $embedNow ? 'none' : 'flex' }};align-items:center;justify-content:center;color:#64748B;font-size:14px;text-align:center;padding:16px">No embedded map: the website shows the "Open in Google Maps" card.</p>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var box = document.getElementById('s-map_embed'), link = document.getElementById('s-map_link');
    var frame = document.getElementById('map-frame'), empty = document.getElementById('map-empty'), msg = document.getElementById('map-msg');
    if (!box) return;

    // Same rules as App\HomeSection::mapEmbedUrl (the server checks again on save).
    function embedUrl(v) {
        v = (v || '').trim();
        if (!v) return '';
        if (/<iframe/i.test(v)) { var m = v.match(/\ssrc\s*=\s*["']([^"']+)["']/i); if (!m) return null; v = m[1]; }
        var t = document.createElement('textarea'); t.innerHTML = v; v = t.value;
        var u; try { u = new URL(v); } catch (e) { return null; }
        if (u.protocol !== 'https:' || ['www.google.com', 'google.com', 'maps.google.com'].indexOf(u.hostname) < 0) return null;
        if (u.pathname.indexOf('/maps/embed') === 0) return v;
        if (u.pathname === '/maps' || u.pathname === '/maps/') {
            if (u.searchParams.get('output') === 'embed') return v;
            var q = u.searchParams.get('q');
            if (q) return 'https://maps.google.com/maps?q=' + encodeURIComponent(q) + '&z=16&output=embed';
        }
        return null;
    }
    function show() {
        var url = embedUrl(box.value);
        msg.textContent = url === null ? 'This is not a Google Maps embed. Use Share → Embed a map → Copy HTML.' : '';
        msg.style.color = url === null ? '#B45309' : '';
        if (url) { if (frame.getAttribute('src') !== url) frame.src = url; frame.style.display = ''; empty.style.display = 'none'; }
        else { frame.removeAttribute('src'); frame.style.display = 'none'; empty.style.display = 'flex'; }
    }
    var timer;
    box.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(show, 400); });
    document.getElementById('map-from-link').addEventListener('click', function () {
        var url = link ? embedUrl(link.value) : null;
        if (!url) { msg.textContent = 'The Maps link has no place in it (it needs ?q=…). Paste the embed code instead.'; msg.style.color = '#B45309'; return; }
        box.value = url; show();
    });
    document.getElementById('map-clear').addEventListener('click', function () { box.value = ''; show(); });
})();
</script>
