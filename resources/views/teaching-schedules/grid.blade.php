<div class="schedule-shell">
    @include('teaching-schedules.actions')
    <div class="schedule-heading"><div><small>{{ $personalSchedule ? 'LỊCH GIẢNG DẠY CỦA TÔI' : 'LỊCH GIẢNG DẠY TRONG TUẦN' }}</small><h2 class="h5 mt-2 mb-0">{{ $start->format('d/m/Y') }} – {{ $start->copy()->addDays(6)->format('d/m/Y') }}</h2></div><div class="d-flex gap-2">@foreach($sessions as $key => $definition)<span class="session-chip chip-{{ $key }}">{{ $definition['label'] }}</span>@endforeach</div></div>
    <div class="table-responsive"><table class="schedule-grid" data-serial-numbers="off">
        <colgroup><col class="grid-date-col"><col class="grid-day-col"><col class="grid-time-col"><col class="grid-class-col"><col><col class="grid-room-col"><col class="grid-teacher-col"><col class="grid-notes-col"></colgroup>
        <thead><tr>@foreach(['DATE','DAY','TIME','CLASS','TEACHING CONTENT','ROOM','TEACHER','NOTES'] as $heading)<th scope="col">{{ $heading }}</th>@endforeach</tr></thead>
        @for($day = 0; $day < 7; $day++)
            @php($date = $start->copy()->addDays($day))
            @php($items = $schedules->get($date->toDateString()) ?? collect())
            <tbody class="grid-day-group {{ $date->isToday() ? 'grid-today' : '' }}">
            @forelse($items as $item)
                <tr class="grid-session-{{ $item->session }}">
                    @if($loop->first)
                    <th scope="rowgroup" rowspan="{{ $items->count() }}" class="grid-date">{{ $date->format('d/m/Y') }}@if($date->isToday())<span class="schedule-secondary text-primary">Hôm nay</span>@endif @if($canCreate)<button data-keep-label type="button" class="schedule-edit add-slot no-print d-block mx-auto" data-date="{{ $date->toDateString() }}" data-bs-toggle="modal" data-bs-target="#scheduleModal" aria-label="Thêm lịch ngày {{ $date->format('d/m') }}"><i class="bi bi-plus-lg me-1"></i>Thêm lịch</button>@endif</th>
                    <th scope="rowgroup" rowspan="{{ $items->count() }}" class="grid-day">{{ ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$day] }}</th>
                    @endif
                    <td class="grid-time">@if($canDelete)<label class="schedule-row-select no-print"><input type="checkbox" class="form-check-input schedule-select" name="ids[]" value="{{ $item->id }}" form="scheduleBulkForm" aria-label="Chọn lịch {{ $item->content }} ngày {{ $date->format('d/m/Y') }}"><span>Chọn</span></label>@endif<strong>{{ $item->start_time ? substr($item->start_time,0,5).' – '.substr($item->end_time,0,5) : 'Chưa đặt giờ' }}</strong><span class="schedule-secondary">{{ $item->period_count ?? ($item->end_period - $item->start_period + 1) }} tiết @if($item->period_minutes)· {{ $item->period_minutes }} phút/tiết @endif</span></td>
                    <td>@if($item->languageClass)<strong>{{ $item->languageClass->code }}</strong><span class="schedule-secondary">{{ $item->languageClass->name }}</span>@else<strong>{{ $item->class_name }}</strong>@endif</td>
                    <td>{{ $item->content }}</td><td>{{ $item->room }}</td><td>{{ $item->teacher_user_id ? $item->teacher?->name : $item->external_teacher_name }}</td>
                    <td class="grid-notes"><div>{{ $item->notes }}</div>
                    @if($canUpdate || $canDelete)<div class="grid-actions no-print">@if($canUpdate)<button data-keep-label type="button" class="schedule-edit edit-schedule" title="Sửa lịch" data-bs-toggle="modal" data-bs-target="#scheduleModal" data-schedule="{{ json_encode($item->only(['id','session','language_class_id','class_name','teacher_user_id','external_teacher_name','content','room','notes']) + ['teacher_type' => $item->teacher_user_id ? 'account' : 'external', 'period_count' => $item->period_count ?? ($item->end_period - $item->start_period + 1), 'period_minutes' => $item->period_minutes ?? 45, 'start_time' => $item->start_time ? substr($item->start_time,0,5) : '07:00', 'end_time' => $item->end_time ? substr($item->end_time,0,5) : '', 'teaching_date' => $item->teaching_date->toDateString(), 'url' => route('teaching-schedules.update',$item)]) }}"><i class="bi bi-pencil-square"></i><span>Sửa</span></button>@endif @if($canDelete)<form class="d-inline" method="POST" action="{{ route('teaching-schedules.destroy',$item) }}">@csrf @method('DELETE')<button data-keep-label class="schedule-edit text-danger" title="Xóa lịch" data-confirm="Xóa lịch dạy này?"><i class="bi bi-trash3"></i><span>Xóa</span></button></form>@endif</div>@endif</td>
                </tr>
            @empty
                <tr><th scope="row" class="grid-date">{{ $date->format('d/m/Y') }}@if($canCreate)<button data-keep-label type="button" class="schedule-edit add-slot no-print d-block mx-auto" data-date="{{ $date->toDateString() }}" data-bs-toggle="modal" data-bs-target="#scheduleModal" aria-label="Thêm lịch ngày {{ $date->format('d/m') }}"><i class="bi bi-plus-lg me-1"></i>Thêm lịch</button>@endif</th><th scope="row" class="grid-day">{{ ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$day] }}</th><td colspan="6" class="grid-empty">Chưa có lịch dạy</td></tr>
            @endforelse
            </tbody>
        @endfor
    </table></div>
</div>
