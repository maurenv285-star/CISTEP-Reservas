<a href="{{ $url }}" class="dashboard-card stat-card h-100 text-decoration-none focus-ring">
    <div class="icon"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></div>
    <div>
        @if(isset($value))
            <div class="num">{{ $value }}</div>
            <div class="lbl">{{ $label }}</div>
        @else
            <div class="fw-semibold text-dark">{{ $label }}</div>
        @endif
        @if(isset($hint))<div class="lbl">{{ $hint }}</div>@endif
    </div>
</a>
