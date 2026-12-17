@extends('layouts.main')
@section('body-class', 'workspace')
@section('main')
<div class="shell app-layout">
    <details class="sidebar" data-workspace-nav open>
        <summary><i data-lucide="layout-grid"></i> Điều hướng cá nhân <i class="sidebar-chevron" data-lucide="chevron-down"></i></summary>
        <nav aria-label="Không gian cá nhân">
        @if(auth()->user()->role === 'admin')
            <a href="{{ route('admin.dashboard') }}"><i data-lucide="layout-dashboard"></i> Tổng quan quản trị</a>
            @foreach(['users'=>'Tài khoản','foods'=>'Thực phẩm và món ăn','categories'=>'Danh mục','menus'=>'Thực đơn mẫu','warnings'=>'Cảnh báo an toàn','articles'=>'Bài viết','sources'=>'Nguồn tham khảo','audit'=>'Nhật ký quản trị'] as $key=>$label)
                <a href="{{ route('admin.resource', $key) }}"><i data-lucide="folder-cog"></i> {{ $label }}</a>
            @endforeach
        @else
            <a href="{{ route('mother.dashboard') }}"><i data-lucide="layout-dashboard"></i> Tổng quan</a>
            <a href="{{ route('mother.profile') }}"><i data-lucide="heart-handshake"></i> Hồ sơ thai kỳ</a>
            @foreach(\App\Http\Controllers\Mother\JournalController::SECTIONS as $key=>[$table,$label])
                <a href="{{ route('mother.journal', $key) }}"><i data-lucide="{{ ['meals'=>'utensils','water'=>'droplets','weights'=>'scale','moods'=>'smile','symptoms'=>'heart-pulse','appointments'=>'calendar','memories'=>'camera','checklist'=>'list-checks'][$key] }}"></i> {{ $label }}</a>
            @endforeach
            <a href="{{ route('foods') }}"><i data-lucide="search"></i> Tra cứu thực phẩm</a>
            <a href="{{ route('mother.food.activity') }}"><i data-lucide="bookmark"></i> Món đã lưu và lịch sử</a>
            <a href="{{ route('mother.suggestions') }}"><i data-lucide="sparkles"></i> Gợi ý thực đơn</a>
            <a href="{{ route('mother.analytics') }}"><i data-lucide="chart-no-axes-combined"></i> Phân tích và thống kê</a>
            <a href="{{ route('mother.kicks') }}"><i data-lucide="footprints"></i> Đếm cử động thai</a>
            <a href="{{ route('mother.settings') }}"><i data-lucide="settings"></i> Cài đặt và thông báo</a>
        @endif
        </nav>
    </details>
    <section class="app-main">
        <div class="app-top"><span><i data-lucide="calendar-days"></i> {{ now()->format('d/m/Y') }}</span><div class="actions">
            @if(auth()->user()->role === 'mother')
                @php($unreadCount = auth()->user()->unreadNotifications()->count())
                <a class="bell-link" href="{{ route('mother.settings') }}#thong-bao" aria-label="{{ $unreadCount }} thông báo chưa đọc"><i data-lucide="bell"></i>@if($unreadCount)<span>{{ min(99,$unreadCount) }}</span>@endif</a>
            @endif
            <a href="{{ auth()->user()->role === 'mother' ? route('mother.settings') : route('admin.dashboard') }}"><span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>{{ auth()->user()->name }}</a>
        </div></div>
        @yield('workspace')
    </section>
</div>
@endsection
