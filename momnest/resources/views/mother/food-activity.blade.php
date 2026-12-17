@extends('layouts.workspace')
@section('workspace')
<h1>Món đã lưu và lịch sử</h1>
<section class="card"><h2>Yêu thích</h2>@forelse($favorites as $food)<p><a href="{{ route('food',$food) }}">{{ $food->name }}</a></p>@empty<p>Chưa lưu thực phẩm yêu thích.</p>@endforelse</section>
<section class="card"><h2>Tra cứu gần đây</h2>@forelse($history as $item)<p>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }} · <a href="{{ route('food',$item->id) }}">{{ $item->name }}</a></p>@empty<p>Chưa có lượt tra cứu.</p>@endforelse
{{ $history->links('components.pagination') }}</section>
@endsection
