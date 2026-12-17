@if($series->isNotEmpty())
    <div class="chart"><canvas aria-label="Biểu đồ cân nặng theo tuần thai" role="img" data-chart="{{ json_encode($weightChart) }}"></canvas></div>
    <p>Thay đổi so với trước thai kỳ {{ round($series->last()->kg - $baseline,2) }} kg.</p>
@else<p>Chưa ghi cân nặng.</p>@endif
@if($reference)<p>Khoảng tăng cân tham khảo cho toàn thai kỳ {{ $reference[0] }}–{{ $reference[1] }} kg. Dải trên biểu đồ nội suy giữa các mốc tham khảo. <a href="{{ \App\Services\WeightTrackingService::REFERENCE }}">Nguồn IOM/NRC</a></p>@endif
@if($weightTrend)
    <div class="notice {{ $weightTrend['direction'] === 'within' ? '' : 'caution' }}">
        <strong>{{ $weightTrend['rate'] }} kg/tuần</strong> từ {{ $weightTrend['from']->format('d/m/Y') }} đến {{ $weightTrend['to']->format('d/m/Y') }}.
        Mức tham khảo theo BMI trước thai kỳ {{ $weightTrend['range'][0] }}–{{ $weightTrend['range'][1] }} kg/tuần.
        @if($weightTrend['direction'] !== 'within')<p>Xu hướng ghi nhận {{ $weightTrend['direction'] === 'above' ? 'cao' : 'thấp' }} hơn khoảng tham khảo. Mẹ có thể mang kết quả đến buổi khám để trao đổi với bác sĩ.</p>@endif
    </div>
@endif
