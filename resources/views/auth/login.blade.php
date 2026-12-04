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
    <title>{{ $systemLoginText['submit'] }} · {{ $systemName }}</title>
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
                <span><strong>{{ $systemName }}</strong><small>{{ $systemLoginText['brand_subtitle'] }}</small></span>
            </div>
            <div class="intro-content">
                <h1>{{ $systemLoginWelcomeTitle }}</h1>
                <p>{{ $systemLoginWelcomeDescription }}</p>
                <a class="intro-action" href="#email">{{ $systemLoginText['intro_button'] }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <p class="intro-footer">{!! $systemCopyright !!}</p>
        </div>

        @endunless
        <div class="login-form-panel">
            <div class="login-form-wrap">
                @if($systemLoginMinimal)
                <div class="login-minimal-logo"><img src="{{ asset($faviconPath) }}" alt="Logo {{ $systemName }}"></div>
                <h1 id="login-title" class="visually-hidden">{{ $systemLoginText['submit'] }}</h1>
                @else
                <div class="login-mobile-brand"><img src="{{ asset($faviconPath) }}" alt="Logo {{ $systemName }}"><strong>{{ $systemName }}</strong></div>
                <header class="form-heading"><h2 id="login-title">{{ $systemLoginText['form_title'] }}</h2><p>{{ $systemLoginText['form_description'] }}</p></header>
                @endif
                @if($errors->any())<div class="login-alert" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span>{{ $errors->first() }}</span></div>@endif
                @if(session('warning'))<div class="login-alert" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><span>{{session('warning')}}</span></div>@endif
                <form method="POST" action="{{ route('login.submit') }}" class="login-form">@csrf
                    <div class="form-field"><label for="email">{{ $systemLoginText['email_label'] }}</label><div class="field-control email-field @error('email') is-invalid @enderror"><i class="bi bi-person"></i><input id="email" type="text" name="email" value="{{ old('email') }}" placeholder="{{ $systemLoginText['email_placeholder'] }}" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" aria-describedby="emailHint" @error('email') aria-invalid="true" @enderror required></div><small id="emailHint" class="field-hint">{{ str_replace('{domain}', '@'.config('auth.login_email_domain'), $systemLoginText['email_hint']) }}</small></div>
                    <div class="form-field"><label for="password">{{ $systemLoginText['password_label'] }}</label><div class="field-control password-field"><i class="bi bi-lock"></i><input id="password" type="password" name="password" placeholder="{{ $systemLoginText['password_placeholder'] }}" autocomplete="current-password" required><button type="button" class="password-toggle" data-password-toggle data-show-label="{{ $systemLoginText['show_password'] }}" data-hide-label="{{ $systemLoginText['hide_password'] }}" aria-controls="password" aria-pressed="false" aria-label="{{ $systemLoginText['show_password'] }}" title="{{ $systemLoginText['show_password'] }}"><i class="bi bi-eye" aria-hidden="true"></i></button></div></div>
                    <label class="remember-option" for="remember"><input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))><span>{{ $systemLoginText['remember'] }}</span></label>
                    <button class="login-submit" type="submit"><span>{{ $systemLoginText['submit'] }}</span><i class="bi bi-arrow-right"></i></button>
                </form>
                @unless($systemLoginMinimal)
                <p class="login-help">{{ $systemLoginText['account_help'] }}</p>
                <p class="login-reset-help">{{ $systemLoginText['reset_help'] }}</p>
                @endunless
            </div>
        </div>
    </section>
</main>
<div class="page-loading-overlay" data-page-loading aria-hidden="true" aria-live="polite"><div class="page-loading-card"><span class="page-loading-spinner" aria-hidden="true"></span><span>{{ $systemLoginText['loading'] }}</span></div></div>
<script src="{{ asset('js/page-loading.js') }}?v={{ filemtime(public_path('js/page-loading.js')) }}"></script>
<script src="{{ asset('js/auto-dismiss-alerts.js') }}"></script>
<script>document.querySelector('[data-password-toggle]')?.addEventListener('click',function(){const input=document.getElementById(this.getAttribute('aria-controls')),visible=input.type==='text';input.type=visible?'password':'text';const label=visible?this.dataset.showLabel:this.dataset.hideLabel;this.setAttribute('aria-label',label);this.setAttribute('title',label);this.setAttribute('aria-pressed',visible?'false':'true');this.querySelector('i').className=visible?'bi bi-eye':'bi bi-eye-slash';input.focus({preventScroll:true})});</script>
</body>
</html>
