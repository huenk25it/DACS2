@extends('layouts.workspace')
@section('workspace')
<h1>Gợi ý thực đơn</h1><p>Món đã kiểm duyệt được lọc theo hồ sơ và xếp hạng bằng dữ liệu mẹ đã ghi.</p>
<section class="card">@include('mother.suggestion-items')</section>
@if($menus->isNotEmpty())
<section class="card"><h2>Thực đơn mẫu đã kiểm duyệt</h2>
@foreach($menus as $menu)<article class="list-row"><strong>{{ $menu->name }}</strong><p>{{ $menu->description }}</p>
@foreach($menu->items as $item)<p><a href="{{ route('food',$item->food) }}">{{ $item->food->name }}</a> · {{ $item->grams + 0 }} g</p>@endforeach
</article>@endforeach</section>
@endif
@endsection
