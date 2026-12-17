@extends('layouts.workspace')
@section('workspace')
<section class="welcome"><p class="eyebrow"><i data-lucide="heart"></i> HÀNH TRÌNH CÙNG MẸ</p><h1>Chào mẹ {{ auth()->user()->name }}!</h1><p>Mẹ và {{ $profile->nickname ?: 'bé' }} đang ở tuần {{ $progress['week'] }} ngày {{ $progress['day'] }}.</p></section>
<section class="card"><h2>Hành trình của bé</h2>
<div class="facts"><div><dt>Tam cá nguyệt</dt><dd>{{ $progress['trimester'] }}</dd></div><div><dt>Ngày dự sinh</dt><dd>{{ $progress['due']->format('d/m/Y') }}</dd></div><div><dt>{{ $progress['remaining'] < 0 ? 'Đã qua ngày dự sinh' : 'Còn đến ngày dự sinh' }}</dt><dd>{{ abs($progress['remaining']) }} ngày</dd></div><div><dt>BMI trước thai kỳ</dt><dd>{{ $progress['bmi'] }}</dd></div></div>
<progress value="{{ $progress['progress'] }}" max="100" aria-label="Tiến độ thai kỳ"></progress>
<div class="week-summary"><span class="icon-tile"><i data-lucide="sprout"></i></span><div><h3>{{ $weekGuide['title'] }}</h3><p>{{ $weekGuide['description'] }}</p><a class="text-link" href="{{ route('pregnancy.week',$weekGuide['week']) }}">Tìm hiểu tuần {{ $weekGuide['week'] }} <i data-lucide="arrow-right"></i></a></div></div>
</section>
<section class="card"><div class="row between"><h2>Dinh dưỡng hôm nay</h2><a href="{{ route('mother.settings') }}#muc-tieu">Chỉnh mục tiêu</a></div>
<div class="dashboard-grid">
@foreach(['calories','protein','iron','calcium','folate','dha','carbs','fat','vitamin_d','vitamin_c','fiber'] as $code)
    @if($nutrients->has($code))
        @php($goal = $goals->get($code))
        @php($amount = $totals->get($code))
        <article class="metric"><span>{{ $nutrients[$code]->label }}</span><strong>{{ $amount === null ? 'Chưa ghi' : round($amount,2).' '.$nutrients[$code]->unit }}</strong>
        @if($goal)<small>Mục tiêu {{ $goal + 0 }} {{ $nutrients[$code]->unit }}</small><progress value="{{ min($amount ?? 0,$goal) }}" max="{{ $goal }}" aria-label="{{ $nutrients[$code]->label }}"></progress>@else<small>Chưa đặt mục tiêu</small>@endif</article>
    @endif
@endforeach
</div></section>
<div class="two-up">
<section class="card"><h2><i data-lucide="droplets"></i> Nước uống hôm nay</h2><p><strong data-water-total>{{ $water }}</strong> ml @if($goals->has('water')) / {{ $goals['water'] + 0 }} ml @endif</p>
@if($goals->has('water'))<progress data-water-progress value="{{ min($water,$goals['water']) }}" max="{{ $goals['water'] }}" aria-label="Tiến độ nước uống"></progress>@endif
<form class="actions" method="post" action="{{ route('mother.journal.store','water') }}" data-water-form>@csrf
@foreach([100,250,500] as $ml)<button class="button outline small" name="ml" value="{{ $ml }}">+{{ $ml }} ml</button>@endforeach
</form><small data-water-status role="status"></small><a href="{{ route('mother.journal','water') }}">Nhập lượng khác và xem lịch sử</a></section>
<section class="card"><h2><i data-lucide="flame"></i> Thành tích</h2><p><strong>{{ $streak['current'] }} ngày</strong> liên tiếp</p><p>Dài nhất {{ $streak['longest'] }} ngày · Tổng {{ $streak['total'] }} ngày có nhật ký</p>
<div class="actions">@foreach($badges as $badge)<span class="pill">{{ $badge }}</span>@endforeach</div></section>
</div>
<section class="card"><div class="row between"><h2>Xu hướng cân nặng</h2><a href="{{ route('mother.journal','weights') }}">Ghi cân nặng</a></div>
@include('mother.weight-chart',['series'=>$measurements,'baseline'=>$profile->starting_kg,'reference'=>$range])
</section>
<section class="card"><div class="row between"><h2>Gợi ý dành cho mẹ</h2><a href="{{ route('mother.suggestions') }}">Xem gợi ý</a></div>@include('mother.suggestion-items')</section>
<section class="card"><h2>Lịch trình sắp tới</h2>@forelse($appointments as $appointment)<p>{{ \Carbon\Carbon::parse($appointment->recorded_at)->format('d/m H:i') }} · {{ $appointment->title }}</p>@empty<p>Chưa có lịch khám sắp tới.</p>@endforelse<a href="{{ route('mother.journal','appointments') }}">Quản lý lịch khám</a></section>
<section class="card"><h2>Nhật ký nhanh</h2><div class="actions">
@foreach(['meals'=>'Thêm bữa ăn','weights'=>'Thêm cân nặng','moods'=>'Ghi cảm xúc','symptoms'=>'Ghi triệu chứng'] as $key=>$label)<a class="button outline small" href="{{ route('mother.journal',$key) }}">{{ $label }}</a>@endforeach
<a class="button outline small" href="{{ route('mother.kicks') }}">Đếm cử động thai</a></div></section>
@endsection
