<form class="schedule-toolbar schedule-filter-grid p-3 mb-4 no-print" method="GET" action="{{ route($indexRoute) }}">
    <input type="hidden" name="view" value="{{ $viewMode }}">
    @if(!$canManage)<label class="schedule-all-toggle"><input type="checkbox" class="form-check-input m-0" name="all" value="1" @checked($showAll) onchange="this.form.requestSubmit()"><span>Xem tất cả lịch dạy</span><small>{{ $showAll ? 'Đang xem lịch chung · Chỉ được xem' : 'Mặc định chỉ xem lịch cá nhân' }}</small></label>@endif
    @if($viewMode === 'calendar')<div><label class="form-label" for="month">Tháng hiển thị</label><input type="month" name="month" id="month" class="form-control" value="{{ $current->format('Y-m') }}"></div>@else<div><label class="form-label" for="week">Chọn ngày trong tuần</label><input type="date" id="week" name="week" class="form-control" value="{{ $start->toDateString() }}" required></div>@endif
    @if(!$personalSchedule)
    <div><label class="form-label" for="teacherNameFilter">Tìm tên giáo viên</label><input type="search" name="teacher_name" id="teacherNameFilter" class="form-control" maxlength="255" value="{{ request('teacher_name') }}" placeholder="Nhập tên giáo viên để lọc"></div>
    <div><label class="form-label" for="teacherFilter">Giáo viên trung tâm</label><select id="teacherFilter" name="teacher" class="form-select"><option value="">Tất cả giáo viên</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}" @selected(request('teacher') == $teacher->id)>{{ $teacher->name }}</option>@endforeach</select></div>
    @else
    <div class="personal-filter-name"><label class="form-label">Lịch giảng dạy của tôi</label><div class="schedule-summary">{{ auth()->user()->name }}</div></div>
    @endif
    @include('teaching-schedules.navigation')
</form>
