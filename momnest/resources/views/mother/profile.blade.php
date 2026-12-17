@extends('layouts.workspace')
@section('workspace')
<h1>{{ isset($profile) ? 'Cập nhật hồ sơ thai kỳ' : 'Hồ sơ thai kỳ' }}</h1>
@if($profiles->isNotEmpty())
<section class="card"><h2>Hồ sơ của mẹ</h2>
@foreach($profiles as $item)
<div class="row between list-row"><div><strong>{{ $item->nickname ?: 'Thai kỳ' }}</strong> <span class="pill">{{ $item->active ? 'Đang hoạt động' : 'Lịch sử' }}</span><p>Ngày kinh cuối {{ $item->lmp->format('d/m/Y') }}</p></div>
<div class="actions"><a class="button outline small" href="{{ route('mother.profile.edit', $item) }}">Chỉnh sửa</a>
@if($item->active)<form action="{{ route('mother.profile.end',$item) }}" method="post" data-confirm="Đưa hồ sơ này vào lịch sử?">@csrf @method('PATCH')<button class="button outline small">Kết thúc</button></form>@endif</div></div>
@endforeach</section>
@endif
<form class="card stack" method="post" action="{{ isset($profile) ? route('mother.profile.update',$profile) : route('mother.profile.store') }}">
    @csrf @isset($profile) @method('PUT') @endisset
    <h2>{{ isset($profile) ? 'Thông tin hồ sơ' : 'Thiết lập hồ sơ mới' }}</h2>
    <fieldset><legend>1. Thông tin thai kỳ</legend><div class="form-grid">
        @foreach(['birth_date'=>['Ngày sinh của mẹ',true], 'lmp'=>['Ngày đầu kỳ kinh cuối',true], 'clinical_due_date'=>['Ngày dự sinh bác sĩ xác định',false]] as $field=>[$label,$required])
            <x-local-date :name="$field" :label="$label" :value="$profile->$field ?? null"
                :max="$field === 'birth_date' ? today()->subDay()->toDateString() : ($field === 'lmp' ? today()->toDateString() : null)"
                :required="$required" />
        @endforeach
        <label>Tên gọi của bé<input name="nickname" maxlength="80" value="{{ old('nickname',$profile->nickname ?? '') }}"></label>
        @foreach(['multiple'=>'Đa thai','special_care'=>'Có khuyến nghị chăm sóc riêng','early_kicks'=>'Bác sĩ hướng dẫn theo dõi cử động trước tuần 28'] as $field=>$label)
            <label>{{ $label }}<select name="{{ $field }}"><option value="0">Không</option><option value="1" @selected(old($field,$profile->$field ?? false))>Có</option></select></label>
        @endforeach
    </div></fieldset>
    <fieldset><legend>2. Chiều cao, cân nặng và vận động</legend><div class="form-grid">
        <label>Chiều cao (cm)<input name="height_cm" type="number" step=".01" min="80" max="250" required value="{{ old('height_cm',$profile->height_cm ?? null) }}"></label>
        <label>Cân nặng trước thai kỳ (kg)<input name="starting_kg" type="number" step=".01" min="20" max="350" required value="{{ old('starting_kg',$profile->starting_kg ?? null) }}"></label>
        @unless(isset($profile))<label>Cân nặng hiện tại (kg)<input name="current_kg" type="number" step=".01" min="20" max="350" value="{{ old('current_kg') }}"></label>@endunless
        <label>Mức độ vận động<select name="activity">@foreach(['low'=>'Thấp','moderate'=>'Vừa','high'=>'Cao'] as $key=>$label)<option value="{{ $key }}" @selected(old('activity',$profile->activity ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
    </div></fieldset>
    <fieldset><legend>3. Sở thích và hướng dẫn của bác sĩ</legend><div class="form-grid">
        <label>Chế độ ăn<select name="diet">@foreach(['standard'=>'Thông thường','vegetarian'=>'Ăn chay','vegan'=>'Thuần chay'] as $key=>$label)<option value="{{ $key }}" @selected(old('diet',$profile->diet ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
        <label>Thực phẩm dị ứng, cách nhau bằng dấu phẩy<input name="allergies" maxlength="500" value="{{ old('allergies',$profile->allergies ?? '') }}"></label>
        <label>Món không thích, cách nhau bằng dấu phẩy<input name="dislikes" maxlength="500" value="{{ old('dislikes',$profile->dislikes ?? '') }}"></label>
        <label>Khuyến nghị riêng<textarea name="clinical_notes" maxlength="2000">{{ old('clinical_notes',$profile->clinical_notes ?? '') }}</textarea></label>
    </div></fieldset>
    <button class="button">Lưu hồ sơ</button>
</form>
@endsection
