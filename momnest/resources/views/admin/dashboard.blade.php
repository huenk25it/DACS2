@extends('layouts.workspace')
@section('workspace')
<h1>Tổng quan quản trị</h1>
<div class="dashboard-grid">@foreach($stats as $label=>$value)<article class="card metric"><span>{{ $label }}</span><strong>{{ number_format($value,0,',','.') }}</strong></article>@endforeach</div>
<section class="card"><h2>Thông báo hệ thống</h2><form class="stack" action="{{ route('admin.broadcast') }}" method="post" data-confirm="Gửi thông báo này tới các tài khoản mẹ bầu đang hoạt động?">@csrf<label>Nội dung<textarea name="message" maxlength="500" required></textarea></label><button class="button">Gửi thông báo</button></form></section>
@endsection
