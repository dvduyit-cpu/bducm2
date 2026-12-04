@php
    $calendar = $viewMode === 'calendar';
    $filters = array_filter(['teacher' => request('teacher'), 'teacher_name' => request('teacher_name'), 'all' => $showAll ? 1 : null]);
    $period = $calendar ? ['month' => $current->format('Y-m')] : ['week' => $start->toDateString()];
@endphp
<div class="schedule-filter-actions">
    <button data-keep-label class="btn btn-primary">Xem lịch</button>
    <a data-keep-label class="btn btn-light" href="{{ route($indexRoute, $filters + ['view' => $viewMode] + ($calendar ? ['month' => $current->copy()->subMonth()->format('Y-m')] : ['week' => $start->copy()->subWeek()->toDateString()])) }}"><i class="bi bi-chevron-left me-1"></i>{{ $calendar ? 'Tháng trước' : 'Tuần trước' }}</a>
    <a data-keep-label class="btn btn-light" href="{{ route($indexRoute, $filters + ['view' => $viewMode]) }}">{{ $calendar ? 'Tháng này' : 'Tuần này' }}</a>
    <a data-keep-label class="btn btn-light" href="{{ route($indexRoute, $filters + ['view' => $viewMode] + ($calendar ? ['month' => $current->copy()->addMonth()->format('Y-m')] : ['week' => $start->copy()->addWeek()->toDateString()])) }}">{{ $calendar ? 'Tháng sau' : 'Tuần sau' }}<i class="bi bi-chevron-right ms-1"></i></a>
    <div class="btn-group schedule-view-switch" role="group" aria-label="Kiểu xem lịch dạy">
        <a data-keep-label class="btn {{ !$calendar ? 'btn-primary' : 'btn-outline-primary' }}" aria-pressed="{{ !$calendar ? 'true' : 'false' }}" href="{{ route($indexRoute, $filters + ['view' => 'table', 'week' => $calendar ? $current->toDateString() : $start->toDateString()]) }}"><i class="bi bi-table me-2"></i>Dạng bảng</a>
        <a data-keep-label class="btn {{ $calendar ? 'btn-primary' : 'btn-outline-primary' }}" aria-pressed="{{ $calendar ? 'true' : 'false' }}" href="{{ route($indexRoute, $filters + ['view' => 'calendar', 'month' => $current->format('Y-m')]) }}"><i class="bi bi-calendar3 me-2"></i>Dạng lịch</a>
    </div>
</div>
