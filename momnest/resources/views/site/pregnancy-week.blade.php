@extends('layouts.main')
@section('title','Tuần '.$guide['week'].' · Hành trình thai kỳ · Momnest')
@section('main')
<section class="shell narrow section">
    <p class="eyebrow"><i data-lucide="calendar-heart"></i> HÀNH TRÌNH THAI KỲ</p>
    <h1>Tuần {{ $guide['week'] }} của thai kỳ</h1>
    <article class="card week-card">
        <span class="icon-tile"><i data-lucide="sprout"></i></span>
        <h2>{{ $guide['title'] }}</h2><p>{{ $guide['description'] }}</p>
        <p class="hint">Các mốc là thông tin tham khảo. Lịch khám và kết quả siêu âm giúp theo dõi sự phát triển của từng bé.</p>
        <a class="text-link" href="{{ $guide['source'] }}">Đọc nguồn NHS <i data-lucide="arrow-up-right"></i></a>
    </article>
    <nav class="row between week-nav" aria-label="Chuyển tuần thai">
        @if($guide['week'] > 0)<a class="button outline" href="{{ route('pregnancy.week',$guide['week']-1) }}"><i data-lucide="arrow-left"></i> Tuần trước</a>@else <span></span> @endif
        @if($guide['week'] < 41)<a class="button outline" href="{{ route('pregnancy.week',$guide['week']+1) }}">Tuần kế tiếp <i data-lucide="arrow-right"></i></a>@endif
    </nav>
    <nav class="week-grid" aria-label="Chọn tuần thai">
        @foreach(range(0,41) as $number)
            <a href="{{ route('pregnancy.week',$number) }}" aria-label="Tuần {{ $number }}" @if($number === $guide['week']) aria-current="page" @endif>{{ $number }}</a>
        @endforeach
    </nav>
</section>
@endsection
