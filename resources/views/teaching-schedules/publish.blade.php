<div class="modal fade" id="publishScheduleModal" tabindex="-1" aria-labelledby="publishScheduleTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content rounded-4">
<form method="POST" action="{{ route('teaching-schedules.publish') }}" data-confirm="Phát hành lịch dạy và gửi PDF đến các email đã nhập?">@csrf
    <input type="hidden" name="_publication" value="1">
    @foreach(['week'=>$start->toDateString(),'month'=>$current->format('Y-m'),'view'=>$viewMode,'teacher'=>request('teacher'),'teacher_name'=>request('teacher_name')] as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
    <div class="modal-header"><h2 class="modal-title fs-5" id="publishScheduleTitle">Phát hành lịch dạy qua email</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button></div>
    <div class="modal-body">
        @if(old('_publication') && $errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="schedule-summary mb-3"><i class="bi bi-file-earmark-pdf me-2"></i>PDF đính kèm: {{ $viewMode === 'calendar' ? 'Tháng '.$current->format('m/Y') : $start->format('d/m/Y').' – '.$start->copy()->addDays(6)->format('d/m/Y') }}<br><small>Bản PDF dạng bảng giống bản in, đen trắng và có chỗ ký Phó giám đốc. Nội dung theo bộ lọc hiện tại.</small></div>
        <label class="form-label fw-semibold" for="scheduleRecipients">Email người nhận</label><textarea id="scheduleRecipients" name="recipients" class="form-control" rows="3" maxlength="10000" required placeholder="teacher1@example.com; teacher2@example.com">{{ old('recipients') }}</textarea><small class="text-muted">Tối đa 50 địa chỉ; phân cách bằng dấu phẩy, chấm phẩy hoặc xuống dòng. Danh sách người nhận được ẩn khi gửi.</small>
        <div class="d-flex align-items-center justify-content-between mt-4 mb-2"><strong>Nội dung email</strong><a data-keep-label data-no-loading href="{{ route('teaching-schedules.pdf', request()->only(['week','month','view','teacher','teacher_name'])) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Xem PDF trước khi gửi</a></div>
        <div class="p-3 border rounded-3 bg-white" style="font-size:13px;line-height:1.7">
            @include('emails.teaching-schedule-body')
        </div>
    </div>
    <div class="modal-footer"><button data-keep-label type="button" class="btn btn-light" data-bs-dismiss="modal">Đóng</button><button data-keep-label type="submit" class="btn btn-success"><i class="bi bi-send me-2"></i>Gửi lịch kèm PDF</button></div>
</form></div></div></div>
@if(old('_publication') && $errors->any())
@push('scripts')<script>document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal(document.getElementById('publishScheduleModal')).show());</script>@endpush
@endif
