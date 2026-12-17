<!doctype html><html lang="vi"><meta charset="utf-8"><title>Báo cáo thai kỳ Momnest</title><link rel="stylesheet" href="{{ asset('momnest.css') }}"><script defer src="{{ asset('momnest.js') }}"></script>
<main class="shell narrow section"><button class="button no-print" data-print>In hoặc lưu PDF</button><h1>Báo cáo thai kỳ Momnest</h1>
<p>{{ auth()->user()->name }} · {{ $data['from'] }} đến {{ $data['to'] }}</p><p>Ngày đầu kỳ kinh cuối {{ $profile->lmp->format('d/m/Y') }} · Cân nặng trước thai kỳ {{ $profile->starting_kg + 0 }} kg</p>
@foreach($report as $title=>$records)<section><h2>{{ $title }}</h2>
<table><thead><tr><th>Ngày ghi nhận</th><th>Giá trị</th><th>Chi tiết</th></tr></thead><tbody>
@forelse($records as $entry)<tr><td>{{ $entry->day }}</td><td>{{ $entry->value }}</td><td>{{ $entry->details ?? '' }}</td></tr>@empty<tr><td colspan="3">Chưa có bản ghi.</td></tr>@endforelse
</tbody></table></section>@endforeach</main></html>
