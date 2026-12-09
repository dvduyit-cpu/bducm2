<div class="row g-3 mb-4">
    @foreach(['total'=>'Hồ sơ tiếp nhận', 'consulted'=>'Hồ sơ đã tư vấn', 'registered'=>'Đã đăng ký', 'converted'=>'Đã có hồ sơ học viên'] as $key=>$label)
        <div class="col-6 col-xl-3"><div class="card card-soft h-100"><div class="card-body"><div class="small text-muted">{{$label}}</div><strong class="fs-3">{{number_format($summary[$key])}}</strong></div></div></div>
    @endforeach
</div>
<div class="small text-muted mb-3">Thống kê theo ngày tiếp nhận và khóa học đang lọc{{request()->routeIs('language-leads.index')?' cùng điều kiện tìm kiếm, trạng thái':''}}. Mỗi hồ sơ đã tư vấn được tính một lần; chỉ tiêu giới thiệu giữ theo người gửi đầu tiên cho cùng SĐT và khóa/lớp.</div>
