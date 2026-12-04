<div class="card card-soft mb-4"><div class="card-header"><h5>Lịch chấm công tháng {{ $month->format('m/Y') }}</h5></div>
<div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Ngày</th><th>Ca</th><th>Khung Check in</th><th>Khung Check out</th><th>Đã Check in</th><th>Đã Check out</th><th>Trạng thái</th><th>Công</th></tr></thead>
    <tbody>
    @forelse($schedules as $schedule)
        @php($marks = $punches->get($schedule->id, collect())->keyBy('kind'))
        @php($complete = $marks->has('in') && $marks->has('out'))
        <tr @class(['table-primary' => $schedule->work_date === now()->toDateString()])>
            <td class="text-nowrap">{{ \Carbon\Carbon::parse($schedule->work_date)->format('d/m/Y') }}</td>
            <td>{{ $schedule->name }}</td>
            <td class="text-nowrap">{{ substr($schedule->in_open,0,5) }}–{{ substr($schedule->in_close,0,5) }}</td>
            <td class="text-nowrap">{{ substr($schedule->out_open,0,5) }}–{{ substr($schedule->out_close,0,5) }}</td>
            @foreach(['in','out'] as $kind)<td class="text-nowrap {{ $marks->has($kind) ? 'text-success' : 'text-muted' }}">{{ $marks->has($kind) ? \Carbon\Carbon::parse($marks[$kind]->punched_at)->format('H:i:s') : '—' }}</td>@endforeach
            <td><span class="badge {{ $complete ? 'bg-success' : ($marks->isNotEmpty() ? 'bg-warning text-dark' : 'bg-secondary') }}">{{ $complete ? 'Đủ lượt' : ($marks->isNotEmpty() ? 'Thiếu lượt' : 'Chưa chấm') }}</span></td>
            <td>{{ number_format($complete ? $schedule->day_credit : 0, 2) }}</td>
        </tr>
    @empty <tr><td colspan="8" class="text-center text-muted p-4">Chưa có lịch trong tháng này. Nhờ admin đồng bộ lịch chấm công.</td></tr> @endforelse
    </tbody>
</table></div><div class="card-footer small text-muted">Công hiển thị theo từng ca; tổng ngày công ở trên được giới hạn tối đa 1 công/ngày.</div></div>
