@extends('layouts.main')
@section('title','Trợ lý kiến thức · Momnest')
@section('main')
<section class="shell narrow section">
    <h1>Trợ lý kiến thức Momnest</h1>
    <p>Tìm câu trả lời trong các bài viết Momnest đã xuất bản.</p>
    <form class="card filter" action="{{ route('assistant') }}">
        <label>Câu hỏi<input name="q" maxlength="250" required value="{{ $question }}" placeholder="Ví dụ: Làm sao để ghi nước uống?"></label>
        <button class="button">Tìm câu trả lời</button>
    </form>
    @forelse($matches as $article)
        <article class="card"><h2><a href="{{ route('article',$article->id) }}">{{ $article->title }}</a></h2>
        <p>{{ \Illuminate\Support\Str::limit($article->body,360) }}</p><a class="text-link" href="{{ route('article',$article->id) }}">Đọc bài và xem nguồn</a></article>
    @empty
        @if($question !== '')<p>Chưa tìm được bài viết phù hợp. Hãy thử từ khóa ngắn hơn hoặc mở <a href="{{ route('articles') }}">kho kiến thức</a>.</p>@endif
    @endforelse
</section>
@endsection
