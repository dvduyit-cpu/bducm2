@php($initialShifts = [])
@if(auth()->user()->allowed('attendance_management', 'update'))
<details class="card card-soft mb-4" @if($shifts->isEmpty()) open @endif><summary class="card-header fw-bold">Cấu hình mạng và ca chấm công</summary><div class="card-body p-4">
    <p class="text-muted">IP đang kết nối: <strong>{{ $ip }}</strong>. Nhập IP Internet của cơ quan nếu dùng host; mạng LAN nội bộ dùng IP hoặc CIDR tương ứng. Danh sách trống sẽ chặn chấm công. Không dùng tên Wi‑Fi để xác thực.</p>
    <form method="POST" action="{{ route('attendance.settings') }}" id="attendance-settings">@csrf @method('PUT')
        <div class="border rounded p-3 mb-3 bg-light">
            <h6>Dò IP mạng cơ quan</h6>
            <p class="small text-muted">Kết nối Wi-Fi hoặc LAN cơ quan trên thiết bị admin rồi bấm dò. Máy chủ lấy IP kết nối thực tế; không dò tên Wi-Fi hoặc quét thiết bị trong mạng.</p>
            <div class="d-flex flex-wrap gap-2"><button class="btn btn-outline-primary" type="button" id="attendance-detect-network" data-url="{{ route('attendance.network') }}">Dò IP kết nối</button><button class="btn btn-outline-success" type="button" id="attendance-use-network" disabled>Thêm IP vừa dò</button></div>
            <p id="attendance-network-result" class="small mt-2 mb-0" role="status" aria-live="polite"></p>
            <hr>
            <label class="form-label" for="attendance-lan-range">Thêm dải mạng LAN (CIDR)</label>
            <div class="d-flex flex-wrap gap-2"><input id="attendance-lan-range" class="form-control" style="max-width:300px" placeholder="Ví dụ 192.168.1.0/24"><button class="btn btn-outline-primary" type="button" id="attendance-add-lan">Thêm dải LAN</button></div>
            <div class="form-text">Chỉ dùng dải LAN nếu máy chủ nhận được IP LAN của người chấm. Nếu host ở Internet, hãy thêm IP Internet vừa dò. Nếu thiết bị dùng IPv6, cần khai báo IP/dải IPv6 cơ quan tương ứng. Thêm xong bấm Lưu cấu hình.</div>
        </div>
        <label class="form-label" for="networks">IP / dải mạng được phép (mỗi dòng một mục)</label><textarea id="networks" class="form-control mb-3" name="networks" rows="3" placeholder="203.0.113.20&#10;192.168.1.0/24" required>{{ old('networks', implode("\n", $networks)) }}</textarea>
        <p class="small text-muted">Mỗi ca có 2 lượt vào–ra. Ví dụ sáng 0,5 công + chiều 0,5 công = 1 ngày công. Có thể thêm ca tối; tổng thực nhận tối đa 1 công/ngày. Khung giờ trong cùng ngày.</p>
        @php($initialShifts = old('shifts', $shifts->map(fn($s) => (array)$s)->all()))
        @if(!$initialShifts) @php($initialShifts = \App\Support\AdministrativeAttendancePolicy::SHIFTS) @endif
        <div class="border rounded p-3 mb-3">
            <h6>Mẫu hành chính · 4 lượt/ngày</h6>
            <p class="small mb-2">Giờ làm việc: sáng 07:00–11:00; chiều 13:00–17:00. Check in sáng 07:00–10:59; Check out sáng 11:00–11:59; Check in chiều 12:00–13:00; Check out chiều 17:00–23:59. Mỗi buổi 0,5 công.</p>
            <p class="small text-muted">Giờ đóng nhận hết phút được chọn. Tạm đóng Check in sáng trước 11:00 và Check out chiều cuối ngày do quy định chưa nêu mốc đóng. Bạn có thể điều chỉnh bên dưới.</p>
            <button type="button" class="btn btn-outline-primary" id="attendance-office-preset">Nạp mẫu hành chính</button>
            <small class="d-block text-muted mt-2">Thay nội dung cấu hình bằng 2 ca sáng/chiều. Bấm Lưu cấu hình, rồi đồng bộ lịch để áp dụng. Lượt chấm đã ghi nhận được giữ nguyên.</small>
        </div>
        <div id="attendance-shifts">
        @foreach($initialShifts as $key=>$shift)
            <div class="row g-2 border rounded p-2 mb-3" data-shift-row>
                @if(!empty($shift['id']))<input type="hidden" name="shifts[{{ $key }}][id]" value="{{ $shift['id'] }}">@endif
                <div class="col-md-3"><label class="form-label">Tên ca</label><input class="form-control" name="shifts[{{ $key }}][name]" value="{{ $shift['name'] }}" maxlength="100" required></div>
                @foreach(['in_open'=>'Mở vào','in_close'=>'Đóng vào','out_open'=>'Mở ra','out_close'=>'Đóng ra'] as $field=>$label)<div class="col-6 col-md"><label class="form-label">{{ $label }}</label><input class="form-control" type="time" name="shifts[{{ $key }}][{{ $field }}]" value="{{ substr($shift[$field],0,5) }}" required></div>@endforeach
                <div class="col-6 col-md"><label class="form-label">Số công</label><input class="form-control" type="number" name="shifts[{{ $key }}][day_credit]" value="{{ $shift['day_credit'] }}" min="0.01" max="1" step="0.01" required></div>
                <div class="col-auto align-self-end"><button type="button" class="btn btn-outline-danger" data-remove-shift>Xóa ca</button></div>
            </div>
        @endforeach
        </div>
        <button type="button" class="btn btn-outline-primary" id="attendance-add-shift">Thêm ca</button>
        <button class="btn btn-primary">Lưu cấu hình</button>
    </form>
</div></details>
@endif
@if(auth()->user()->allowed('attendance_management', 'create'))
<details class="card card-soft mb-4"><summary class="card-header fw-bold">Đồng bộ lịch chấm công theo tháng</summary><div class="card-body p-4">
    <p>Áp dụng các ca đã lưu cho nhân sự và ngày làm việc được chọn. Đồng bộ lại sẽ thay lịch chưa chấm; giữ lịch đã có lượt chấm, không thay dữ liệu quá khứ.</p>
    <form method="POST" action="{{ route('attendance.sync') }}">@csrf
        <div class="row g-3"><div class="col-md-4"><label class="form-label" for="sync-month">Tháng cần đồng bộ</label><input class="form-control" id="sync-month" name="month" type="month" value="{{ old('month', $month->format('Y-m')) }}" required></div>
        <div class="col-md-8"><div class="form-label">Ngày làm việc</div>@foreach([1=>'T2',2=>'T3',3=>'T4',4=>'T5',5=>'T6',6=>'T7',7=>'CN'] as $value=>$label)<label class="me-3"><input type="checkbox" name="weekdays[]" value="{{ $value }}" @checked(in_array($value, old('weekdays', [1,2,3,4,5])))> {{ $label }}</label>@endforeach</div>
        <div class="col-12"><div class="form-label">Nhân sự</div><label class="d-block mb-2"><input type="checkbox" id="attendance-all-users"> Chọn tất cả</label><div class="row">@foreach($users as $user)<label class="col-md-4 mb-2"><input type="checkbox" name="user_ids[]" value="{{ $user->id }}" @checked(in_array($user->id, old('user_ids', [])))> {{ $user->name }}</label>@endforeach</div></div></div>
        <button class="btn btn-primary mt-3">Đồng bộ lịch</button>
    </form>
</div></details>
@endif
<script>
(()=>{const container=document.getElementById('attendance-shifts');let next={{ $initialShifts ? max(array_map('intval', array_keys($initialShifts))) + 1 : 0 }};
if(container){document.getElementById('attendance-add-shift').addEventListener('click',()=>{if(container.children.length>=12)return;const row=container.firstElementChild.cloneNode(true);row.querySelectorAll('input').forEach(input=>{if(input.type==='hidden'){input.remove();return;}input.name=input.name.replace(/shifts\[\d+\]/,'shifts['+next+']');if(input.type==='text')input.value='';});next++;container.appendChild(row);});
document.getElementById('attendance-office-preset').addEventListener('click',()=>{
    const preset=@json(\App\Support\AdministrativeAttendancePolicy::SHIFTS);
    while(container.children.length<2)document.getElementById('attendance-add-shift').click();
    while(container.children.length>2)container.lastElementChild.remove();
    [...container.children].forEach((row,index)=>{Object.entries(preset[index]).forEach(([field,value])=>{const input=row.querySelector('[name$="['+field+']"]');if(input)input.value=value;});});
});
container.addEventListener('click',event=>{if(event.target.closest('[data-remove-shift]')&&container.children.length>1)event.target.closest('[data-shift-row]').remove();});
}
document.getElementById('attendance-all-users')?.addEventListener('change',event=>document.querySelectorAll('[name="user_ids[]"]').forEach(input=>input.checked=event.target.checked));})();
</script>
@push('scripts')<script src="{{ asset('js/attendance-network.js') }}?v={{ filemtime(public_path('js/attendance-network.js')) }}" defer></script>@endpush
