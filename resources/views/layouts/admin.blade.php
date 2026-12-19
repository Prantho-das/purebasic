<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($adNavGroups = \App\Support\AdminNav::visibleGroups(Auth::user()))
    @php($adNavCurrent = \App\Support\AdminNav::current(request()))
    <title>{{ $adNavCurrent ? $adNavCurrent['title'].' · ' : '' }}Purebasic Admin</title>

    <!-- Favicon and Touch Icons -->
    <link href="{{asset('contents/website')}}/tak/images/favicon.png" rel="shortcut icon" type="image/png">
    <link href="{{asset('contents/admin')}}/vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="//cdn.datatables.net/1.10.21/css/jquery.dataTables.min.css" rel="stylesheet">
    <link href="{{asset('contents/admin')}}/css/sb-admin.css" rel="stylesheet">
    <link rel="stylesheet" href="{{asset('contents/admin')}}/summernote/dist/summernote.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@9"></script>
    <script src="{{asset('contents/admin')}}/vendor/jquery/jquery.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,slnt,wght@0,0,100..900;1,-15,100..900&display=swap"
        rel="stylesheet">
    <link href="{{ asset('contents/admin/css/admin.css') }}?v={{ @filemtime(public_path('contents/admin/css/admin.css')) }}" rel="stylesheet">

    @livewireStyles
    @include('inc.img-fallback')
</head>

<body id="page-top" class="ad">
    <a class="ad-skip" href="#ad-main">Skip to content</a>
    <div class="ad-shell">
        @include('admin.inc.ad-sidebar')
        <div class="ad-backdrop" data-ad-nav-close></div>

        <div class="ad-main">
            <header class="ad-topbar">
                <button type="button" class="ad-iconbtn ad-menu-toggle" aria-label="Open menu" aria-controls="ad-sidebar"
                        aria-expanded="false" data-ad-nav-toggle>
                    <i class="fas fa-bars" aria-hidden="true"></i>
                </button>
                <p class="ad-topbar__title">{{ $adNavCurrent['title'] ?? 'Admin' }}</p>
                <div class="ad-topbar__spacer"></div>

                @if(\App\Support\AdminAccess::can(Auth::user(), 'students.view'))
                <form class="ad-search" method="get" action="{{ route('admin.find-student') }}" role="search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <label for="ad-search-q" class="sr-only">Find a student</label>
                    <input id="ad-search-q" type="search" name="q" value="{{ request()->is('admin/find-student') ? request('q') : '' }}"
                           placeholder="Student ID, mobile or name" autocomplete="off">
                </form>
                @endif

                @if(\App\Support\AdminAccess::can(Auth::user(), 'super'))
                <a data-post class="btn btn-secondary btn-sm ad-hide-sm" href="{{ route('admin.clear-cache') }}" role="button">
                    <i class="fas fa-broom mr-1" aria-hidden="true"></i>Clear cache</a>
                @endif

                <a class="ad-iconbtn ad-hide-sm" href="{{ url('/') }}" target="_blank" rel="noopener"
                   title="View website" aria-label="View website (opens in a new tab)">
                    <i class="fas fa-external-link-alt" aria-hidden="true"></i>
                </a>

                <div class="ad-user dropdown">
                    <button type="button" class="ad-user__btn" id="ad-user-menu" data-toggle="dropdown"
                            aria-haspopup="true" aria-expanded="false">
                        <img class="ad-avatar" alt=""
                             src="{{ Auth::user()->photo ? asset('uploads/user/'.Auth::user()->photo) : asset('assets/images/placeholder.svg') }}">
                        <span class="ad-user__name">{{ Auth::user()->name }}</span>
                        <i class="fas fa-chevron-down" style="font-size:11px;color:var(--ad-faint)" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="ad-user-menu">
                        <div class="dropdown-header">{{ Auth::user()->email }}<br>{{ \App\Support\AdminAccess::roleName(Auth::user()->role) }}</div>
                        <a class="dropdown-item" href="{{ url('admin/account') }}">
                            <i class="fas fa-user fa-fw mr-2" aria-hidden="true"></i>My account</a>
                        <a class="dropdown-item" href="{{ url('/') }}" target="_blank" rel="noopener">
                            <i class="fas fa-external-link-alt fa-fw mr-2" aria-hidden="true"></i>View website</a>
                        @if(\App\Support\AdminAccess::can(Auth::user(), 'super'))
                        <a data-post class="dropdown-item d-md-none" href="{{ route('admin.clear-cache') }}">
                            <i class="fas fa-broom fa-fw mr-2" aria-hidden="true"></i>Clear cache</a>
                        @endif
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('ad-logout-form').submit();">
                            <i class="fas fa-sign-out-alt fa-fw mr-2" aria-hidden="true"></i>Log out</a>
                    </div>
                </div>
                <form id="ad-logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
            </header>

            <main id="ad-main" class="ad-content" tabindex="-1">
                {{-- Every admin view's content section balances its own <div>s
                     (checked by tests/Feature/Admin/AdminShellTest). --}}
                <div class="ad-page">
                    @yield('content')
                </div>
            </main>

            <footer class="ad-footer">© {{ date('Y') }} Purebasic.com.bd</footer>
        </div>
    </div>

    {{-- Confirm dialog for data-post links (admin.js); replaces window.confirm. --}}
    <div class="modal fade ad-dialog" id="ad-confirm" tabindex="-1" role="dialog" aria-labelledby="ad-confirm-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-body">
                    <div class="ad-dialog__icon" aria-hidden="true"><i class="fas fa-exclamation-triangle"></i></div>
                    <h2 class="ad-dialog__title" id="ad-confirm-title">Are you sure?</h2>
                    <p class="ad-dialog__text" data-ad-confirm-text></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn ad-btn-danger-solid" data-ad-confirm-ok>Continue</button>
                </div>
            </div>
        </div>
    </div>
    <div class="ad-toasts" aria-live="polite" aria-atomic="false"></div>

    <script src="{{asset('contents/admin')}}/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="{{asset('contents/admin')}}/vendor/jquery-easing/jquery.easing.min.js"></script>
    <script src="{{asset('contents/admin')}}/vendor/chart.js/Chart.min.js"></script>
    <script src="//cdn.datatables.net/1.10.21/js/jquery.dataTables.min.js"></script>
    <script src="{{asset('contents/admin')}}/summernote/dist/summernote.min.js"></script>
    <script src="{{ asset('contents/admin/js/admin.js') }}?v={{ @filemtime(public_path('contents/admin/js/admin.js')) }}"></script>
    @if(is_array(session('toast')))
        <script>window.adToast(@json(session('toast')[1]), @json(session('toast')[0]));</script>
    @endif
    @yield('admin_js')
    <script>
        jQuery(document).ready(function () {

        $('.summernote').summernote({
            height: 250, // set editor height
            minHeight: null, // set minimum height of editor
            maxHeight: null, // set maximum height of editor
            focus: false // set focus to editable area after initializing summernote
        });

        $('.inline-editor').summernote({
            airMode: true
        });

    });

    window.edit = function () {
        $(".click2edit").summernote()
    },
        window.save = function () {
            $(".click2edit").summernote('destroy');
        }
    </script>

    <script type="text/javascript">
        // Material Select Initialization
    $(document).ready(function () {
// $('.mdb-select').materialSelect();
    });
    </script>

    <script>
        $(document).ready(function () {
        $('#myTable').DataTable({
            "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "All"]]
        });
    });

    </script>

    {{--BT Modification - Js code start--}}
    <script>
        $(document).ready(function(){
        $('.durationTable').DataTable();
    });

    </script>
    {{--BT - Js code end--}}
    @livewireScripts
</body>

</html>