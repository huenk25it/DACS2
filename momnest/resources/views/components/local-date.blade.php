@props(['name', 'label', 'value' => null, 'max' => null, 'required' => false, 'withTime' => false])
@php
    $fieldId = 'date-'.$name;
    $display = \App\Support\VietnameseDate::display(old($name, $value), $withTime);
@endphp
<div class="local-date-field" data-local-date>
    <label for="{{ $fieldId }}">{{ $label }}</label>
    <div class="local-date-control">
        <input id="{{ $fieldId }}" name="{{ $name }}" type="text" value="{{ $display }}"
            placeholder="{{ $withTime ? 'dd/mm/yyyy HH:mm' : 'dd/mm/yyyy' }}"
            autocomplete="off" maxlength="{{ $withTime ? 19 : 10 }}" @required($required)
            @error($name) aria-invalid="true" @enderror data-local-date-text>
        <button class="plain local-date-button" type="button" aria-label="Mở lịch chọn {{ mb_strtolower($label) }}" hidden data-local-date-button>
            <i data-lucide="calendar-days"></i>
        </button>
        <input class="local-date-picker" type="{{ $withTime ? 'datetime-local' : 'date' }}"
            @if($max) max="{{ $max }}" @endif tabindex="-1" aria-hidden="true" data-local-date-picker>
    </div>
</div>
