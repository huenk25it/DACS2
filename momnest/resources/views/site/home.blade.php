@extends('layouts.main')
@section('main')
<div class="landing">
    <section class="shell hero">
        <div class="hero-copy">
            <p class="eyebrow"><i data-lucide="heart"></i> NHẬT KÝ THAI KỲ THÔNG MINH</p>
            <h1>Mỗi ngày cùng mẹ,<br><em>mỗi bước cùng bé.</em></h1>
            <p>Một góc nhỏ để mẹ lắng nghe cơ thể, chăm chút từng bữa ăn và lưu lại những khoảnh khắc đáng nhớ trên hành trình đón bé.</p>
            <div class="actions">
                <a class="button" href="{{ auth()->check() ? route('workspace') : route('register') }}">Bắt đầu hành trình <i data-lucide="arrow-up-right"></i></a>
                <a class="button outline" href="#gioi-thieu">Khám phá MOMNEST <i data-lucide="arrow-down"></i></a>
            </div>
        </div>
        <div class="hero-visual"><img src="{{ asset('momnest-hero.jpg') }}" alt="Mẹ bầu nâng niu bụng trong ánh sáng dịu"><div class="photo-note"><i data-lucide="heart-handshake"></i><div><strong>Hành trình cùng mẹ</strong><span>Thấu hiểu mẹ – Đồng hành cùng bé.</span></div></div></div>
    </section>
    @if($showLibrary)
    <div class="shell"><form class="quick-search" action="{{ route('foods') }}">
        <div class="icon-tile"><i data-lucide="search"></i></div>
        <div><strong>Tra cứu nhanh thực phẩm</strong><span>Tìm hiểu khẩu phần, dinh dưỡng và lưu ý chế biến.</span></div>
        <label class="sr-only" for="quick-q">Tên thực phẩm</label><input id="quick-q" name="q" maxlength="100" placeholder="Ví dụ: cá hồi, trứng, sữa chua…">
        <button class="button">Tìm kiếm <i data-lucide="arrow-right"></i></button>
    </form></div>
    @endif
    <section id="gioi-thieu" class="shell section">
        <div class="section-head"><div><p class="eyebrow">ĐỒNG HÀNH CÙNG MẸ</p><h2>Chăm sóc mẹ, từ những điều nhỏ.</h2></div><p>Momnest tập hợp các công cụ ghi chép và kiến thức tham khảo để mẹ chủ động theo dõi hành trình của mình.</p></div>
        <div class="cards">
            @foreach([
                ['calendar-heart','Theo dõi thai kỳ','Xem tuần thai, ngày dự sinh và quá trình thay đổi cân nặng.','hanh-trinh'],
                ['utensils','Nhật ký dinh dưỡng','Ghi bữa ăn và lượng nước theo từng ngày.','dinh-duong'],
                ['search','Tra cứu thực phẩm','Tìm thông tin khẩu phần, thành phần và lưu ý an toàn.','foods'],
                ['sparkles','Gợi ý thực đơn','Khám phá món ăn phù hợp với thông tin mẹ đã khai báo.','register'],
                ['footprints','Theo dõi cử động thai','Ghi và xem lại các phiên mẹ quan sát cử động của bé.','register'],
                ['camera','Hành trình kỷ niệm','Lưu những dấu mốc và lời nhắn riêng cho bé.','register'],
            ] as [$icon,$title,$copy,$target])
                <a class="card feature" href="{{ in_array($target, ['hanh-trinh','dinh-duong']) ? '#'.$target : ($target === 'register' && auth()->check() ? route('workspace') : route($target)) }}"><span class="icon-tile"><i data-lucide="{{ $icon }}"></i></span><i class="feature-arrow" data-lucide="arrow-up-right"></i><h3>{{ $title }}</h3><p>{{ $copy }}</p></a>
            @endforeach
        </div>
    </section>
    <section id="hanh-trinh" class="journey section">
        <div class="shell">
            <div class="section-head"><div><p class="eyebrow">HÀNH TRÌNH 40 TUẦN</p><h2>Ba chặng đường đón bé</h2></div><a class="text-link" href="{{ route('pregnancy.week',4) }}">Khám phá từng tuần <i data-lucide="arrow-right"></i></a></div>
            <div class="cards">
                @foreach([['Tuần 0–13','Tam cá nguyệt đầu','Làm quen với hành trình mới và thiết lập hồ sơ.'],['Tuần 14–27','Tam cá nguyệt giữa','Theo dõi lịch khám, bữa ăn và những thay đổi của mẹ.'],['Từ tuần 28','Tam cá nguyệt cuối','Ghi cử động của bé và chuẩn bị đồ dùng đi sinh.']] as [$weeks,$label,$description])
                    <article class="card stage"><span class="pill">{{ $weeks }}</span><h3>{{ $label }}</h3><p>{{ $description }}</p></article>
                @endforeach
            </div>
        </div>
    </section>
    <section id="dinh-duong" class="shell section">
        <div class="section-head"><div><p class="eyebrow">DINH DƯỠNG</p><h2>Khám phá kho thực phẩm</h2></div><a class="text-link" href="{{ route('foods') }}">Xem tất cả <i data-lucide="arrow-right"></i></a></div>
        @if($showLibrary)
            <div class="cards">@each('site.food-card', $foods, 'food', 'site.empty-food')</div>
        @endif
    </section>
    <section class="shell section">
        <div class="section-head"><div><p class="eyebrow">KIẾN THỨC</p><h2>Đọc cùng Momnest</h2></div><a class="text-link" href="{{ route('articles') }}">Xem bài viết <i data-lucide="arrow-right"></i></a></div>
        @if($showLibrary)
            <div class="cards">@forelse($articles as $article)<a class="card" href="{{ route('article', $article->id) }}"><span class="icon-tile"><i data-lucide="book-open"></i></span><h3>{{ $article->title }}</h3><p>{{ $article->category }}</p></a>@empty<p>Chưa có bài viết đã xuất bản.</p>@endforelse</div>
        @endif
    </section>
    <section class="shell section final-section">
        <div><h2>Bắt đầu cùng Momnest</h2><ol><li>Tạo tài khoản.</li><li>Thiết lập hồ sơ thai kỳ.</li><li>Ghi nhật ký mỗi ngày.</li><li>Xem lại hành trình cùng bé.</li></ol></div>
        <div><h2>Câu hỏi thường gặp</h2>
            <details class="faq"><summary>Làm thế nào để tra cứu thực phẩm và bài viết?</summary><p>Đăng nhập rồi chọn Tra cứu thực phẩm hoặc Kiến thức trong thanh điều hướng.</p></details>
            <details class="faq"><summary>Ai có thể xem nhật ký của mẹ?</summary><p>Nhật ký và ảnh riêng tư chỉ hiển thị cho tài khoản đã lưu chúng.</p></details>
            <details class="faq"><summary>Momnest có đưa ra chẩn đoán không?</summary><p>Momnest hỗ trợ ghi chép và cung cấp thông tin tham khảo. Hãy trao đổi với nhân viên y tế để được tư vấn phù hợp.</p></details>
        </div>
    </section>
    <div class="shell"><section class="end-cta"><h2>Bắt đầu hành trình cùng bé.</h2><a class="button" href="{{ auth()->check() ? route('workspace') : route('register') }}">Mở nhật ký Momnest <i data-lucide="arrow-up-right"></i></a></section></div>
</div>
@endsection
