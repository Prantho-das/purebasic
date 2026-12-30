<div class="cms-card">
    <h3 class="cms-card-title">Banner text</h3>
    <div class="row">
        @include('admin.sections.settings._text', ['key' => 'badge', 'label' => 'Small badge above the headline', 'placeholder' => 'e.g. Teaching doctors since 2016', 'col' => 'col-12'])
        <div class="col-md-6">@include('admin.sections.settings._title', ['label' => 'Headline, first line (white)'])</div>
        @include('admin.sections.settings._text', ['key' => 'title_accent', 'label' => 'Headline, second line (coloured)', 'placeholder' => 'e.g. Confident doctors.'])
        @include('admin.sections.settings._text', ['key' => 'text', 'label' => 'Text under the headline', 'rows' => 3, 'col' => 'col-12'])
        @include('admin.sections.settings._text', ['key' => 'btn1_text', 'label' => 'Main button text', 'placeholder' => 'e.g. See ongoing batches'])
        @include('admin.sections.settings._text', ['key' => 'btn1_link', 'label' => 'Main button link', 'placeholder' => '#batches', 'max' => 500, 'hint' => '#batches jumps to the Batch finder on this page.'])
        @include('admin.sections.settings._text', ['key' => 'btn2_text', 'label' => 'Second button text', 'placeholder' => 'e.g. Try a free lecture'])
        @include('admin.sections.settings._text', ['key' => 'btn2_link', 'label' => 'Second button link', 'placeholder' => '#free', 'max' => 500])
        @include('admin.sections.settings._text', ['key' => 'courses_btn_text', 'label' => 'My Courses button text (only logged-in students see it)', 'placeholder' => 'Go To My Courses',
            'hint' => 'Shown next to the main button. It opens the student’s My Courses tab. Left empty, it reads “Go To My Courses”.', 'col' => 'col-12'])
    </div>
    <h3 class="cms-card-title mt-2">Track card (right side)</h3>
    <div class="row">
        @include('admin.sections.settings._text', ['key' => 'picker_title', 'label' => 'Card heading', 'placeholder' => 'What are you preparing for?'])
        @include('admin.sections.settings._text', ['key' => 'picker_text', 'label' => 'Card text', 'placeholder' => 'Pick your track to see the right batches.'])
    </div>
    <div class="cms-hint">The card lists the tracks set in the <strong>Batch finder</strong> section; it is hidden when there is no Batch finder.</div>
</div>
<h3 class="cms-card-title mt-4 mb-2">Numbers under the buttons <span class="cms-hint d-inline">(up to 3 are shown)</span></h3>
