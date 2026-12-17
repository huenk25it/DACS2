@extends('layouts.main')
@section('title','Tra cứu thực phẩm · Momnest')
@section('main')
<section class="shell section">
    <h1>Tra cứu thực phẩm</h1>
    <form class="card filter" action="{{ route('foods') }}">
        <label>Tên thực phẩm<input name="q" value="{{ request('q') }}" placeholder="Nhập có dấu hoặc không dấu"></label>
        <label>Danh mục<select name="category"><option value="">Tất cả</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->name }}</option>@endforeach</select></label>
        <label>Mức an toàn<select name="safety"><option value="">Tất cả</option>@foreach(['safe'=>'An toàn theo điều kiện','limit'=>'Hạn chế','avoid'=>'Cần tránh'] as $key=>$label)<option value="{{ $key }}" @selected(request('safety') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label>Tam cá nguyệt<select name="trimester"><option value="">Tất cả</option>@foreach([1,2,3] as $stage)<option @selected(request('trimester') == $stage)>{{ $stage }}</option>@endforeach</select></label>
        <label>Dinh dưỡng<select name="nutrient"><option value="">Tất cả</option>@foreach($nutrients as $nutrient)<option value="{{ $nutrient->code }}" @selected(request('nutrient') === $nutrient->code)>{{ $nutrient->label }}</option>@endforeach</select></label>
        <button class="button">Tìm thực phẩm</button>
    </form>
    <div class="cards">@each('site.food-card', $foods, 'food', 'site.empty-food')</div>{{ $foods->links('components.pagination') }}
</section>
@endsection
