@extends('layouts.workspace')
@section('workspace')
<h1>Đếm cử động thai</h1>
<div class="notice danger"><strong>Nếu bé cử động ít hơn hoặc khác với bình thường, hãy liên hệ ngay cơ sở sản khoa, kể cả khi phiên đếm đang mở.</strong> <a href="https://www.nhs.uk/pregnancy/keeping-well/your-babys-movements/">Hướng dẫn NHS</a></div>
<section class="card"><h2>Phiên theo dõi</h2>
@if($open)
    <p class="kick-number">{{ $open->movements }}</p><p data-clock="{{ \Carbon\Carbon::parse($open->started_at)->toIso8601String() }}">Đang tính thời gian</p>
    <form method="post" class="stack" action="{{ route('mother.kicks.update') }}">@csrf
        <div class="actions"><button class="button" name="action" value="tap">+ Ghi một cử động</button><button class="button outline" name="action" value="undo">Hoàn tác</button></div>
        <label>Cảm nhận của mẹ<textarea name="notes" maxlength="1000"></textarea></label>
        <button class="button outline" name="action" value="finish">Kết thúc phiên</button>
    </form>
@elseif($allowed)
    <form method="post" action="{{ route('mother.kicks.update') }}">@csrf<button class="button" name="action" value="start">Bắt đầu phiên</button></form>
@else <p>Công cụ ghi phiên mở từ tuần 28. Nếu có hướng dẫn riêng của bác sĩ, mẹ có thể bật theo dõi sớm trong hồ sơ.</p> @endif
</section>
<section class="card"><h2>Lịch sử cử động</h2>
@php($completed = $sessions->getCollection()->whereNotNull('ended_at')->reverse()->values())
@if($completed->isNotEmpty())
    @php($chart = ['type'=>'bar','data'=>['labels'=>$completed->map(fn($item)=>\Carbon\Carbon::parse($item->started_at)->format('d/m H:i'))->all(),'datasets'=>[['label'=>'Cử động đã ghi','data'=>$completed->pluck('movements')->all(),'backgroundColor'=>'#87a98c']]]])
    <div class="chart"><canvas role="img" aria-label="Cử động thai theo phiên" data-chart="{{ json_encode($chart) }}"></canvas></div>
@endif
@forelse($sessions as $session)<div class="list-row"><strong>{{ \Carbon\Carbon::parse($session->started_at)->format('d/m/Y H:i') }} · {{ $session->movements }} cử động</strong><p>{{ $session->ended_at ? 'Kết thúc '.\Carbon\Carbon::parse($session->ended_at)->format('d/m/Y H:i') : 'Đang theo dõi' }}</p>@if($session->notes)<p>{{ $session->notes }}</p>@endif</div>@empty<p>Chưa có phiên theo dõi.</p>@endforelse
{{ $sessions->links('components.pagination') }}</section>
@endsection
