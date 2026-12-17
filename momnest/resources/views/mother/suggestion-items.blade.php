@forelse($suggestions as $item)
<div class="list-row row between">
    <div>
        <a href="{{ route('food',$item['food']) }}"><strong>{{ $item['food']->name }}</strong></a>
        <p>{{ $item['grams'] }} g · {{ $item['score'] }}/100 điểm phù hợp</p>
        @if($item['contributions']->isNotEmpty())<p>Góp phần bổ sung {{ $item['food']->nutrients->whereIn('code',$item['contributions'])->pluck('label')->join(', ') }} theo mục tiêu đã đặt.</p>@endif
        @if($item['food']->preparation)<small>{{ $item['food']->preparation }}</small>@endif
    </div>
    <div class="actions"><a class="button small" href="{{ route('mother.journal',['meals','food'=>$item['food']->id,'grams'=>$item['grams']]) }}">Thêm vào nhật ký</a>
        <form action="{{ route('mother.food.feedback',$item['food']) }}" method="post">@csrf <button class="button outline small" name="liked" value="1">Thích</button><button class="button outline small" name="liked" value="0">Bỏ qua</button></form>
    </div>
</div>
@empty <p>Chưa có món đã kiểm duyệt phù hợp với hồ sơ và mục tiêu hiện tại.</p> @endforelse
