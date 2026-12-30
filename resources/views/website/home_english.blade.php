@extends('layouts.home')

{{--
    Homepage. Every block is a "Homepage section" from Admin → Website → Homepage sections, in its order.
    New-design types have a partial in website/home/sections; older types are drawn by website/home/legacy.
--}}

@section('content')
    @php
        $sections = \App\HomeSection::where('is_active', 1)->orderBy('order_num')->orderBy('id')->get();

        // The first Batch finder is the one the hero's track card and the header's "Enroll now" point to.
        $finder = $sections->firstWhere('section_type', 'batch_finder');
        $finderData = $finder ? \App\Support\HomeBatchFinder::build($finder) : null;
        $defaultTrack = null;
        if ($finderData) {
            // Open on the track with the most courses.
            $most = 0;
            foreach ($finderData['tracks'] as $t) {
                if ($t['count'] > $most) { $most = $t['count']; $defaultTrack = $t['key']; }
            }
            $defaultTrack = $defaultTrack ?: ($finderData['tracks'][0]['key'] ?? null);
        }

        // In-page anchors (#batches, #free...) go to the first section of each type.
        $anchorNames = ['hero_intro' => 'top', 'batch_finder' => 'batches', 'features' => 'features', 'cta_band' => 'free',
                        'mentor' => 'mentors', 'steps' => 'join', 'contact' => 'contact'];
        $usedAnchors = [];

        // Used by the older section types.
        $activeSections = $sections->values();
        $activeIndex = $activeSections->pluck('id')->flip();
        $firstCategory = null;
        $categorySection = $sections->firstWhere('section_type', 'batch_category');
        if ($categorySection && count($categorySection->items)) {
            $firstItem = (array) $categorySection->items[0];
            $firstCategory = isset($firstItem['batch_category_data']) ? (object) $firstItem['batch_category_data'] : null;
        }
        $prevType = null;
    @endphp

    @foreach ($sections as $section)
        @php
            $type = $section->section_type;
            $anchor = null;
            if (isset($anchorNames[$type]) && !isset($usedAnchors[$type])) {
                $anchor = $anchorNames[$type];
                $usedAnchors[$type] = true;
            }
            $afterBand = $prevType === 'cta_band';
            $prevType = $type;
        @endphp
        @if (view()->exists('website.home.sections.' . $type))
            @include('website.home.sections.' . $type)
        @else
            @include('website.home.legacy')
        @endif
    @endforeach
    @include('website.home.popup')
@endsection

@section('js')
    <script>
        // code fwhere a seconde word of a linek get a extra color active color
        document.addEventListener('DOMContentLoaded', function() {
            const element = document.querySelector('#heroTitle');
            if (!element) return;

            const words = element.textContent.trim().split(' ');

            if (words.length > 1) {
                const secondWord = words[1];
                const restOfText = words.slice(2).join(' ');

                element.innerHTML = `${words[0]} <span class="active-color">${secondWord}</span> ${restOfText}`;
            }



        });

        function fetchCategoryCourse(batch_category) {
            // Get CSRF token from meta tag (standard Laravel setup)
            const csrfToken = $('meta[name="csrf-token"]').attr('content');

            // AJAX GET request with CSRF header
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                }
            });

            $.get("{{ route('web.search') }}", {
                    batch_category: batch_category
                })
                .done(function(data) {
                    // Assuming data is HTML or structured content for the swiper
                    // Update the swiper wrapper with the fetched content
                    $('#swiper-category-wrapper').html(data);

                    $('.single-skill-tab').removeClass('active');
                    $('.single-skill-tab-' + batch_category).addClass('active');
                     var swiper = new Swiper('.linked-course-slider', {
                         slidesPerView: 3,
                         spaceBetween: 30,
                     });
                })
                .fail(function(xhr, status, error) {
                    console.error('Error fetching courses:', error);
                    // Handle error, e.g., show a message
                    $('#swiper-category-wrapper').html('<p>Error loading courses. Please try again.</p>');
                });
        }


        @if ($firstCategory)

            fetchCategoryCourse({{ $firstCategory->id }})
        @endif
    </script>
@endsection
