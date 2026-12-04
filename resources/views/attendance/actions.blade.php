<div class="card card-soft mb-4"><div class="card-body p-4">
    <h5>Chấm công hôm nay · {{ now()->format('d/m/Y') }}</h5>
    <p class="text-muted">Bấm Check in khi đến, Check out khi về. Hệ thống tự nhận ca theo khung giờ admin đã đặt và giờ máy chủ ({{ config('app.timezone') }}). Không cần chọn ca trên lịch.</p>
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <span id="attendance-location-status" class="text-muted" role="status" aria-live="polite">Đang yêu cầu quyền vị trí…</span>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="attendance-location-retry">Lấy lại vị trí</button>
    </div>
    <div class="d-flex flex-wrap gap-3">
        @foreach(['in' => ['Check in', 'bi-box-arrow-in-right'], 'out' => ['Check out', 'bi-box-arrow-right']] as $kind => $button)
        <form method="POST" action="{{ route('attendance.auto-punch') }}" data-punch-form>@csrf
            <input type="hidden" name="kind" value="{{ $kind }}">
            @foreach(['latitude','longitude','accuracy'] as $field)<input type="hidden" name="{{ $field }}">@endforeach
            <button class="btn {{ $kind === 'in' ? 'btn-primary' : 'btn-outline-primary' }} btn-lg px-4" type="submit"><i class="bi {{ $button[1] }} me-2"></i>{{ $button[0] }}</button>
        </form>
        @endforeach
    </div>
    <p id="attendance-status" class="mt-3 mb-0" role="status" aria-live="polite"></p>
</div></div>
