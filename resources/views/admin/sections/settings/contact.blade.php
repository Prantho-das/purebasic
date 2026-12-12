<div class="cms-card">
    <div class="row">
        @include('admin.sections.settings._text', ['key' => 'eyebrow', 'label' => 'Small label above the heading', 'placeholder' => 'Contact'])
        <div class="col-md-6">@include('admin.sections.settings._title', ['label' => 'Heading', 'hint' => 'This section can be linked to as #contact.'])</div>
        @include('admin.sections.settings._text', ['key' => 'map_link', 'label' => 'Google Maps link', 'placeholder' => 'https://www.google.com/maps?q=…', 'max' => 1000, 'col' => 'col-12', 'hint' => 'Leave empty to hide the map card.'])
        @include('admin.sections.settings._text', ['key' => 'map_title', 'label' => 'Map card text', 'placeholder' => 'Open in Google Maps'])
        @include('admin.sections.settings._text', ['key' => 'map_note', 'label' => 'Map card small text', 'placeholder' => 'Green Road, Dhaka'])
    </div>
</div>
