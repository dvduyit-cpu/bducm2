<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $configuredLogo = $systemLogo && is_file(public_path($systemLogo)) ? $systemLogo : null;
        $faviconPath = $configuredLogo ?: 'uploads/branding/logo-20260722101948.png';
    @endphp
    <link rel="icon" href="{{ asset($faviconPath) }}?v={{ is_file(public_path($faviconPath)) ? filemtime(public_path($faviconPath)) : 1 }}">
    <link rel="apple-touch-icon" href="{{ asset($faviconPath) }}?v={{ is_file(public_path($faviconPath)) ? filemtime(public_path($faviconPath)) : 1 }}">
    <title>Đăng nhập · {{ $systemName }}</title>
    <link href="{{ asset('assets/vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/login.css') }}?v={{ filemtime(public_path('css/login.css')) }}" rel="stylesheet">
</head>
<body class="{{ $systemLoginMinimal ? 'login-minimal' : '' }}" data-theme="{{ $systemTheme }}" data-loading-style="{{ $systemLoadingStyle }}">
<main class="login-shell">
    <section class="login-panel" aria-labelledby="login-title">
        @unless($systemLoginMinimal)
        <div class="login-intro">
            <div class="login-brand">
                <span class="login-logo has-logo"><img src="{{ asset($faviconPath) }}" alt="Logo {{ $systemName }}"></span>
                <span><strong>{{ $systemName }}</strong><small>Hệ thống quản lý trung tâm</small></span>
            </div>
            <div class="intro-content">
                <h1>{{ $systemLoginWelcomeTitle }}</h1>
                <p>{{ $systemLoginWelcomeDescription }}</p>
                <a class="intro-action" href="#email">B&#7855;t &#273;&#7847;u c&#244;ng vi&#7879;c <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <p class="intro-footer">{!! $systemCopyright !!}</p>
        </div>

        @endunless
        <div class="login-form-panel">
            <div class="login-form-wrap">
                @if($systemLoginMinimal)
                <div class="login-minimal-logo"><img src="{{ asset($faviconPath) }}" alt="Logo {{ $systemName }}"></div>
                <h1 id="login-title" class="visually-hidden">Đăng nhập</h1>
                @else
                <div class="login-mobile-brand"><img src="{{ asset($faviconPath) }}" alt="Logo {{ $systemName }}"><strong>{{ $systemName }}</strong></div>
                <header class="form-heading"><h2 id="login-title">Xin ch&#224;o!</h2><p>&#272;&#259;ng nh&#7853;p &#273;&#7875; ti&#7871;p t&#7909;c c&#244;ng vi&#7879;c c&#7911;a b&#7841;n.</p></header>
                @endif
                @if($errors->any())<div class="login-alert" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span>{{ $errors->first() }}</span></div>@endif
                @if(session('warning'))<div class="login-alert" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><span>{{session('warning')}}</span></div>@endif
                <form method="POST" action="{{ route('login.submit') }}" class="login-form">@csrf
                    <div class="form-field"><label for="email">Tài khoản</label><div class="field-control email-field @error('email') is-invalid @enderror"><i class="bi bi-person"></i><input id="email" type="text" name="email" value="{{ old('email') }}" placeholder="Tên tài khoản hoặc email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" aria-describedby="emailHint" @error('email') aria-invalid="true" @enderror required></div><small id="emailHint" class="field-hint">Có thể bỏ phần {{ '@'.config('auth.login_email_domain') }} khi nhập tài khoản.</small></div>
                    <div class="form-field"><label for="password">Mật khẩu</label><div class="field-control password-field"><i class="bi bi-lock"></i><input id="password" type="password" name="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required><button type="button" class="password-toggle" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Hiện mật khẩu" title="Hiện mật khẩu"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
                    <label class="remember-option" for="remember"><input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Ghi nhớ đăng nhập trên thiết bị này</span></label>
                    <button class="login-submit" type="submit"><span>Đăng nhập</span><i class="bi bi-arrow-right"></i></button>
                </form>
                @unless($systemLoginMinimal)
                <p class="login-help">Ch&#432;a c&#243; t&#224;i kho&#7843;n? Li&#234;n h&#7879; qu&#7843;n tr&#7883; vi&#234;n &#273;&#7875; &#273;&#432;&#7907;c c&#7845;p.</p>
                <p class="login-reset-help">C&#7847;n &#273;&#7863;t l&#7841;i m&#7853;t kh&#7849;u? Li&#234;n h&#7879; qu&#7843;n tr&#7883; vi&#234;n.</p>
                @endunless
            </div>
        </div>
    </section>
</main>
<div class="page-loading-overlay" data-page-loading aria-hidden="true" aria-live="polite"><div class="page-loading-card"><span class="page-loading-spinner" aria-hidden="true"></span><span>Đang tải dữ liệu...</span></div></div>
<script src="{{ asset('js/page-loading.js') }}?v={{ filemtime(public_path('js/page-loading.js')) }}"></script>
<script src="{{ asset('js/auto-dismiss-alerts.js') }}"></script>
<script>document.querySelector('[data-password-toggle]')?.addEventListener('click',function(){const input=document.getElementById(this.getAttribute('aria-controls')),visible=input.type==='text';input.type=visible?'password':'text';const label=visible?'Hiện mật khẩu':'Ẩn mật khẩu';this.setAttribute('aria-label',label);this.setAttribute('title',label);this.setAttribute('aria-pressed',visible?'false':'true');this.querySelector('i').className=visible?'bi bi-eye':'bi bi-eye-slash';input.focus({preventScroll:true})});</script>
</body>
</html>
