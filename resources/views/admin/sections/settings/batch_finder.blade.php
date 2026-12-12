<div class="cms-card">
    <div class="row">
        @include('admin.sections.settings._text', ['key' => 'eyebrow', 'label' => 'Small label above the heading', 'placeholder' => 'Ongoing batches'])
        <div class="col-md-6">@include('admin.sections.settings._title', ['label' => 'Heading'])</div>
        @include('admin.sections.settings._text', ['key' => 'button_text', 'label' => 'Card button text', 'placeholder' => 'Enroll', 'hint' => 'Opens the course’s details page.'])
        @include('admin.sections.settings._text', ['key' => 'empty_text', 'label' => 'Text when a track has no courses', 'rows' => 2, 'placeholder' => 'Message us on WhatsApp to hear first when enrolment opens.', 'max' => 400])
        @include('admin.sections.settings._text', ['key' => 'empty_button', 'label' => 'Button text when empty', 'placeholder' => 'Ask on WhatsApp'])
        @include('admin.sections.settings._text', ['key' => 'empty_link', 'label' => 'Button link when empty', 'placeholder' => 'https://wa.me/8801...', 'max' => 500])
    </div>
</div>
<div class="cms-help"><i class="fas fa-info-circle"></i> Cards are the courses shown on the website (Courses → Website). A track shows the courses of the categories ticked below; each category becomes a filter chip. With no tracks, all website courses are shown.</div>
