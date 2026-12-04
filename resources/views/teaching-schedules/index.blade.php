@extends('layouts.app')
@section('title', $canManage ? 'Sắp lịch dạy' : ($showAll ? 'Lịch dạy chung' : 'Lịch dạy cá nhân'))
@section('header', $canManage ? 'Sắp lịch dạy' : ($showAll ? 'Lịch dạy chung' : 'Lịch dạy cá nhân'))
@push('styles')
<link rel="stylesheet" href="{{ asset('css/teaching-schedules.css') }}?v={{ filemtime(public_path('css/teaching-schedules.css')) }}">
@endpush
@section('content')
@include('teaching-schedules.filters')
@if($viewMode === 'calendar')
@include('teaching-schedules.calendar')
@else
@include('teaching-schedules.grid')
@endif
<div class="schedule-print-signature">@include('teaching-schedules.signature')</div>
<p class="small text-muted mt-3 no-print">{{ $canManage ? 'Giáo vụ được thêm, sửa và xóa lịch dạy.' : ($personalSchedule ? 'Chỉ hiển thị lịch được phân công cho tài khoản của bạn. Bạn được xem và in lịch.' : 'Bạn có quyền xem lịch dạy.') }}</p>
@if($canManage) @include('teaching-schedules.form') @endif
@if($canPublish) @include('teaching-schedules.publish') @endif
@endsection
@if($canManage)
@push('scripts')
<script id="scheduleOldInput" type="application/json">@json($errors->any() && !old('_publication') ? old() : null)</script>
<script src="{{ asset('js/teaching-schedules.js') }}?v={{ filemtime(public_path('js/teaching-schedules.js')) }}"></script>
@endpush
@endif
