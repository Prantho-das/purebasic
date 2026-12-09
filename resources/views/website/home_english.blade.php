@extends('layouts.register')



@section('content')
    @php
        $sections = \App\HomeSection::orderBy('order_num')->get();
        $firstCategory = null;
        // Visible sections in display order, used to find a section's neighbours
        $activeSections = $sections->where('is_active', 1)->values();
        $activeIndex = $activeSections->pluck('id')->flip();
    @endphp

    @foreach ($sections as $section)
        {{-- @if ($section->section_type == 'hero_slider' && $section->is_active == 1)
            <section class="home-banner-main" data-background="{{ asset('assets/images/home/hero-bg.png') }}">
                <div class="container ed-container-expand">
                    <div class="row">
                        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                            <div class="title-box">
                                <h1 id="heroTitle">
                                    {{ $section->title }}
                                </h1>
                                <p>
                                    {{ $section->subtitle }}
                                </p>
                                <div class="banner-btn">
                                    @if (!empty($section->primary_link))
                                    <a href="{{ $section->primary_link }}">find courses
                                        <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                            <div class="banner-slider-wrapper">
                                <div class="swiper home-banner-slider">
                                    <div class="swiper-wrapper">
                                        <div class="swiper-slide">
                                            <div class="banner-parent-box bg-1">
                                                <div class="box-title">online course</div>
                                                <div class="heading">Admission is open for all courses in Online Batch 2025!
                                                </div>
                                                <div class="course-grid-parent">
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>

                                                </div>
                                                <div class="enroll-link">
                                                    <a href="#">Click to enroll in 30+ free courses <i
                                                            class="fa-classic fa-regular fa-arrow-right"></i> </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="banner-parent-box bg-1">
                                                <div class="box-title">online course</div>
                                                <div class="heading">Admission is open for all courses in Online Batch 2025!
                                                </div>
                                                <div class="skill-grid-parent">
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c1.jpeg') }}"
                                                                alt="skill">
                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c2.jpeg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c3.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c4.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c5.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                </div>
                                                <div class="enroll-link">
                                                    <a href="#">Click to enroll in 30+ free courses <i
                                                            class="fa-classic fa-regular fa-arrow-right"></i> </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="banner-parent-box bg-1">
                                                <div class="box-title">online course</div>
                                                <div class="heading">Admission is open for all courses in Online Batch 2025!
                                                </div>
                                                <div class="course-grid-parent">
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>

                                                </div>
                                                <div class="enroll-link">
                                                    <a href="#">Click to enroll in 30+ free courses <i
                                                            class="fa-classic fa-regular fa-arrow-right"></i> </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="banner-parent-box bg-1">
                                                <div class="box-title">online course</div>
                                                <div class="heading">Admission is open for all courses in Online Batch
                                                    2025!</div>
                                                <div class="skill-grid-parent">
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c1.jpeg') }}"
                                                                alt="skill">
                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c2.jpeg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c3.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c4.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c5.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                </div>
                                                <div class="enroll-link">
                                                    <a href="#">Click to enroll in 30+ free courses <i
                                                            class="fa-classic fa-regular fa-arrow-right"></i> </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="banner-parent-box bg-1">
                                                <div class="box-title">online course</div>
                                                <div class="heading">Admission is open for all courses in Online Batch
                                                    2025!</div>
                                                <div class="course-grid-parent">
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>
                                                    <div class="single-course">
                                                        <a href="#">
                                                            <div class="inner-wrapper">
                                                                <div class="icon">
                                                                    <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                        alt="skill">
                                                                </div>
                                                                <div class="text">Class 6,7,8</div>
                                                            </div>
                                                        </a>
                                                    </div>

                                                </div>
                                                <div class="enroll-link">
                                                    <a href="#">Click to enroll in 30+ free courses <i
                                                            class="fa-classic fa-regular fa-arrow-right"></i> </a>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="swiper-slide">
                                            <div class="banner-parent-box bg-1">
                                                <div class="box-title">online course</div>
                                                <div class="heading">Admission is open for all courses in Online Batch
                                                    2025!</div>
                                                <div class="skill-grid-parent">
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c1.jpeg') }}"
                                                                alt="skill">
                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c2.jpeg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c3.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c4.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                    <div class="single-skill">
                                                        <a href="#">
                                                            <img src="{{ asset('assets/images/home/c5.jpg') }}"
                                                                alt="skill">

                                                        </a>
                                                    </div>
                                                </div>
                                                <div class="enroll-link">
                                                    <a href="#">Click to enroll in 30+ free courses <i
                                                            class="fa-classic fa-regular fa-arrow-right"></i> </a>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                    <div class="swiper-pagination"></div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </section>
        @endif --}}


        @if ($section->section_type == 'hero_slider' && $section->is_active == 1)
            @php
                // Site-relative links ("/batches") get the site's base URL; full URLs and "#" are kept as they are.
                $heroLink = function ($link, $fallback = '#') {
                    $link = trim((string) $link);
                    if ($link === '') return $fallback;
                    return \Illuminate\Support\Str::startsWith($link, '/') ? url($link) : $link;
                };
                // Course cards link by course id, so links saved on another host (e.g. 127.0.0.1) still work.
                $heroItemLink = function ($item) use ($heroLink) {
                    if (($item['type'] ?? 'course') === 'course') {
                        return !empty($item['course_id'])
                            ? route('batch_content', $item['course_id'])
                            : $heroLink($item['course_link'] ?? '');
                    }
                    return $heroLink($item['custom_link'] ?? '');
                };
            @endphp
            <section class="home-banner-main" data-background="{{ asset('assets/images/home/hero-bg.png') }}">
                <div class="container ed-container-expand">
                    <div class="row">
                        <!-- Left Side: Main Title, Subtitle & Primary Button (shown once for all slides) -->
                        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                            <div class="title-box">
                                <h1 id="heroTitle">
                                    {{ $section->title }}
                                </h1>
                                <p>
                                    {{ $section->subtitle ?? '' }}
                                </p>
                                <div class="banner-btn">
                                    <a href="{{ $heroLink($section->primary_link, route('batches')) }}">
                                        find courses
                                        <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Right Side: Dynamic Swiper Slider -->
                        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                            <div class="banner-slider-wrapper">
                                <div class="swiper home-banner-slider">
                                    <div class="swiper-wrapper">

                                        @forelse ($section->dynamic_data ?? [] as $slideIndex => $slide)
                                            <div class="swiper-slide">
                                                <div class="banner-parent-box bg-1">

                                                    <!-- Top Badge (e.g., "Online Course") -->
                                                    <div class="box-title">
                                                        {{ $slide['promotion_title'] ?? 'Online Course' }}
                                                    </div>

                                                    <!-- Main Heading of the Slide -->
                                                    <div class="heading">
                                                        {{ $slide['title'] ?? 'Admission is open for all courses in Online Batch 2025!' }}
                                                    </div>

                                                    <!-- 4 Course/Custom Cards Grid -->
                                                    <div class="course-grid-parent">

                                                        @php
                                                            $items = $slide['items'] ?? [];
                                                            $itemCount = count($items);
                                                            $maxItems = 4; // Always show 4 cards (fill empty with hidden placeholders)
                                                        @endphp

                                                        @foreach ($items as $item)
                                                            <div class="single-course">
                                                                <a href="{{ $heroItemLink($item) }}"
                                                                    target="_blank">
                                                                    <div class="inner-wrapper">
                                                                        <div class="icon">
                                                                            <img src="{{ isset($item['image']) ? asset('storage/' . $item['image']) : asset('assets/images/home/s.jpeg') }}"
                                                                                alt="{{ $item['course_name'] ?? ($item['custom_name'] ?? 'Course') }}"
                                                                                class="img-fluid">
                                                                        </div>
                                                                        <div class="text">
                                                                            @if ($item['type'] === 'course')
                                                                                {{ $item['course_name'] ?? 'Course Name' }}
                                                                            @else
                                                                                {{ $item['custom_name'] ?? 'Custom Course' }}
                                                                            @endif
                                                                        </div>
                                                                    </div>
                                                                </a>
                                                            </div>
                                                        @endforeach

                                                        <!-- Fill remaining slots with invisible placeholders to maintain grid layout -->
                                                        @for ($i = $itemCount; $i < $maxItems; $i++)
                                                            <div class="single-course opacity-0 pointer-events-none">
                                                                <div class="inner-wrapper">
                                                                    <div class="icon">
                                                                        <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                            alt="">
                                                                    </div>
                                                                    <div class="text">Placeholder</div>
                                                                </div>
                                                            </div>
                                                        @endfor

                                                    </div>

                                                    <!-- Bottom Enroll Link -->
                                                    <div class="enroll-link">
                                                        <a href="{{ $heroLink($slide['enroll_link'] ?? '', route('batches')) }}">
                                                            {{ $slide['enroll_text'] ?? 'Click to enroll in 30+ free courses' }}
                                                            <i class="fa-classic fa-regular fa-arrow-right"></i>
                                                        </a>
                                                    </div>

                                                </div>
                                            </div>

                                        @empty
                                            <!-- Fallback: If no slides in database, show one default slide -->
                                            <div class="swiper-slide">
                                                <div class="banner-parent-box bg-1">
                                                    <div class="box-title">Online Course</div>
                                                    <div class="heading">Admission is open for all courses in Online Batch
                                                        2025!</div>
                                                    <div class="course-grid-parent">
                                                        @for ($i = 0; $i < 4; $i++)
                                                            <div class="single-course">
                                                                <a href="#">
                                                                    <div class="inner-wrapper">
                                                                        <div class="icon">
                                                                            <img src="{{ asset('assets/images/home/s.jpeg') }}"
                                                                                alt="course">
                                                                        </div>
                                                                        <div class="text">Class 6,7,8</div>
                                                                    </div>
                                                                </a>
                                                            </div>
                                                        @endfor
                                                    </div>
                                                    <div class="enroll-link">
                                                        <a href="#">Click to enroll in 30+ free courses <i
                                                                class="fa-classic fa-regular fa-arrow-right"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforelse

                                    </div>

                                    <!-- Swiper Pagination (dots) -->
                                    <div class="swiper-pagination"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif
        @if (($section->section_type == 'locations' || $section->section_type == 'books') && $section->is_active == 1)
            @php
                // Locations followed directly by Books are shown as one block, so remove the gap between them.
                // (Replaces old CSS that used :nth-child positions, which broke when sections were reordered.)
                $pos = $activeIndex[$section->id] ?? null;
                $prevSection = $pos !== null ? $activeSections->get($pos - 1) : null;
                $nextSection = $pos !== null ? $activeSections->get($pos + 1) : null;
                $joinNext = $section->section_type == 'locations' && $nextSection && $nextSection->section_type == 'books';
                $joinPrev = $section->section_type == 'books' && $prevSection && $prevSection->section_type == 'locations';
            @endphp
            <section class="offline-branch-main offline-branch-main--{{ $section->section_type }}{{ $joinNext ? ' offline-branch-main--join-next' : '' }}{{ $joinPrev ? ' offline-branch-main--join-prev' : '' }}">
                <div class="container ed-container-expand">
                    @if ($section->section_type == 'locations' && $section->is_active == 1)
                        <div class="row align-items-center section-title-space">
                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                                <div class="section-sub-title">
                                    <h6>{{ $section->title }}</h6>
                                </div>
                            </div>
                            <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                                <div class="section_title">
                                    <h1>{{ $section->subtitle }}</h1>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="branch-locations">

                                    @php
                                        // [{"name": "uttra", "map_location": "uttra"}, {"name": "panthopath", "map_location": "uttra"}]
                                        $loctionaData = $section->dynamic_data;
                                    @endphp
                                    <ul>
                                        @foreach ($loctionaData as $location)
                                            @php
                                                $location = (object) $location;
                                            @endphp
                                            <li>
                                                <a href="{{ $location->map_location }}" target="_blank">
                                                    <span class="icon"><i class="fa-regular fa-location-dot"></i></span>
                                                    <span class="text">{{ $location->name }}</span>
                                                </a>
                                            </li>
                                        @endforeach

                                    </ul>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if ($section->section_type == 'books' && $section->is_active == 1)
                        <div class="row">
                            <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                                <div class="branch-parent-box">
                                    @php
                                        // [{"name": "uttra", "map_location": "uttra"}, {"name": "panthopath", "map_location": "uttra"}]
                                        $bookData = $section->dynamic_data;
                                    @endphp
                                    @foreach ($bookData as $book)
                                        @php
                                            $book = (object) $book;
                                            $bookInfo = App\Book::find($book->book_id);
                                        @endphp
                                        <div class="singlecard-parent">
                                            <a href="#">
                                                <div class="image-box">
                                                    {{-- Section image first, then the book's own photo (uploads/book), then the placeholder --}}
                                                    @if (!empty($book->image))
                                                        <img src="{{ asset('storage/' . $book->image) }}" alt="{{ $book->book_name }}">
                                                    @elseif ($bookInfo && $bookInfo->name)
                                                        <img src="{{ asset('uploads/book/' . $bookInfo->name) }}" alt="{{ $book->book_name }}">
                                                    @else
                                                        <img src="{{ asset('assets/images/placeholder.svg') }}" alt="{{ $book->book_name }}">
                                                    @endif
                                                </div>
                                                <div class="content-box">
                                                    <div class="tags">{{ $book->book_name }}</div>
                                                    @if ($bookInfo && $bookInfo->title)
                                                        <div class="title">{{ $bookInfo->title }}</div>
                                                    @endif
                                                    <div class="desc">Access to 1,000+ Practice Materials</div>
                                                </div>
                                                <div class="icon">
                                                    <i class="fa-light fa-chevron-right"></i>
                                                </div>
                                            </a>

                                            <div class="hover-box"></div>
                                            <div class="hover-box"></div>
                                            <div class="hover-box"></div>
                                            <div class="hover-box"></div>
                                        </div>
                                    @endforeach

                                </div>
                                <div class="double-button-group">
                                    <a href="#">Book a Free Class
                                        <i class="fa-classic fa-regular fa-arrow-right"></i>
                                    </a>
                                    @if (!empty($section->primary_link))
                                    <a href="{{ $section->primary_link }}">see details
                                        <i class="fa-classic fa-regular fa-arrow-right"></i>
                                    </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
        @if ($section->section_type == 'locations')
            <div class="shape-1">
                <img src="{{ asset('assets/images/icons/feature-shape1.png') }}" alt="shape1">
            </div>
            <div class="shape-2 rotateme">
                <img src="{{ asset('assets/images/icons/feature-shape2.png') }}" alt="shape2">
            </div>
        @endif
        </section>
    @endif


    @if ($section->section_type == 'mentor' && $section->is_active == 1)
        <section class="course-design-offer-area" data-background="{{ asset('assets/images/home/course-bg.png') }}">
            <div class="container ed-container-expand">
                <div class="row align-items-center section-title-space">
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section-sub-title">
                            <h6>{{ $section->title }}</h6>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section_title">
                            <h1>{{ $section->subtitle }}</h1>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @php
                        $mentorData = $section->dynamic_data;
                    @endphp
                    @foreach ($mentorData as $mentor)
                        @php
                            $mentor = (object) $mentor;
                            $mentorInfo = App\Mentor::find($mentor->mentor_id ?? $mentor->name);
                        @endphp
                        @continue(!$mentorInfo)
                        <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                            <div class="course-design-thumb">
                                @php
                                    // Photo uploaded in the section editor lives in storage/; the mentor's own photo in uploads/mentor/.
                                    // If the file is missing, unreadable or too small to show (< 100px), use the placeholder image.
                                    $photoPath = !empty($mentor->image) ? 'storage/' . $mentor->image
                                        : (!empty($mentorInfo->image) ? 'uploads/mentor/' . $mentorInfo->image : null);
                                    $photoSize = $photoPath && is_file(public_path($photoPath)) ? @getimagesize(public_path($photoPath)) : false;
                                    $photoUrl = ($photoSize && $photoSize[0] >= 100 && $photoSize[1] >= 100)
                                        ? asset($photoPath) : asset('assets/images/placeholder.svg');
                                @endphp
                                <img src="{{ $photoUrl }}" alt="{{ $mentorInfo->name }}">
                                @if (!empty($mentor->youtube_url))
                                <div class="course-video-icon">
                                    <a class="popup-youtube" href="{{ $mentor->youtube_url }}">
                                        <i class="fa-solid fa-play"></i>
                                    </a>
                                </div>
                                @endif
                                <div class="contents">
                                    <h4> {{ $mentorInfo->name }} </h4>
                                    <p>{{ !empty($mentor->bio) ? $mentor->bio : $mentorInfo->designation }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach

                </div>
                <div class="row">
                    <div class="col-12">
                        <div class="select-course-btn">
                            @if (!empty($section->primary_link))
                            <a href="{{ $section->primary_link }}" class="common-btn-design">Select Your Class
                                <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif





    @if ($section->section_type == 'batch' && $section->is_active == 1)
        <section class="hsc-main">
            <div class="container ed-container-expand">
                <div class="row align-items-center section-title-space">
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section-sub-title">
                            <h6>{{ $section->title }}</h6>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section_title">
                            <h1>{{ $section->subtitle }}</h1>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @php
                        $batchData = $section->dynamic_data;
                    @endphp

                    <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                        <div class="hsc-slider-parent">
                            <div class="swiper hsc-slider">
                                <div class="swiper-wrapper">
                                    @foreach ($batchData as $batch)
                                        @php
                                            $batch = (object) $batch;
                                            $batchInfo = App\Membership::find($batch->batch_id);
                                        @endphp
                                        @if ($batchInfo)
                                            <div class="swiper-slide">
                                                <div class="single-slide">
                                                    <a href="{{ url('/batches/category/') . '/' . $batchInfo->id }}" aria-label="{{ $batchInfo->plan }}"></a>
                                                    @php
                                                        $slideImage = !empty($batch->image) ? $batch->image : $batchInfo->image;
                                                    @endphp
                                                    <div class="image-box">
                                                        <img src="{{ $slideImage ? asset('storage/' . $slideImage) : asset('assets/images/placeholder.svg') }}"
                                                            alt="{{ $batchInfo->plan }}" loading="lazy">
                                                    </div>
                                                    <div class="title">{{ $batchInfo->plan }}</div>
                                                    <div class="see-more">
                                                        see details <i class="fa-classic fa-regular fa-arrow-right"></i>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                                <div class="swiper-pagination"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="shape">
                <img src="{{ asset('assets/images/icons/hero-cricle-shape.png') }}" alt="shape">
            </div>
            <div class="shape-2">
                <img src="{{ asset('assets/images/icons/brand-arrow.png') }}" alt="shape2">
            </div>
        </section>
    @endif

    @if ($section->section_type == 'testimonial' && $section->is_active == 1)
        <section class="testimonial-main">
            <div class="container ed-container-expand">
                <div class="row align-items-center section-title-space">
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section-sub-title">
                            <h6>{{ $section->title }}</h6>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section_title">
                            <h1>{{ $section->subtitle }}</h1>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @php
                        $testimonialData = $section->dynamic_data;
                    @endphp
                    <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                        <div class="testimonial-slider-wrapper">
                            <div class="swiper testimonial-slider">
                                <div class="swiper-wrapper">


                                    @foreach ($testimonialData as $data)
                                        @php
                                            $data = (object) $data;
                                            $data->review_data = (object) $data->review_data;
                                        @endphp
                                        <div class="swiper-slide">
                                            <div class="single-slide">
                                                <div class="commentor">
                                                    <div class="icon">
                                                        <img src="{{ asset('storage/') . '/' . ($data->image ?? '') }}"
                                                            alt="author-1.webp">
                                                    </div>
                                                    <div class="details">
                                                        <div class="name">{{ $data->review_data->name }}</div>
                                                        <div class="desig">
                                                            {{ $data->review_data->designation ?? ' ' }}

                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="comments">“ {{ $data->review_data->review }}”

                                                </div>
                                            </div>
                                        </div>
                                    @endforeach


                                </div>
                                <div class="swiper-button-prev"><i class="fa fa-arrow-left"></i></div>
                                <div class="swiper-button-next"><i class="fa fa-arrow-right"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($section->section_type == 'batch_category' && $section->is_active == 1)
        <section class="skill-development-main" data-background="{{ asset('assets/images/home/skill.png') }}">
            <div class="container ed-container-expand">
                <div class="row align-items-center section-title-space">
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section-sub-title">
                            <h6>{{ $section->title }}</h6>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-6 col-lg-6">
                        <div class="section_title">
                            <h1>{{ $section->subtitle }}</h1>
                        </div>
                    </div>
                </div>
                <div class="row">
                    @php
                        // Only categories that are still active (Admin → Categories); the section stores a copy of each one.
                        $activeCategoryIds = \App\BatchCategory::where('status', 1)->pluck('id')->all();
                        $batchCategoryData = collect($section->dynamic_data)->filter(function ($d) use ($activeCategoryIds) {
                            $c = (array) (((array) $d)['batch_category_data'] ?? []);
                            return isset($c['id']) && in_array($c['id'], $activeCategoryIds);
                        })->values();
                    @endphp
                    <div class="col-xs-12 col-sm-12 col-md-12">
                        <div class="skill-list-box">
                            <ul>
                                <li><i class="fa-light fa-circle-check"></i> The country’s best teacher</li>
                                <li><i class="fa-light fa-circle-check"></i> 500,000+ students</li>
                                <li><i class="fa-light fa-circle-check"></i> 70+ online courses</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                        <div class="skill-slider-parent">
                            <div class="swiper skill-tab-slider">
                                <div class="swiper-wrapper">
                                    @php
                                        $first = true; // Flag to track the first iteration for active class
                                        $firstCategory = null;
                                    @endphp
                                    @foreach ($batchCategoryData as $data)
                                        @php
                                            $data = (object) $data;
                                            $data->batch_category_data = (object) $data->batch_category_data;
                                            if ($first) {
                                                $firstCategory = $data->batch_category_data;
                                            }

                                        @endphp
                                        <div class="swiper-slide"
                                            onclick="fetchCategoryCourse({{ $data->batch_category_data->id }})">
                                            <div
                                                class="single-skill-tab {{ $first ? 'active' : '' }} single-skill-tab-{{ $data->batch_category_data->id }}">
                                                <div class="name">{{ $data->batch_category_data->name }}</div>
                                                <div class="course-count">
                                                    {{ $data->batch_category_data->total_course ?? 0 }} Courses</div>
                                                {{-- Assuming $data has courses;
                                    adjust if needed --}}
                                            </div>
                                        </div>

                                        @php
                                            $first = false; // Set flag to false after first iteration
                                        @endphp
                                    @endforeach
                                </div>
                                <div class="swiper-button-prev"><i class="fa fa-arrow-left"></i></div>
                                <div class="swiper-button-next"><i class="fa fa-arrow-right"></i></div>

                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                        <div class="linked-course-parent">
                            <div class="swiper linked-course-slider">
                                <div class="swiper-wrapper" id="swiper-category-wrapper">



                                </div>
                                <div class="swiper-button-prev"><i class="fa fa-arrow-left"></i></div>
                                <div class="swiper-button-next"><i class="fa fa-arrow-right"></i></div>
                            </div>

                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="show-all-courese">
                            @if (!empty($section->primary_link))
                            <a href="{{ $section->primary_link }}" class="common-btn-design">See all Courses
                                <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                            </a>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </section>
    @endif
    @if ($section->section_type == 'notice' && $section->is_active == 1)
        @php
            // Each notice: its title plus the full notice text as one clean line.
            // Uses the current notice from the database (the section only keeps a copy from when it was saved),
            // and notice_plain_text() drops HTML, embedded videos, styles and comments.
            $noticeRows = collect($section->dynamic_data)->unique('notice_id');
            $liveNotices = \DB::table('notices')->whereIn('id', $noticeRows->pluck('notice_id'))->get()->keyBy('id');
            $marqueeItems = $noticeRows
                ->map(function ($item) use ($liveNotices) {
                    $notice = $liveNotices->get($item['notice_id']) ?: (object) ($item['notice_data'] ?? []);
                    return [
                        'title' => trim($notice->name ?? ''),
                        'body'  => notice_plain_text($notice->notice ?? ''),
                    ];
                })
                ->filter(function ($n) { return $n['title'] !== '' || $n['body'] !== ''; })
                ->values();
        @endphp
        @if ($marqueeItems->isNotEmpty())
        <section class="marquee-section" aria-label="{{ $section->title ?: 'Notices' }}">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-lg-12">
                        @php
                            // Keep a steady reading speed (~90px/s) however much text there is,
                            // instead of a fixed 30s that made long text race past.
                            // Rough width estimate; the script below replaces it with the measured width.
                            $marqueeWidth = $marqueeItems->sum(function ($n) { return (mb_strlen($n['title']) + mb_strlen($n['body'])) * 13 + 120; });
                            $marqueeDuration = max(20, (int) round($marqueeWidth / 90));
                        @endphp
                        <div class="marquee" style="--marquee-duration: {{ $marqueeDuration }}s">
                            {{-- Two identical blocks make the loop seamless; the copy is hidden from screen readers --}}
                            @foreach ([false, true] as $isCopy)
                                <div class="marquee-block" @if ($isCopy) aria-hidden="true" @endif>
                                    @foreach ($marqueeItems as $n)
                                        <h3>
                                            <span>
                                                <img src="{{ asset('assets/images/icons/marquee-icon.png') }}" alt="">
                                            </span>
                                            @if ($n['title'] !== '')
                                                <strong class="marquee-title">{{ $n['title'] }}</strong>
                                            @endif
                                            @if ($n['body'] !== '')
                                                <span class="marquee-text">{{ $n['body'] }}</span>
                                            @endif
                                        </h3>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <script>
            // Same reading speed on every screen: duration = measured text width / speed.
            (function () {
                var SPEED = 80; // pixels per second
                function tune() {
                    document.querySelectorAll('.marquee-section .marquee').forEach(function (m) {
                        var block = m.querySelector('.marquee-block');
                        if (!block) return;
                        var seconds = Math.max(15, (block.offsetWidth + 30) / SPEED);
                        m.style.setProperty('--marquee-duration', seconds.toFixed(1) + 's');
                    });
                }
                var timer;
                window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(tune, 200); });
                window.addEventListener('load', tune);
                if (document.fonts && document.fonts.ready) document.fonts.ready.then(tune);
            })();
        </script>
        @endif
    @endif
    @if ($section->section_type == 'static_design' && $section->is_active == 1)
        @php
            $static_design = $section->dynamic_data;
        @endphp
        <section class="counter-main">
            <div class="container">
                <div class="row">
                    <div class="col-xs-12 col-sm-12 col-md-8 col-lg-9">
                        <div class="left-box">
                            <h2>{{ $section->title }}</h2>
                            <div class="counter-grid-parent">
                                <div class="single-counter-box">
                                    <div class="icon">
                                        <img src="{{ asset('assets/images/icons/31.png') }}" alt="">
                                    </div>
                                    @if (isset($static_design[0]))
                                        <div class="title">{{ $static_design[0]['type'] }}</div>
                                        <div class="count" data-count="{{ $static_design[0]['label'] }}">
                                            {{ $static_design[0]['label'] }}+</div>
                                    @endif
                                </div>
                                <div class="single-counter-box">
                                    <div class="icon">
                                        <img src="{{ asset('assets/images/icons/32.png') }}" alt="">
                                    </div>
                                    @if (isset($static_design[1]))
                                        <div class="title">{{ $static_design[1]['type'] }}</div>
                                        <div class="count" data-count="{{ $static_design[1]['label'] }}">
                                            {{ $static_design[1]['label'] }}+</div>
                                    @endif
                                </div>
                                <div class="single-counter-box">
                                    <div class="icon">
                                        <img src="{{ asset('assets/images/icons/33.png') }}" alt="">
                                    </div>
                                    @if (isset($static_design[2]))
                                        <div class="title">{{ $static_design[2]['type'] }}</div>
                                        <div class="count" data-count="{{ $static_design[2]['label'] }}">
                                            {{ $static_design[2]['label'] }}+</div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-12 col-sm-12 col-md-4 col-lg-3">
                        <div class="right-box">
                            <div class="right-box-inner">
                                <h2>{{ $section->subtitle }}</h2>
                                @if (!empty($section->primary_link))
                                <a class="" href="{{ $section->primary_link }}">Explore More</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif
    @endforeach
@endsection

@section('js')
    <script>
        // code fwhere a seconde word of a linek get a extra color active color
        document.addEventListener('DOMContentLoaded', function() {
            const element = document.querySelector('#heroTitle');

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
