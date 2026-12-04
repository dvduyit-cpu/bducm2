@extends('layouts.app')
@section('title', 'Check in / Check out')
@section('header', 'Chấm công')
@section('content')
<section class="attendance-station" aria-labelledby="attendance-heading">
    <div class="attendance-station-content">
        <span class="attendance-station-icon"><i class="bi bi-fingerprint" aria-hidden="true"></i></span>
        <h1 id="attendance-heading">Chấm công</h1>
        <p class="text-muted mb-2">{{ auth()->user()->name }} · {{ now()->format('d/m/Y') }}</p>
        <p class="text-muted small mb-4">Chọn vào hoặc ra. Hệ thống tự xác định ca theo giờ đã cấu hình.</p>
        <div class="attendance-circle-actions">
            <form method="POST" action="{{ route('attendance.auto-punch') }}" data-punch-form data-state-url="{{ route('attendance.state') }}">@csrf
                <input type="hidden" name="kind" value="{{ $nextKind }}">
                <button class="attendance-circle attendance-circle-{{ $nextKind }}" type="submit"><i class="bi {{ $nextKind === 'in' ? 'bi-box-arrow-in-right' : 'bi-box-arrow-right' }}" aria-hidden="true"></i><strong data-punch-label>{{ $nextKind === 'in' ? 'Check in' : 'Check out' }}</strong><small data-punch-caption>{{ $nextKind === 'in' ? 'Đến làm việc' : 'Kết thúc ca' }}</small></button>
            </form>
        </div>
        <p id="attendance-location-status" class="small text-muted mt-4 mb-2" role="status" aria-live="polite">Đang yêu cầu vị trí…</p>
        <p id="attendance-status" class="small text-muted" role="status" aria-live="polite"></p>
        <div class="d-flex justify-content-center flex-wrap gap-3 align-items-center mt-3">
            <button type="button" id="attendance-location-retry" class="btn btn-sm btn-light"><i class="bi bi-geo-alt me-1"></i>Lấy lại vị trí</button>
            <a href="{{ route('attendance.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-calendar-check me-1"></i>Chấm công cá nhân</a>
        </div>
    </div>
</section>
<dialog id="attendance-notice" class="attendance-notice" aria-labelledby="attendance-notice-title" aria-describedby="attendance-notice-message">
    <div class="attendance-notice-body">
        <span id="attendance-notice-icon" class="attendance-notice-icon" aria-hidden="true"></span>
        <h2 id="attendance-notice-title">Thông báo</h2>
        <p id="attendance-notice-message"></p>
        <div class="d-flex justify-content-center gap-2 flex-wrap"><button type="button" id="attendance-notice-close" class="btn btn-primary px-4" autofocus>Đóng</button><a href="{{ route('attendance.index') }}" id="attendance-notice-history" class="btn btn-outline-primary" hidden>Xem chấm công cá nhân</a></div>
    </div>
</dialog>
<style>
.attendance-station{display:grid;place-items:center;min-height:calc(100dvh - 230px);padding:32px 16px}.attendance-station-content{text-align:center;width:100%;max-width:760px}.attendance-station-icon{display:inline-grid;place-items:center;width:48px;height:48px;border-radius:16px;background:var(--primary-soft,#dbeafe);color:var(--primary-dark,#1d4ed8);font-size:26px;margin-bottom:14px}.attendance-station h1{font-size:32px;font-weight:750;letter-spacing:-.04em}.attendance-circle-actions{display:flex;justify-content:center;align-items:center;gap:clamp(24px,5vw,64px);margin:36px 0}.attendance-circle{width:190px;height:190px;border-radius:50%;border:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#fff;transition:transform .18s,box-shadow .18s;cursor:pointer}.attendance-circle-in{background:linear-gradient(145deg,#16a36b,#087b50);box-shadow:0 12px 32px #16a36b30}.attendance-circle-out{background:linear-gradient(145deg,#ef5555,#c72f3b);box-shadow:0 12px 32px #dc354530}.attendance-circle i{font-size:36px}.attendance-circle strong{font-size:23px}.attendance-circle small{font-size:12px;opacity:.9}.attendance-circle:hover{transform:translateY(-4px)}.attendance-circle:focus-visible{outline:3px solid var(--primary,#2563eb);outline-offset:5px}.attendance-circle:disabled{opacity:.55;cursor:wait;transform:none}.attendance-notice{width:min(440px,calc(100% - 32px));max-height:80dvh;border:0;padding:0;border-radius:22px;box-shadow:0 24px 80px #0f172a33;color:#243247}.attendance-notice::backdrop{background:#0f172a70;backdrop-filter:blur(3px)}.attendance-notice-body{padding:32px 28px;text-align:center}.attendance-notice h2{font-size:22px;margin:16px 0 12px}.attendance-notice p{font-size:14px;line-height:1.8;white-space:pre-line;overflow-wrap:anywhere;margin-bottom:24px}.attendance-notice-icon{font-size:42px;color:#dc3545}.attendance-notice[data-success=true] .attendance-notice-icon{color:#169766}@media(max-width:480px){.attendance-station{padding:20px 0;min-height:calc(100dvh - 180px)}.attendance-circle-actions{gap:20px}.attendance-circle{width:136px;height:136px;gap:5px}.attendance-circle i{font-size:28px}.attendance-circle strong{font-size:20px}.attendance-circle small{font-size:10px}}@media(prefers-reduced-motion:reduce){.attendance-circle{transition:none}}
</style>
@push('scripts')<script src="{{ asset('js/attendance.js') }}?v={{ filemtime(public_path('js/attendance.js')) }}" defer></script>@endpush
@endsection
