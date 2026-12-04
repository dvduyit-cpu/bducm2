<section class="schedule-shell">
    @include('teaching-schedules.actions')
    <div class="schedule-heading"><div><small>{{ $personalSchedule ? 'LỊCH GIẢNG DẠY CỦA TÔI' : 'LỊCH GIẢNG DẠY TRONG THÁNG' }}</small><h2 class="h5 mt-2 mb-0">Tháng {{ $current->format('m/Y') }}</h2></div><div class="d-flex gap-2">@foreach($sessions as $key => $definition)<span class="session-chip chip-{{ $key }}">{{ $definition['label'] }}</span>@endforeach</div></div>
    <div class="teaching-calendar-scroll"><div class="teaching-calendar">
        @foreach(['Thứ 2','Thứ 3','Thứ 4','Thứ 5','Thứ 6','Thứ 7','Chủ nhật'] as $label)<div class="teaching-calendar-weekday">{{ $label }}</div>@endforeach
        @foreach($calendarDays as $date)
        <div class="teaching-calendar-day {{ !$date->isSameMonth($current) ? 'outside' : '' }} {{ $date->isToday() ? 'today' : '' }}">
            <div class="teaching-calendar-date"><strong>{{ $date->format('d/m') }}</strong>@if($canCreate)<button data-keep-label type="button" class="schedule-edit add-slot no-print" data-date="{{ $date->toDateString() }}" data-bs-toggle="modal" data-bs-target="#scheduleModal"><i class="bi bi-plus-lg"></i><span class="visually-hidden">Thêm lịch ngày {{ $date->format('d/m') }}</span></button>@endif</div>
            @foreach($schedules->get($date->toDateString(),collect()) as $item)
            <button data-keep-label type="button" class="teaching-calendar-event calendar-{{ $item->session }}" data-bs-toggle="modal" data-bs-target="#teachingDetail{{ $item->id }}">
                <span class="fw-semibold">{{ $item->start_time ? substr($item->start_time,0,5).'–'.substr($item->end_time,0,5) : 'Chưa đặt giờ' }}</span>
                <strong>{{ $item->languageClass?->code ?: $item->class_name }}</strong><span>{{ $item->content }}</span><small>{{ $item->room }} · {{ $item->period_count ?? ($item->end_period - $item->start_period + 1) }} tiết</small>
            </button>
            @endforeach
        </div>
        @endforeach
    </div></div>
</section>
@foreach($schedules->flatten(1) as $item)
<div class="modal fade" id="teachingDetail{{ $item->id }}" tabindex="-1" aria-labelledby="teachingDetailTitle{{ $item->id }}" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content rounded-4">
    <div class="modal-header"><h2 id="teachingDetailTitle{{ $item->id }}" class="modal-title fs-5">{{ $item->languageClass?->name ?: $item->class_name }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body"><div class="schedule-summary mb-3">{{ $item->teaching_date->format('d/m/Y') }} · {{ $item->start_time ? substr($item->start_time,0,5).' – '.substr($item->end_time,0,5) : 'Chưa đặt giờ' }}</div><dl class="row mb-0"><dt class="col-4">Nội dung</dt><dd class="col-8">{{ $item->content }}</dd><dt class="col-4">Phòng</dt><dd class="col-8">{{ $item->room }}</dd><dt class="col-4">Giáo viên</dt><dd class="col-8">{{ $item->teacher?->name ?: $item->external_teacher_name }}</dd><dt class="col-4">Số tiết</dt><dd class="col-8">{{ $item->period_count ?? ($item->end_period-$item->start_period+1) }} @if($item->period_minutes) · {{ $item->period_minutes }} phút/tiết @endif</dd><dt class="col-4">Ghi chú</dt><dd class="col-8" style="white-space:pre-line">{{ $item->notes ?: '—' }}</dd></dl></div>
</div></div></div>
@endforeach
