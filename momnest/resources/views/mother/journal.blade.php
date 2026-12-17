@extends('layouts.workspace')
@section('workspace')
@php($mealNames = ['breakfast'=>'Bữa sáng','lunch'=>'Bữa trưa','dinner'=>'Bữa tối','snack'=>'Bữa phụ'])
<h1>{{ $title }}</h1>
@if($section === 'weights')<div class="card">@include('mother.weight-chart',['series'=>$weightSeries,'reference'=>$weightRange])</div>@endif
@if($section === 'checklist')<div class="card">Tiến độ {{ $progress }}% <progress value="{{ $progress }}" max="100" aria-label="Tiến độ chuẩn bị"></progress></div>@endif
<section class="card">
<h2>{{ $editing ? 'Sửa bản ghi' : 'Thêm bản ghi' }}</h2>
<form class="stack" method="post" enctype="multipart/form-data" action="{{ $editing ? route('mother.journal.update',[$section,$editing->id]) : route('mother.journal.store',$section) }}">
    @csrf @if($editing) @method('PUT') @endif
    @if($section === 'weights')
        <div class="form-grid"><x-local-date name="recorded_on" label="Ngày cân" :value="$editing->recorded_on ?? today()" :max="today()->toDateString()" required />
        <label>Cân nặng (kg)<input name="kg" type="number" min="20" max="350" step=".01" value="{{ old('kg',$editing->kg ?? '') }}" required></label></div>
    @elseif($section === 'water')
        <label>Lượng nước (ml)<input name="ml" type="number" min="1" max="3000" value="{{ old('ml',$editing->ml ?? '') }}"></label>
        @unless($editing)<div class="actions">@foreach([100,250,500] as $ml)<button class="button outline small" type="button" data-ml="{{ $ml }}">+{{ $ml }} ml</button>@endforeach</div>@endunless
    @elseif($section === 'meals')
        <div class="form-grid">
        <label>Chọn món từ kho<select name="food_id" data-food-select><option value="">Món tự nhập</option>
        @foreach($foods as $food)
            @php($stage = $food->stageWarnings->firstWhere('trimester',$trimester))
            <option value="{{ $food->id }}" data-portion="{{ $food->portion_g }}" data-source="{{ $stage?->source?->url ?? $food->source?->url }}" data-warning="{{ $food->status === 'demo' ? 'Dữ liệu mẫu chưa kiểm duyệt. ' : '' }}{{ $stage?->warning ?? $food->warning }}" @selected(old('food_id',$editing->food_id ?? request('food')) == $food->id)>{{ $food->name }}{{ $food->safety === 'avoid' || $stage?->safety === 'avoid' ? ' · Cần tránh' : '' }}</option>
        @endforeach</select></label>
        <label>Tên món tự nhập<input name="food_name" maxlength="150" value="{{ old('food_name',$editing->food_name ?? '') }}"></label>
        <label>Bữa ăn<select name="meal">@foreach($mealNames as $key=>$label)<option value="{{ $key }}" @selected(old('meal',$editing->meal ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label>Khẩu phần (g)<input name="grams" type="number" min="1" max="5000" step=".01" required value="{{ old('grams',$editing->grams ?? request('grams',100)) }}"></label></div>
        <div class="notice" data-food-warning hidden><span></span> <a hidden> Nguồn tham khảo</a></div>
        <details><summary>Dinh dưỡng món tự nhập theo khẩu phần đã ăn</summary><div class="form-grid">
        @foreach($nutrients as $nutrient)<label>{{ $nutrient->label }} ({{ $nutrient->unit }})<input name="nutrients[{{ $nutrient->code }}]" type="number" min="0" max="100000" step=".0001" value="{{ old('nutrients.'.$nutrient->code, $editing && !$editing->food_id ? $entryNutrients->get($nutrient->code) : '') }}"></label>@endforeach
        </div></details>
    @else
        <label>{{ $section === 'checklist' ? 'Việc cần chuẩn bị' : 'Tiêu đề' }}<input name="title" maxlength="150" required value="{{ old('title',$editing->title ?? '') }}"></label>
        <label>Ghi chú<textarea name="notes" maxlength="3000">{{ old('notes',$editing->notes ?? '') }}</textarea></label>
        @if($section === 'checklist')<input type="hidden" name="completed" value="0"><label class="check"><input type="checkbox" name="completed" value="1" @checked(old('completed',$editing->completed ?? false))> Đã hoàn thành</label>@endif
        @if($section === 'memories')<label>Ảnh riêng tư (JPEG, PNG, WebP, tối đa 8 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>@endif
    @endif
    @unless(in_array($section,['weights','water']))
        <x-local-date name="recorded_at" label="Ngày và giờ" :value="$editing->recorded_at ?? now()" with-time required />
    @endunless
    <div class="actions"><button class="button">Lưu bản ghi</button>@if($editing)<a class="button outline" href="{{ route('mother.journal',$section) }}">Hủy sửa</a>@endif</div>
</form>
</section>
@if($section === 'meals')
<section class="card"><h2>Bữa thường dùng</h2>
    <form class="filter" method="post" action="{{ route('mother.saved-meals.store') }}">@csrf
    <label>Tên bữa<input name="name" required maxlength="100"></label><x-local-date name="day" label="Ngày đã ghi" :value="today()" :max="today()->toDateString()" required />
    <label>Bữa ăn<select name="meal">@foreach($mealNames as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
    <button class="button outline small">Lưu bữa thường dùng</button></form>
    @foreach($savedMeals as $meal)<div class="row between list-row"><strong>{{ $meal->name }} · {{ $mealNames[$meal->meal] }}</strong><div class="actions">
        <form method="post" action="{{ route('mother.saved-meals.use',$meal->id) }}" data-confirm="Thêm bữa này vào nhật ký hôm nay?">@csrf<button class="button small">Thêm hôm nay</button></form>
        <form method="post" action="{{ route('mother.saved-meals.delete',$meal->id) }}" data-confirm="Xóa bữa thường dùng?">@csrf @method('DELETE')<button class="button outline small">Xóa bữa đã lưu</button></form>
    </div></div>@endforeach
</section>
@endif
<section class="card">
    <h2>Lịch sử</h2>
    <form class="filter">
        <x-local-date name="from" label="Từ ngày" :value="request('from')" />
        <x-local-date name="to" label="Đến ngày" :value="request('to')" />
        <button class="button outline">Lọc</button>
    </form>
    @if($section === 'water')<form method="post" action="{{ route('mother.water.undo') }}" data-confirm="Hoàn tác lần ghi nước gần nhất hôm nay?">@csrf<button class="button outline small">Hoàn tác lần gần nhất</button></form>@endif
    @if($section === 'meals')<form class="filter" method="post" action="{{ route('mother.journal.copy') }}">@csrf<label>Bữa ngày hôm qua<select name="meal">@foreach($mealNames as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label><button class="button outline small">Sao chép bữa</button></form>@endif
    @forelse($records as $item)
        <div class="row between list-row">
            <div><strong>{{ match($section){'weights'=>($item->kg+0).' kg','water'=>$item->ml.' ml','meals'=>$item->food_name.' · '.($item->grams+0).' g',default=>$item->title} }}</strong>
            <p>{{ \Carbon\Carbon::parse($item->recorded_on ?? $item->recorded_at)->format($section === 'weights' ? 'd/m/Y' : 'd/m/Y H:i') }}{{ $section === 'meals' ? ' · '.$mealNames[$item->meal] : '' }}</p>
            @if(!empty($item->notes))<p class="preserve">{{ $item->notes }}</p>@endif
            @if(!empty($item->completed))<span class="pill">Đã hoàn thành</span>@endif
            @if(!empty($item->private_path))<a href="{{ route('mother.photo',$item->id) }}">Xem ảnh riêng tư</a>@endif</div>
            <div class="actions"><a class="button outline small" href="{{ route('mother.journal',[$section,'edit'=>$item->id]) }}">Sửa</a><form method="post" action="{{ route('mother.journal.delete',[$section,$item->id]) }}" data-confirm="Xóa bản ghi này?">@csrf @method('DELETE')<button class="button outline small">Xóa</button></form></div>
        </div>
    @empty <p>Chưa có bản ghi trong thời gian này.</p> @endforelse
    {{ $records->links('components.pagination') }}
</section>
@endsection
