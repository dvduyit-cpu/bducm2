<div class="repeat-times-panel mb-3">
    <div class="fw-semibold mb-1"><i class="bi bi-clock-history me-2"></i>Khung giờ cho từng thứ</div>
    <p class="small text-muted mb-3">Mặc định dùng giờ ở trên. Bật “Giờ riêng” cho ngày khác giờ, ví dụ thứ 3 và 5 học 18:00–20:15, thứ 4 học 17:00–18:30.</p>
    @foreach([1=>'Thứ 2',2=>'Thứ 3',3=>'Thứ 4',4=>'Thứ 5',5=>'Thứ 6',6=>'Thứ 7',7=>'Chủ nhật'] as $iso => $label)
    <div class="repeat-time-row" data-iso="{{ $iso }}" hidden>
        <div class="repeat-time-day"><strong>{{ $label }}</strong><label class="form-check form-switch mb-0 mt-2"><input class="form-check-input repeat-custom" type="checkbox" id="repeat_custom_{{ $iso }}" data-iso="{{ $iso }}">Giờ riêng</label></div>
        <div class="repeat-time-fields">
            <div><label for="repeat_start_{{ $iso }}" class="form-label small">Bắt đầu (24h)</label><input id="repeat_start_{{ $iso }}" class="form-control repeat-clock" name="repeat_times[{{ $iso }}][start_time]" type="text" inputmode="numeric" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="18:00" maxlength="5" disabled></div>
            <div><label for="repeat_end_{{ $iso }}" class="form-label small">Kết thúc (24h)</label><input id="repeat_end_{{ $iso }}" class="form-control repeat-clock" name="repeat_times[{{ $iso }}][end_time]" type="text" inputmode="numeric" pattern="([01][0-9]|2[0-3]):[0-5][0-9]" placeholder="20:15" maxlength="5" disabled></div>
            <div><label for="repeat_session_{{ $iso }}" class="form-label small">Buổi</label><select id="repeat_session_{{ $iso }}" class="form-select repeat-session" name="repeat_times[{{ $iso }}][session]" disabled>@foreach($sessions as $key => $definition)<option value="{{ $key }}">{{ $definition['label'] }}</option>@endforeach</select></div>
            <div class="repeat-time-result" id="repeat_result_{{ $iso }}" role="status"></div>
        </div>
    </div>
    @endforeach
    <div class="small text-muted" id="repeatTimesHint">Chọn các thứ ở trên để xem và điều chỉnh giờ từng ngày.</div>
</div>
