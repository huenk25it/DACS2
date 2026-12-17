<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'MOMNEST · Hành trình cùng mẹ')</title>
    <link rel="stylesheet" href="{{ asset('momnest.css') }}">
    <script defer src="{{ asset('momnest.js') }}"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/lucide@0.468.0/dist/umd/lucide.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/sweetalert2@11.17.2/dist/sweetalert2.all.min.js"></script>
    @if(file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body class="@yield('body-class')">
    <a class="skip" href="#content">Đến nội dung chính</a>
    <header class="top">
        <div class="shell top-inner">
            <a href="{{ route('home') }}" class="brand"><span class="brand-mark"><i data-lucide="heart-handshake"></i></span> Momnest<span class="brand-dot">.</span></a>
            <details class="site-nav">
                <summary aria-label="Mở menu"><i data-lucide="menu"></i></summary>
                <nav aria-label="Điều hướng chính">
                    <a href="{{ route('home') }}">Trang chủ</a>
                    <a href="{{ route('home') }}#hanh-trinh">Hành trình thai kỳ</a>
                    <a href="{{ route('home') }}#dinh-duong">Dinh dưỡng</a>
                    <a href="{{ route('foods') }}">Tra cứu thực phẩm</a>
                    <a href="{{ route('articles') }}">Kiến thức</a>
                    <a href="{{ route('home') }}#gioi-thieu">Giới thiệu</a>
                </nav>
            </details>
            <div class="account">
                @auth
                    <a class="button small" href="{{ route('workspace') }}">Không gian của tôi</a>
                    <form action="{{ route('logout') }}" method="post">@csrf <button class="plain" aria-label="Đăng xuất"><i data-lucide="log-out"></i></button></form>
                @else
                    <a class="login" href="{{ route('login') }}">Đăng nhập</a>
                    <a class="button small" href="{{ route('register') }}">Đăng ký <i data-lucide="arrow-up-right"></i></a>
                @endauth
            </div>
        </div>
    </header>
    <main id="content">
        @if(session('status') || $errors->any())
            <div class="shell alerts" role="status">
                @if(session('status')) <div class="notice">{{ session('status') }}</div> @endif
                @if($errors->any())
                    <div class="notice danger">
                        <strong>Vui lòng kiểm tra thông tin.</strong>
                        <ul>@foreach($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>
        @endif
        @yield('main')
    </main>
    <footer>
        <div class="shell footer-grid">
            <div><a href="{{ route('home') }}" class="brand"><span class="brand-mark"><i data-lucide="heart-handshake"></i></span> Momnest<span class="brand-dot">.</span></a><p>Thấu hiểu mẹ – Đồng hành cùng bé.</p></div>
            <div><strong>Khám phá</strong><a href="{{ route('home') }}#gioi-thieu">Giới thiệu</a><a href="{{ route('articles') }}">Kiến thức và nguồn tham khảo</a><a href="mailto:momnest@example.test">Liên hệ</a></div>
            <div><strong>Thông tin</strong><a href="{{ route('privacy') }}">Chính sách bảo mật</a><a href="{{ route('terms') }}">Điều khoản sử dụng</a></div>
        </div>
        <div class="shell medical">MOMNEST là nền tảng hỗ trợ ghi chép, theo dõi và cung cấp thông tin tham khảo trong thai kỳ. Nội dung trên website không thay thế việc thăm khám, chẩn đoán, điều trị hoặc tư vấn của nhân viên y tế. Hãy liên hệ cơ sở y tế khi có dấu hiệu bất thường.</div>
    </footer>
</body>
</html>
