@extends('layouts.app')
@section('title', $adminPage ? 'Quản lý chấm công' : 'Chấm công cá nhân')
@section('header', $adminPage ? 'Quản lý chấm công' : 'Chấm công cá nhân')
@section('content')
<div class="d-flex flex-wrap justify-content-between gap-3 mb-4">
    <div><h1 class="page-title">{{ $adminPage ? 'Quản lý chấm công' : 'Lịch chấm công của tôi' }}</h1><p class="text-muted mb-0">Chấm vào và ra theo lịch được phân công · {{ config('app.timezone') }}</p></div>
    <a class="btn btn-outline-primary align-self-start" href="{{ route($adminPage ? 'attendance.index' : (auth()->user()->isAdmin() ? 'attendance.admin' : 'attendance.index')) }}">{{ $adminPage ? 'Chấm công của tôi' : (auth()->user()->isAdmin() ? 'Quản lý chấm công' : 'Hôm nay') }}</a>
</div>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
@if($adminPage) @include('attendance.manage') @endif
<div class="card card-soft mb-4"><div class="card-body">
    <form method="GET" class="d-flex flex-wrap align-items-end gap-3">
        <div><label for="month" class="form-label">Tháng</label><input id="month" class="form-control" type="month" name="month" value="{{ $month->format('Y-m') }}" required></div>
        @if($adminPage)<div><label class="form-label" for="report-user">Nhân sự</label><select class="form-select" id="report-user" name="user_id">@foreach($users as $user)<option value="{{ $user->id }}" @selected($userId === $user->id)>{{ $user->name }}</option>@endforeach</select></div>@endif
        <button class="btn btn-primary">Xem lịch</button>
    </form>
</div></div>
<div class="row g-3 mb-4">
    <div class="col-sm-4"><div class="card card-soft"><div class="card-body"><div class="text-muted">Tổng ngày công</div><strong class="fs-3">{{ number_format($credits->sum(), 2) }}</strong><div class="small text-muted">Tính theo ca đủ vào–ra; tối đa 1 công/ngày.</div></div></div></div>
    <div class="col-sm-4"><div class="card card-soft"><div class="card-body"><div class="text-muted">Lịch trong tháng</div><strong class="fs-3">{{ $schedules->count() }} ca</strong><div class="small text-muted">{{ $schedules->count() * 2 }} lượt vào–ra dự kiến</div></div></div></div>
    <div class="col-sm-4"><div class="card card-soft"><div class="card-body"><div class="text-muted">Ngày có đủ ít nhất một ca</div><strong class="fs-3">{{ $credits->filter(fn($credit) => $credit > 0)->count() }}</strong><div class="small text-muted">Ca thiếu lượt chưa được tính công.</div></div></div></div>
</div>
@unless($adminPage)
<div class="alert {{ $networkAllowed ? 'alert-success' : 'alert-warning' }}">IP hiện tại: <strong>{{ $ip ?: 'Không xác định' }}</strong> · {{ $networkAllowed ? 'Đúng mạng chấm công' : 'Chưa thuộc mạng được phép' }}. Khi chấm, hãy bật vị trí và cho phép trình duyệt truy cập. Vị trí dùng để lưu dấu lượt chấm.</div>
<p id="attendance-status" role="status" aria-live="polite"></p>
@endunless
<div class="attendance-calendar mb-4">
    @foreach(['T2','T3','T4','T5','T6','T7','CN'] as $label)<div class="attendance-weekday">{{ $label }}</div>@endforeach
    @for($i=1; $i < $month->isoWeekday(); $i++)<div class="attendance-empty" aria-hidden="true"></div>@endfor
    @foreach($days as $date)
    <article class="attendance-day {{ $date->isToday() ? 'is-today' : '' }}">
        <div class="d-flex justify-content-between mb-2"><strong>{{ $date->format('d/m') }}</strong><small>{{ number_format($credits->get($date->toDateString(), 0), 2) }} công</small></div>
        @forelse($schedules->where('work_date', $date->toDateString()) as $schedule)
        @php($marks = $punches->get($schedule->id, collect())->keyBy('kind'))
        <div class="attendance-shift">
            <strong>{{ $schedule->name }}</strong><small class="d-block text-muted">{{ $schedule->day_credit }} công · 2 lượt</small>
            @foreach(['in' => 'Vào', 'out' => 'Ra'] as $kind => $label)
                <div class="small mt-2">{{ $label }}: {{ substr($schedule->{$kind.'_open'}, 0, 5) }}–{{ substr($schedule->{$kind.'_close'}, 0, 5) }}</div>
                @if($marks->has($kind))<span class="text-success small">✓ {{ \Carbon\Carbon::parse($marks[$kind]->punched_at)->format('H:i:s') }}</span>
                @elseif(!$adminPage && $date->isToday())
                    <form method="POST" action="{{ route('attendance.punch', $schedule->id) }}" data-punch-form class="mt-1">@csrf
                        <input type="hidden" name="kind" value="{{ $kind }}">
                        @foreach(['latitude','longitude','accuracy'] as $field)<input type="hidden" name="{{ $field }}">@endforeach
                        <button type="submit" class="btn btn-sm btn-outline-primary w-100" @disabled(!$networkAllowed || now()->format('H:i:s') < $schedule->{$kind.'_open'} || now()->format('H:i:s') > $schedule->{$kind.'_close'} || ($kind === 'out' && !$marks->has('in'))) >Chấm {{ mb_strtolower($label) }}</button>
                    </form>
                @else<span class="text-muted small">Chưa chấm</span>@endif
            @endforeach
        </div>
        @empty <small class="text-muted">Không có lịch</small> @endforelse
    </article>
    @endforeach
</div>
<div class="card card-soft"><div class="card-header"><h5>Chi tiết IP và vị trí đã ghi nhận</h5></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Ngày / ca</th><th>Lượt</th><th>Thời gian</th><th>IP</th><th>Vị trí</th></tr></thead><tbody>
    @forelse($schedules as $schedule)
        @foreach($punches->get($schedule->id, collect()) as $punch)<tr><td>{{ $schedule->work_date }} · {{ $schedule->name }}</td><td>{{ $punch->kind === 'in' ? 'Vào' : 'Ra' }}</td><td>{{ $punch->punched_at }}</td><td>{{ $punch->ip_address }}</td><td><a href="https://www.google.com/maps?q={{ $punch->latitude }},{{ $punch->longitude }}" target="_blank" rel="noopener noreferrer">{{ $punch->latitude }}, {{ $punch->longitude }}</a><small class="d-block text-muted">Độ chính xác thiết bị: ±{{ $punch->accuracy }} m</small></td></tr>@endforeach
    @empty <tr><td colspan="5" class="text-muted p-4">Chưa có lịch chấm công trong tháng này.</td></tr> @endforelse
</tbody></table></div></div>
<style>
.attendance-calendar{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px}.attendance-weekday{text-align:center;font-weight:700;padding:8px}.attendance-day{background:#fff;border:1px solid var(--line,#e2e8f0);border-radius:12px;padding:12px;min-height:120px;overflow-wrap:anywhere}.attendance-day.is-today{border:2px solid var(--primary,#2563eb)}.attendance-shift{border-top:1px solid var(--line,#e2e8f0);padding:10px 0}.attendance-day small{font-size:11px}@media(max-width:1100px){.attendance-calendar{grid-template-columns:repeat(3,minmax(0,1fr))}.attendance-weekday,.attendance-empty{display:none}}@media(max-width:600px){.attendance-calendar{grid-template-columns:1fr}.attendance-day{min-height:0}.attendance-shift{display:inline-block;vertical-align:top;width:100%}}
</style>
<script>
document.querySelectorAll('[data-punch-form]').forEach(form=>form.addEventListener('submit',event=>{
    event.preventDefault();const status=document.getElementById('attendance-status'),button=form.querySelector('button');
    if(!window.isSecureContext||!navigator.geolocation){status.textContent='Cần mở trang qua HTTPS và dùng trình duyệt hỗ trợ vị trí để chấm công.';return;}
    button.disabled=true;status.textContent='Đang lấy vị trí, vui lòng cho phép truy cập trên điện thoại…';
    navigator.geolocation.getCurrentPosition(position=>{
        form.elements.latitude.value=position.coords.latitude;form.elements.longitude.value=position.coords.longitude;form.elements.accuracy.value=position.coords.accuracy;
        status.textContent='Đang gửi chấm công…';HTMLFormElement.prototype.submit.call(form);
    },()=>{button.disabled=false;status.textContent='Chưa lấy được vị trí. Hãy bật dịch vụ vị trí và cấp quyền cho trình duyệt, sau đó thử lại.';},{enableHighAccuracy:true,timeout:15000,maximumAge:0});
}));
</script>
@endsection
