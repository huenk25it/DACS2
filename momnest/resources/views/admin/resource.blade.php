@extends('layouts.workspace')
@section('workspace')
<h1>{{ $title }}</h1>
<section class="card"><form class="filter">
<label>Tìm kiếm<input name="q" value="{{ request('q') }}"></label><label>Sắp xếp<select name="order"><option value="asc">Tăng dần</option><option value="desc" @selected(request('order') === 'desc')>Giảm dần</option></select></label><button class="button outline">Áp dụng</button>
</form>
<div class="table-scroll"><table><thead><tr><th>Mã</th><th>Tên hoặc tài nguyên</th><th>Chi tiết</th>@if($fields || $resource === 'users')<th>Thao tác</th>@endif</tr></thead><tbody>
@forelse($rows as $row)
<tr>
    <td>{{ $row->id }}</td>
    <td>{{ $resource === 'audit' ? (__('momnest.resources')[$row->resource] ?? $row->resource) : $row->$name }}</td>
    <td>
        @switch($resource)
            @case('users')
                {{ $row->email }} · {{ __('momnest.roles')[$row->role] ?? $row->role }}
                @break
            @case('audit')
                {{ __('momnest.operations')[$row->operation] ?? $row->operation }} · Mã mục {{ $row->resource_id }}
                @break
            @case('foods')
                {{ __('momnest.review')[$row->status] ?? $row->status }}
                @break
        @endswitch
    </td>
@if($fields)<td><div class="actions"><a href="{{ route('admin.resource',[$resource,'edit'=>$row->id]) }}#editor">Sửa</a><form method="post" action="{{ route('admin.delete',[$resource,$row->id]) }}" data-confirm="Xác nhận cập nhật mục này?">@csrf @method('DELETE')<button class="plain">{{ $resource === 'foods' ? 'Ẩn' : 'Xóa' }}</button></form></div></td>
@elseif($resource === 'users')<td>
    @if($row->role === 'mother')<form method="post" action="{{ route('admin.users.status',$row->id) }}" data-confirm="Cập nhật trạng thái tài khoản?">@csrf @method('PATCH')<button class="button outline small" name="enabled" value="{{ $row->enabled ? 0 : 1 }}">{{ $row->enabled ? 'Tạm khóa' : 'Mở khóa' }}</button></form>@endif
</td>@endif
</tr>@empty<tr><td colspan="{{ $fields || $resource === 'users' ? 4 : 3 }}">Chưa có dữ liệu.</td></tr>@endforelse
</tbody></table></div>{{ $rows->links('components.pagination') }}</section>
@if($fields)
<section class="card" id="editor"><h2>{{ $entry ? 'Sửa mục' : 'Thêm mục' }}</h2>
<form class="stack" method="post" action="{{ $entry ? route('admin.update',[$resource,$entry->id]) : route('admin.store',$resource) }}">
@csrf @if($entry) @method('PUT') @endif
@php($options = ['food_category_id'=>$categories,'food_id'=>$foods,'reference_source_id'=>$sources,'safety'=>['safe'=>'An toàn theo điều kiện','limit'=>'Hạn chế','avoid'=>'Cần tránh'],'diet'=>['standard'=>'Thông thường','vegetarian'=>'Ăn chay','vegan'=>'Thuần chay'],'status'=>__('momnest.review'),'trimester'=>[1=>'1',2=>'2',3=>'3']])
@if($resource === 'warnings') @php($options['safety'] = array_intersect_key($options['safety'],['limit'=>true,'avoid'=>true])) @endif
<div class="form-grid">@foreach($fields as $key=>[$label,$rules])
    @php($value = old($key,$entry->$key ?? ($key === 'active' ? 1 : '')))
    <label>{{ $label }}
    @if(isset($options[$key]))
        <select name="{{ $key }}" @required(str_starts_with($rules,'required'))><option value="">Chọn</option>@foreach($options[$key] as $code=>$text)<option value="{{ $code }}" @selected((string)$value === (string)$code)>{{ $text }}</option>@endforeach</select>
    @elseif(str_contains($rules,'boolean'))
        <select name="{{ $key }}"><option value="0" @selected(!$value)>Không</option><option value="1" @selected((bool)$value)>Có</option></select>
    @elseif(in_array($key,['body','description','preparation','warning']))
        <textarea name="{{ $key }}" @required(str_starts_with($rules,'required'))>{{ $value }}</textarea>
    @else
        <input name="{{ $key }}" value="{{ $value }}" type="{{ in_array($key,['url','image']) ? 'url' : ($key === 'portion_g' ? 'number' : 'text') }}" @if($key === 'portion_g')step=".01" min="1" max="5000"@endif @required(str_starts_with($rules,'required'))>
    @endif
    </label>
@endforeach</div>
@if($resource === 'foods')
@include('admin.recipe-ingredients')
@endif
@if($nutrients->isNotEmpty())
<fieldset><legend>Dinh dưỡng theo khẩu phần</legend><div class="form-grid">
@foreach($nutrients->where('code','<>','water') as $nutrient)<label>{{ $nutrient->label }} ({{ $nutrient->unit }})<input name="nutrients[{{ $nutrient->code }}]" type="number" min="0" max="100000" step=".0001" value="{{ old('nutrients.'.$nutrient->code,$values->get($nutrient->code)) }}"></label>@endforeach
</div></fieldset>@endif
<button class="button">Lưu mục</button>
@if($entry)<a href="{{ route('admin.resource',$resource) }}">Thêm mục khác</a>@endif
</form></section>
@endif
@if($resource === 'menus' && $entry)
<section class="card"><h2>Món trong thực đơn</h2>
@php($mealNames = ['breakfast'=>'Bữa sáng','lunch'=>'Bữa trưa','dinner'=>'Bữa tối','snack'=>'Bữa phụ'])
@foreach($menuItems as $item)
<div class="row between list-row"><p>{{ $item->name }} · {{ $mealNames[$item->meal] }} · {{ $item->grams + 0 }} g</p><form action="{{ route('admin.menus.items.delete',[$entry->id,$item->id]) }}" method="post" data-confirm="Xóa món trong thực đơn?">@csrf @method('DELETE')<button class="button outline small">Xóa</button></form></div>
@endforeach
<form class="filter" action="{{ route('admin.menus.items.store',$entry->id) }}" method="post">@csrf
<label>Thực phẩm đã duyệt<select name="food_id" required>@foreach($foods as $id=>$food)<option value="{{ $id }}">{{ $food }}</option>@endforeach</select></label>
<label>Bữa<select name="meal" required>@foreach($mealNames as $key=>$text)<option value="{{ $key }}">{{ $text }}</option>@endforeach</select></label>
<label>Khẩu phần (g)<input type="number" name="grams" min="1" max="5000" step=".01" required></label><button class="button">Lưu món</button>
</form></section>
@endif
@endsection
