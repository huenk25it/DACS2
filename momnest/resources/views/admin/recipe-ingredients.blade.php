@php
    $rows = old('ingredients', $recipeIngredients);
    $rows = $rows ?: [['food_id' => null, 'grams' => null]];
@endphp
<fieldset class="recipe-builder" data-recipe-builder>
    <legend>Nguyên liệu công thức</legend>
    <p class="hint">Nhập lượng từng nguyên liệu dùng cho khẩu phần thành phẩm. Momnest cộng các chỉ số có dữ liệu đầy đủ ở tất cả nguyên liệu. Để trống khi lưu thực phẩm đơn lẻ.</p>
    <div data-recipe-rows>
        @foreach($rows as $number => $row)
            @include('admin.recipe-row',['number'=>$number,'row'=>$row])
        @endforeach
    </div>
    <template data-recipe-template>@include('admin.recipe-row',['number'=>'RECIPE_INDEX','row'=>[]])</template>
    <button type="button" class="button outline small" data-recipe-add><i data-lucide="plus"></i> Thêm nguyên liệu</button>
</fieldset>
