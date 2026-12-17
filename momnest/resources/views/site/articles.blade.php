@extends('layouts.main')
@section('main')
<section class="shell section"><div class="row between"><h1>Kiến thức thai kỳ</h1><a class="button outline" href="{{ route('assistant') }}">Hỏi trợ lý kiến thức</a></div>
<form class="card filter"><label>Tìm theo chủ đề<input name="q" value="{{ request('q') }}" maxlength="100"></label><button class="button">Tìm bài viết</button></form>
<div class="cards">@forelse($articles as $article)<a class="card" href="{{ route('article',$article->id) }}"><span class="icon-tile"><i data-lucide="book-open"></i></span><h3>{{ $article->title }}</h3><p>{{ $article->category }}</p></a>@empty<p>Chưa có bài viết phù hợp.</p>@endforelse</div>
{{ $articles->links('components.pagination') }}</section>
@endsection
