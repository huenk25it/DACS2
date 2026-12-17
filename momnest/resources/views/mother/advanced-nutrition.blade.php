@php
    $goalResults = $stats['goal_results']->filter(fn($result) => $result['tracked'] > 0);
    $energy = $goalResults->get('calories');
    $mealDays = $stats['energy_by_meal']->groupBy('day');
    $heatMax = $stats['heatmap']->flatten()->max() ?: 1;
@endphp
<div class="two-up">
    <section class="card">
        <h2>Dinh dưỡng so với mục tiêu</h2>
        @if($goalResults->count() >= 3)
            @php
            $radar = ['type'=>'radar','data'=>['labels'=>$goalResults->pluck('label')->values(),'datasets'=>[
                ['label'=>'Trung bình % mục tiêu','data'=>$goalResults->pluck('percent')->values(),'borderColor'=>'#28543e','backgroundColor'=>'rgba(135,169,140,.35)'],
                ['label'=>'Mục tiêu','data'=>array_fill(0,$goalResults->count(),100),'borderColor'=>'#92705f','borderDash'=>[4,4],'pointRadius'=>0],
            ]],'options'=>['scales'=>['r'=>['beginAtZero'=>true]]]];
            @endphp
            <div class="chart"><canvas role="img" aria-label="Biểu đồ mạng nhện về mức ghi nhận theo nhóm dinh dưỡng" data-chart="{{ json_encode($radar) }}"></canvas></div>
        @endif
        @forelse($goalResults as $item)
            <div class="row between list-row"><strong>{{ $item['label'] }}</strong><span>{{ $item['percent'] }}% trung bình · {{ $item['tracked'] }} ngày có số liệu</span></div>
        @empty <p>Chưa có đủ số liệu và mục tiêu để so sánh.</p> @endforelse
    </section>
    <section class="card">
        <h2>Số ngày đạt mục tiêu năng lượng</h2>
        @if($energy)
            @php
            $donut = ['type'=>'doughnut','data'=>['labels'=>['Đạt mục tiêu','Dưới mục tiêu trong nhật ký'],'datasets'=>[
                ['data'=>[$energy['met'],$energy['tracked']-$energy['met']],'backgroundColor'=>['#598969','#e9c5ac']],
            ]]];
            @endphp
            <div class="chart"><canvas role="img" aria-label="Tỷ lệ ngày đạt mục tiêu năng lượng" data-chart="{{ json_encode($donut) }}"></canvas></div>
            <p>{{ $energy['met'] }}/{{ $energy['tracked'] }} ngày có ghi năng lượng đạt mục tiêu. Những ngày thiếu số liệu được bỏ qua.</p>
        @else <p>Chưa có đủ số liệu năng lượng và mục tiêu.</p> @endif
    </section>
</div>
<section class="card">
    <h2>Năng lượng theo bữa</h2>
    @if($mealDays->isNotEmpty())
        @php
            $stacks = [];
            foreach (['breakfast'=>['Bữa sáng','#709a81'],'lunch'=>['Bữa trưa','#44785c'],'dinner'=>['Bữa tối','#92705f'],'snack'=>['Bữa phụ','#d5a78c']] as $meal=>[$label,$color]) {
                $stacks[] = ['label'=>$label,'data'=>$mealDays->map(fn($rows)=>$rows->firstWhere('meal',$meal)?->total)->values(),
                    'backgroundColor'=>$color,'borderRadius'=>4];
            }
            $stacked = ['type'=>'bar','data'=>['labels'=>$mealDays->keys()->map(fn($day)=>\App\Support\VietnameseDate::display($day))->values(),'datasets'=>$stacks],
                'options'=>['scales'=>['x'=>['stacked'=>true,'ticks'=>['maxTicksLimit'=>10]],'y'=>['stacked'=>true,'title'=>['display'=>true,'text'=>'kcal']]]]];
        @endphp
        <div class="chart"><canvas role="img" aria-label="Biểu đồ cột chồng năng lượng theo bữa" data-chart="{{ json_encode($stacked) }}"></canvas></div>
    @else <p>Chưa ghi năng lượng theo bữa.</p> @endif
</section>
<section class="card">
    <h2>Bản đồ giờ ghi món ăn</h2>
    @if($stats['heatmap']->isNotEmpty())
    <div class="table-scroll"><table class="heatmap">
        <thead><tr><th scope="col">Ngày</th>@foreach(range(0,23) as $hour)<th scope="col">{{ $hour }}h</th>@endforeach</tr></thead>
        <tbody>@foreach(['T2','T3','T4','T5','T6','T7','CN'] as $day=>$name)
            <tr><th scope="row">{{ $name }}</th>@foreach(range(0,23) as $hour)
                @php($count = (int) $stats['heatmap']->get($day, collect())->get($hour, 0))
                <td style="--heat: {{ $count ? round(.2 + .73 * $count / $heatMax,2) : 0 }}" aria-label="{{ $count }} món">{{ $count ?: '·' }}</td>
            @endforeach</tr>
        @endforeach</tbody>
    </table></div>
    @else <p>Chưa ghi món ăn trong khoảng ngày đã chọn.</p> @endif
</section>
