<!DOCTYPE html>
{{-- Admin sign-in (/login). Students sign in at /student/login. Standalone page on the admin styles. --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sign in · Purebasic Admin</title>
    <link href="{{ asset('contents/website') }}/tak/images/favicon.png" rel="shortcut icon" type="image/png">
    <link href="{{ asset('contents/admin') }}/vendor/fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('contents/admin') }}/css/sb-admin.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&display=swap" rel="stylesheet">
    <link href="{{ asset('contents/admin/css/admin.css') }}?v={{ @filemtime(public_path('contents/admin/css/admin.css')) }}" rel="stylesheet">
</head>
<body class="ad ad-login">
    <main class="ad-login__wrap">
        <aside class="ad-login__brand" aria-hidden="true">
            <div class="ad-login__logo"><span class="ad-brand__mark">P</span><span>Purebasic<small>Admin</small></span></div>
            <div class="ad-login__pitch">
                <p class="ad-login__headline">Run batches, exams and enrolments in one place.</p>
                <ul class="ad-login__points">
                    <li><i class="fas fa-user-graduate"></i> Students and enrolments</li>
                    <li><i class="fas fa-clipboard-check"></i> Exams and results</li>
                    <li><i class="fas fa-play-circle"></i> Lectures and course content</li>
                </ul>
            </div>
            <p class="ad-login__foot">© {{ date('Y') }} Purebasic.com.bd</p>
        </aside>

        <section class="ad-login__panel">
            <div class="ad-login__card">
                <div class="ad-login__logo ad-login__logo--small"><span class="ad-brand__mark">P</span><span>Purebasic<small>Admin</small></span></div>
                <h1 class="ad-login__title">Sign in</h1>
                <p class="ad-login__sub">Staff account for the admin panel.</p>

                @if ($errors->any())
                    <div class="alert alert-danger ad-login__alert" role="alert">
                        <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                        <span>{{ $errors->first('email') ?: $errors->first() }}</span>
                    </div>
                @endif
                @if (session('status'))
                    <div class="alert alert-success ad-login__alert" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                               class="form-control form-control-lg{{ $errors->has('email') ? ' is-invalid' : '' }}" placeholder="you@purebasic.com.bd">
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="ad-login__pw">
                            <input id="password" type="password" name="password" autocomplete="current-password" required
                                   class="form-control form-control-lg{{ $errors->has('password') ? ' is-invalid' : '' }}">
                            <button type="button" class="ad-login__eye" data-pw-toggle aria-label="Show password" aria-pressed="false">
                                <i class="far fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        @if ($errors->has('password'))<div class="invalid-feedback d-block">{{ $errors->first('password') }}</div>@endif
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label" for="remember">Keep me signed in on this device</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block" data-submit>Sign in</button>
                </form>

                <p class="ad-login__alt">Student? <a href="{{ route('student.login') }}">Sign in to your course</a></p>
            </div>
            <a class="ad-login__back" href="{{ url('/') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to website</a>
        </section>
    </main>

    <script>
        (function () {
            var btn = document.querySelector('[data-pw-toggle]'), pw = document.getElementById('password');
            btn.addEventListener('click', function () {
                var show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.firstElementChild.className = show ? 'far fa-eye-slash' : 'far fa-eye';
            });
            document.querySelector('form').addEventListener('submit', function () {
                var b = this.querySelector('[data-submit]');
                b.disabled = true; b.textContent = 'Signing in…';
            });
            // coming back with the browser's Back button must not leave the button disabled
            window.addEventListener('pageshow', function () {
                var b = document.querySelector('[data-submit]');
                b.disabled = false; b.textContent = 'Sign in';
            });
        })();
    </script>
</body>
</html>
