<div class="recipe-row" data-recipe-row>
    <label>Thực phẩm<select name="ingredients[{{ $number }}][food_id]">
        <option value="">Chọn nguyên liệu</option>
        @foreach($ingredientChoices as $optionId => $optionName)
            <option value="{{ $optionId }}" @selected((int)($row['food_id'] ?? 0) === (int)$optionId)>{{ $optionName }}</option>
        @endforeach
    </select></label>
    <label>Khối lượng (g)<input name="ingredients[{{ $number }}][grams]" type="number" min=".01" max="5000" step=".01" value="{{ $row['grams'] ?? '' }}"></label>
    <button class="button outline small" type="button" data-recipe-remove aria-label="Bỏ nguyên liệu"><i data-lucide="trash-2"></i></button>
</div>
