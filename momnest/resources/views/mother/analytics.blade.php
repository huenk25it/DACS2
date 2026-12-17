@extends('layouts.workspace')
@section('workspace')
<h1>Phân tích và thống kê</h1>
<form class="card filter">
<x-local-date name="from" label="Từ ngày" :value="$from" />
<x-local-date name="to" label="Đến ngày" :value="$to" />
<button class="button">Áp dụng</button>
<div class="actions">@foreach(['Hôm nay'=>today(),'7 ngày'=>today()->subDays(6),'30 ngày'=>today()->subDays(29),'Tháng này'=>today()->startOfMonth()] as $label=>$start)<a class="button outline small" href="{{ route('mother.analytics',['from'=>$start->toDateString(),'to'=>today()->toDateString()]) }}">{{ $label }}</a>@endforeach</div>
</form>
<div class="two-up">
@foreach(['energy_days'=>['Năng lượng ghi nhận theo ngày','kcal'],'water_days'=>['Nước uống theo ngày','ml'],'meal_hours'=>['Khung giờ ghi bữa ăn','Món'],'water_hours'=>['Khung giờ uống nước','ml']] as $key=>[$label,$unit])
    <section class="card"><h2>{{ $label }}</h2>
    @if($stats[$key]->isNotEmpty())
        @php($chart = ['type'=>'bar','data'=>['labels'=>$stats[$key]->keys()->map(fn($label)=>str_ends_with($key,'_days') ? \App\Support\VietnameseDate::display((string)$label) : $label.' giờ')->all(),'datasets'=>[['label'=>$unit,'data'=>$stats[$key]->values()->map(fn($number)=>(float)$number)->all(),'backgroundColor'=>'#87a98c','borderRadius'=>7]]]])
        <div class="chart"><canvas role="img" aria-label="{{ $label }}" data-chart="{{ json_encode($chart) }}"></canvas></div>
    @else <p>Chưa có dữ liệu ghi nhận.</p> @endif
    </section>
@endforeach
</div>
@include('mother.advanced-nutrition')
<section class="card"><h2>Món được ghi nhiều nhất</h2>@forelse($stats['popular'] as $name=>$count)<p>{{ $name }} · {{ $count }} lần</p>@empty<p>Chưa ghi bữa ăn.</p>@endforelse</section>
<section class="card"><h2>Xuất báo cáo</h2>
<form class="stack" action="{{ route('mother.report') }}" target="_blank">
    <input type="hidden" name="from" value="{{ $from->toDateString() }}"><input type="hidden" name="to" value="{{ $to->toDateString() }}">
    <p>Khoảng ngày {{ $from->format('d/m/Y') }} đến {{ $to->format('d/m/Y') }}. Trang báo cáo có nút in hoặc lưu PDF.</p>
    <div class="form-grid">@foreach(['weights'=>'Cân nặng','meals'=>'Bữa ăn','water'=>'Nước uống','moods'=>'Cảm xúc','symptoms'=>'Triệu chứng','kicks'=>'Cử động thai','appointments'=>'Lịch khám'] as $key=>$label)<label class="check"><input type="checkbox" name="sections[]" value="{{ $key }}" checked>{{ $label }}</label>@endforeach</div>
    <div class="actions"><button class="button" name="format" value="print">Mở bản in</button><button class="button outline" name="format" value="xlsx">Tải Excel</button></div>
</form></section>
@endsection
