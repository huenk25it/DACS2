@extends('layouts.workspace')
@section('workspace')
<h1>Cài đặt</h1>
<section class="card"><h2>Tài khoản và lời nhắc</h2>
<form class="stack" method="post" action="{{ route('mother.settings.save') }}">@csrf @method('PUT')
    <div class="form-grid"><label>Họ và tên<input name="name" required value="{{ old('name',auth()->user()->name) }}"></label><label>Email<input name="email" type="email" required value="{{ old('email',auth()->user()->email) }}"></label>
    <label>Giờ nhắc ghi nhật ký<input name="journal_reminder" type="time" value="{{ old('journal_reminder',substr($settings->journal_reminder ?? '',0,5)) }}"></label><label>Giờ nhắc uống nước<input name="water_reminder" type="time" value="{{ old('water_reminder',substr($settings->water_reminder ?? '',0,5)) }}"></label></div>
    <input type="hidden" name="appointment_reminder" value="0"><label class="check"><input type="checkbox" name="appointment_reminder" value="1" @checked(old('appointment_reminder',$settings->appointment_reminder ?? true))> Nhắc lịch khám</label>
    <input type="hidden" name="milestone_reminder" value="0"><label class="check"><input type="checkbox" name="milestone_reminder" value="1" @checked(old('milestone_reminder',$settings->milestone_reminder ?? true))> Báo tuần thai, tam cá nguyệt và huy hiệu</label>
    <input type="hidden" name="weight_trend_reminder" value="0"><label class="check"><input type="checkbox" name="weight_trend_reminder" value="1" @checked(old('weight_trend_reminder',$settings->weight_trend_reminder ?? true))> Báo xu hướng cân nặng cần xem lại</label>
    <label>Mật khẩu hiện tại<input name="current_password" type="password" required autocomplete="current-password"></label><button class="button">Lưu cài đặt</button>
</form></section>
@if($hasProfile)<section class="card" id="muc-tieu"><h2>Mục tiêu dinh dưỡng cá nhân</h2><p>Nhập mục tiêu theo hướng dẫn riêng của bác sĩ hoặc chuyên gia dinh dưỡng. Để trống nếu chưa có mục tiêu.</p>
<form class="stack" method="post" action="{{ route('mother.goals') }}">@csrf<div class="form-grid">
@foreach($nutrients as $nutrient)<label>{{ $nutrient->label }} ({{ $nutrient->unit }})<input type="number" name="goals[{{ $nutrient->code }}]" min=".0001" max="100000" step=".0001" value="{{ old('goals.'.$nutrient->code,$goals->get($nutrient->code)) }}"></label>@endforeach
</div><button class="button">Lưu mục tiêu</button></form></section>@endif
@if($hasProfile)
<p>Mức năng lượng tham khảo cho người 19–50 tuổi mang thai đơn dùng công thức IOM và mức bổ sung theo tam cá nguyệt của CDC. Mục tiêu nhập tay được ưu tiên. <a href="https://www.ncbi.nlm.nih.gov/books/NBK32812/">IOM</a> · <a href="https://www.cdc.gov/maternal-infant-health/pregnancy-weight/">CDC</a></p>
@endif
<section class="card" id="thong-bao"><h2>Thông báo</h2>
@forelse($notifications as $entry)<div class="list-row @if(!$entry->read_at) unread-notice @endif"><strong>{{ $entry->data['message'] }}</strong><p>{{ $entry->created_at->format('d/m/Y H:i') }}</p>@if(!empty($entry->data['path']))<a class="text-link" href="{{ url($entry->data['path']) }}">Xem chi tiết</a>@endif</div>@empty<p>Chưa có thông báo.</p>@endforelse
@if($notifications->isNotEmpty())<form method="post" action="{{ route('mother.notifications.read') }}">@csrf<button class="button outline">Đánh dấu đã đọc</button></form>@endif
{{ $notifications->links('components.pagination') }}</section>
<section class="card"><h2>Xóa tài khoản và dữ liệu</h2>
<form class="stack" method="post" action="{{ route('mother.account.delete') }}" data-confirm="Xóa vĩnh viễn tài khoản, hồ sơ và nhật ký của mẹ?">@csrf @method('DELETE')
<label>Mật khẩu hiện tại<input type="password" name="current_password" required autocomplete="current-password"></label><button class="button outline">Xóa tài khoản</button></form></section>
@endsection
