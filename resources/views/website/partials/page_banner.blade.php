{{-- Inner-page banner with breadcrumb.
     @include('website.partials.page_banner', ['title' => 'Books'])
     Optional 'crumbs' => [['Free lectures', url(...)], ...] go between Home and the title. --}}
<section class="common-banner-main sp-banner" data-background="{{ asset('assets/images/search/breadcrumbs-bg.png') }}">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-12">
                <div class="ed-breadcrumbs__content">
                    <h1 class="ed-breadcrumbs__title">{{ $title }}</h1>
                    <nav aria-label="Breadcrumb">
                        <ul class="ed-breadcrumbs__menu">
                            <li class="active"><a href="{{ url('/') }}">Home</a></li>
                            @foreach ($crumbs ?? [] as $crumb)
                                <li aria-hidden="true">/</li>
                                <li class="active"><a href="{{ $crumb[1] }}">{{ $crumb[0] }}</a></li>
                            @endforeach
                            <li aria-hidden="true">/</li>
                            <li aria-current="page">{{ $crumbTitle ?? $title }}</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</section>
