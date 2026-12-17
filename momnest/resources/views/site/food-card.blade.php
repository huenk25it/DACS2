<a class="card food-card" href="{{ route('food', $food) }}">
    @if($food->image)<img src="{{ $food->image }}" alt="" loading="lazy">@else<div class="food-placeholder"><i data-lucide="utensils"></i></div>@endif
    <div><span class="pill">{{ $food->category->name }}</span>
    @if($food->status === 'reviewed') <span class="pill {{ $food->safety }}">{{ ['safe'=>'An toàn theo điều kiện','limit'=>'Hạn chế','avoid'=>'Cần tránh'][$food->safety] }}</span>
    @else <span class="pill limit">Dữ liệu mẫu · Chưa kiểm duyệt</span> @endif
    <h3>{{ $food->name }}</h3><p>Khẩu phần {{ $food->portion_g + 0 }} g</p></div>
</a>
