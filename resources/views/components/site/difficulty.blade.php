@props(['difficulty', 'size' => 11, 'color' => 'var(--color-ink)'])

{{-- Niveau : carrés pleins jusqu'au niveau, toujours accompagnés du mot. --}}
<span {{ $attributes->class('inline-flex items-center gap-1.5') }}>
    <span aria-hidden="true" class="inline-flex gap-[3px]">
        @foreach (range(1, 3) as $level)
            <span class="box-border border-2" style="width: {{ $size }}px; height: {{ $size }}px; border-color: {{ $color }}; {{ $level <= $difficulty->level() ? "background: {$color}" : '' }}"></span>
        @endforeach
    </span>
    {{ $difficulty->label() }}
</span>
