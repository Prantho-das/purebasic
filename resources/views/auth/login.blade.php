<!DOCTYPE html>
{{-- Admin sign-in (/login). Students sign in at /student/login. Standalone page on the admin styles (admin.css → "Admin sign-in"). --}}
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&family=Montserrat:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('contents/admin/css/admin.css') }}?v={{ @filemtime(public_path('contents/admin/css/admin.css')) }}" rel="stylesheet">
</head>
<body class="ad ad-login">
    <main class="ad-login__wrap">
        <aside class="ad-login__brand" aria-hidden="true">
            <div class="ad-login__aurora"><span></span><span></span><span></span></div>
            <div class="ad-login__grid"></div>

            {{-- Line-art tooth, drawn on load --}}
            <svg class="ad-login__tooth" viewBox="0 0 200 220" fill="none">
                <path pathLength="1" d="M100 38c-14-12-34-20-52-14-22 8-30 34-26 58 4 22 12 34 16 56 4 22 6 50 18 62 10 10 20-4 24-20 4-16 8-34 20-34s16 18 20 34c4 16 14 30 24 20 12-12 14-40 18-62 4-22 12-34 16-56 4-24-4-50-26-58-18-6-38 2-52 14z"/>
                <path pathLength="1" class="ad-login__tooth-shine" d="M52 52c-10 4-14 16-12 28"/>
            </svg>

            <div class="ad-login__floaters">
                <span style="--x: 58%; --y: 12%; --d: 0s"><i class="fas fa-graduation-cap"></i></span>
                <span style="--x: 86%; --y: 20%; --d: -2s"><i class="fas fa-clipboard-check"></i></span>
                <span style="--x: 52%; --y: 44%; --d: -4s"><i class="fas fa-play"></i></span>
                <span style="--x: 86%; --y: 52%; --d: -6s"><i class="fas fa-book-medical"></i></span>
            </div>

            <div class="ad-login__logo"><span class="ad-brand__mark">P</span><span>Purebasic<small>Admin</small></span></div>

            <div class="ad-login__pitch">
                <p class="ad-login__eyebrow"><span></span> Dental post-graduation</p>
                <p class="ad-login__headline">Shaping tomorrow’s <span class="ad-login__pill">dental</span> specialists.</p>
                <ul class="ad-login__chips">
                    <li><i class="fas fa-user-graduate"></i> Students</li>
                    <li><i class="fas fa-layer-group"></i> Batches</li>
                    <li><i class="fas fa-clipboard-check"></i> Exams</li>
                    <li><i class="fas fa-play-circle"></i> Lectures</li>
                </ul>
            </div>

            <p class="ad-login__foot">© {{ date('Y') }} Purebasic.com.bd</p>
        </aside>

        <section class="ad-login__panel">
            <div class="ad-login__card">
                <div class="ad-login__logo ad-login__logo--small"><span class="ad-brand__mark">P</span><span>Purebasic<small>Admin</small></span></div>
                <p class="ad-login__hello"><span data-greeting>Welcome back</span> <span aria-hidden="true">👋</span></p>
                <h1 class="ad-login__title">Sign in to the admin panel</h1>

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
                        <div class="ad-login__field">
                            <i class="far fa-envelope" aria-hidden="true"></i>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                                   class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}" placeholder="you@purebasic.com.bd">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="ad-login__field">
                            <i class="fas fa-lock" aria-hidden="true"></i>
                            <input id="password" type="password" name="password" autocomplete="current-password" required
                                   class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}" placeholder="Your password">
                            <button type="button" class="ad-login__eye" data-pw-toggle aria-label="Show password" aria-pressed="false">
                                <i class="far fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <p class="ad-login__caps" data-caps hidden><i class="fas fa-arrow-up" aria-hidden="true"></i> Caps Lock is on</p>
                        @if ($errors->has('password'))<div class="invalid-feedback d-block">{{ $errors->first('password') }}</div>@endif
                    </div>
                    <label class="ad-login__remember">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span class="ad-login__switch" aria-hidden="true"></span>
                        Keep me signed in on this device
                    </label>
                    <button type="submit" class="ad-login__submit" data-submit>
                        <span data-submit-label>Sign in</span>
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>

                <p class="ad-login__alt"><i class="fas fa-user-graduate" aria-hidden="true"></i> Student? <a href="{{ route('student.login') }}">Sign in to your course</a></p>
            </div>
            <a class="ad-login__back" href="{{ url('/') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i> Back to website</a>
        </section>
    </main>

    <script>
        (function () {
            var h = new Date().getHours();
            document.querySelector('[data-greeting]').textContent =
                h < 5 ? 'Working late' : h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening';

            var btn = document.querySelector('[data-pw-toggle]'), pw = document.getElementById('password');
            btn.addEventListener('click', function () {
                var show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.firstElementChild.className = show ? 'far fa-eye-slash' : 'far fa-eye';
                pw.focus();
            });

            var caps = document.querySelector('[data-caps]');
            ['keydown', 'keyup'].forEach(function (ev) {
                pw.addEventListener(ev, function (e) { if (e.getModifierState) caps.hidden = !e.getModifierState('CapsLock'); });
            });
            pw.addEventListener('blur', function () { caps.hidden = true; });

            var form = document.querySelector('form'), submit = form.querySelector('[data-submit]'), label = form.querySelector('[data-submit-label]');
            form.addEventListener('submit', function () {
                submit.disabled = true; submit.classList.add('is-busy'); label.textContent = 'Signing in…';
            });
            // coming back with the browser's Back button must not leave the button disabled
            window.addEventListener('pageshow', function () {
                submit.disabled = false; submit.classList.remove('is-busy'); label.textContent = 'Sign in';
            });
        })();
    </script>
</body>
</html>
