@extends('layouts.main')
@section('main')
<section class="shell section narrow">
    <a class="text-link" href="{{ route('foods') }}"><i data-lucide="arrow-left"></i> Tra cứu thực phẩm</a>
    <h1>{{ $food->name }}</h1>
    <div class="card prose">
        @if($food->image)<img class="detail-image" src="{{ $food->image }}" alt="{{ $food->name }}">@endif
        @if($food->status !== 'reviewed')<div class="notice">Dữ liệu mẫu đang chờ kiểm duyệt. Hãy hỏi chuyên gia y tế khi cần xác định thực phẩm phù hợp trong thai kỳ.</div>@endif
        <p>{{ $food->description }}</p>
        @if($food->ingredients->isNotEmpty())
            <h2>Nguyên liệu trong khẩu phần</h2>
            <ul>@foreach($food->ingredients as $ingredient)<li>{{ $ingredient->name }} · {{ $ingredient->pivot->grams + 0 }} g</li>@endforeach</ul>
            <p class="hint">Dinh dưỡng được tính từ các nguyên liệu có đầy đủ chỉ số công bố trong kho.</p>
        @endif
        <h2>Khẩu phần {{ $food->portion_g + 0 }} g</h2>
        <dl class="facts">@forelse($food->nutrients as $nutrient)<div><dt>{{ $nutrient->label }}</dt><dd>{{ $nutrient->pivot->amount + 0 }} {{ $nutrient->unit }}</dd></div>@empty<p>Chưa có dữ liệu dinh dưỡng.</p>@endforelse</dl>
        <h2>Lưu ý chế biến và dị ứng</h2>
        @if($food->status === 'reviewed')<p class="pill {{ $food->safety }}">{{ ['safe'=>'An toàn theo điều kiện','limit'=>'Hạn chế','avoid'=>'Cần tránh'][$food->safety] }}</p>@endif
        <p>{{ $food->preparation }}</p><p>{{ $food->warning }}</p><p>{{ $food->allergens ?: 'Chưa công bố thông tin dị nguyên.' }}</p>
        @if($food->source)<a href="{{ $food->source->url }}">{{ $food->source->title }}</a>@endif
        @foreach($food->stageWarnings as $warning)
            <div class="notice {{ $warning->safety === 'avoid' ? 'danger' : '' }}"><strong>Tam cá nguyệt {{ $warning->trimester }} · {{ $warning->safety === 'avoid' ? 'Cần tránh' : 'Hạn chế' }}</strong>
            <p>{{ $warning->warning }}</p><a href="{{ $warning->source->url }}">{{ $warning->source->title }}</a></div>
        @endforeach
        @if(auth()->user()?->role === 'mother' && auth()->user()->enabled)
            <form method="post" action="{{ route('mother.food.favorite', $food) }}">@csrf <input type="hidden" name="favorite" value="{{ $favorite ? 0 : 1 }}"><button class="button">{{ $favorite ? 'Bỏ yêu thích' : 'Lưu yêu thích' }}</button></form>
        @endif
    </div>
</section>
@endsection
