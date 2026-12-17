@extends('layouts.main')
@section('main')
@php($title = ['login'=>'Chào mẹ trở lại','register'=>'Bắt đầu hành trình','forgot'=>'Khôi phục mật khẩu','reset'=>'Đặt mật khẩu mới'][$mode])
<div class="shell auth-layout">
    <div class="auth-visual"><img src="{{ asset('momnest-hero.jpg') }}" alt=""><p>Thấu hiểu mẹ.<br>Đồng hành cùng bé.</p></div>
    <div class="auth-form">
        <p class="eyebrow">MOMNEST</p><h1>{{ $title }}</h1>
        <form class="stack" method="post" action="{{ route(['login'=>'login','register'=>'register','forgot'=>'password.email','reset'=>'password.update'][$mode]) }}">
            @csrf
            @if($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
            @if($mode === 'register')<label>Họ và tên<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>@endif
            <label>Email<input name="email" type="email" value="{{ old('email',request('email')) }}" required autocomplete="email"></label>
            @if($mode !== 'forgot')
                <label>Mật khẩu<div class="input-action"><input name="password" type="password" required autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}"><button type="button" class="plain" data-reveal aria-label="Hiện hoặc ẩn mật khẩu"><i data-lucide="eye"></i></button></div></label>
            @endif
            @if(in_array($mode,['register','reset']))
                <small>Mật khẩu tối thiểu 12 ký tự.</small>
                <label>Xác nhận mật khẩu<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
            @endif
            @if($mode === 'register')<label class="check"><input type="checkbox" name="terms" value="1" required><span>Tôi đồng ý với <a href="{{ route('terms') }}">điều khoản</a> và <a href="{{ route('privacy') }}">chính sách bảo mật</a>.</span></label>@endif
            @if($mode === 'login')<div class="row between"><label class="check"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label><a href="{{ route('password.request') }}">Quên mật khẩu?</a></div>@endif
            <button class="button">{{ ['login'=>'Đăng nhập','register'=>'Tạo tài khoản','forgot'=>'Gửi hướng dẫn','reset'=>'Lưu mật khẩu'][$mode] }} <i data-lucide="arrow-right"></i></button>
            @if($mode === 'login')<p>Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>@else<p><a href="{{ route('login') }}">Về trang đăng nhập</a></p>@endif
        </form>
    </div>
</div>
@endsection
