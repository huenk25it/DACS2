@extends('layouts.main')
@section('main')
<article class="shell narrow section"><a class="text-link" href="{{ route('articles') }}">Kiến thức thai kỳ</a><h1>{{ $entry->title }}</h1><div class="card prose"><p class="preserve">{{ $entry->body }}</p>@if($source)<a href="{{ $source->url }}">{{ $source->title }}</a>@endif</div></article>
@endsection
