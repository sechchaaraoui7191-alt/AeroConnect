<div class="ps-filter-field"><span id="filter-label-{{ $name }}">{{ $label }}</span>
    <details class="ps-filter-menu">
        <summary aria-labelledby="filter-label-{{ $name }}">@foreach ($options as $key => $text)<span class="ps-filter-value" data-option="{{ $key }}">{{ $text }}</span>@endforeach<span aria-hidden="true">⌄</span></summary>
        <div class="ps-filter-options" role="group" aria-labelledby="filter-label-{{ $name }}">@foreach ($options as $key => $text)<label><input type="radio" name="{{ $name }}" value="{{ $key }}" @checked($value === $key)><span>{{ $text }}</span></label>@endforeach</div>
    </details>
</div>
