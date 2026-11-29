@props(['icon', 'size' => 60, 'strokeWidth' => 1.7])

{{-- Pictogramme au trait d'une recette (App\Enums\RecipeIcon). --}}
<svg {{ $attributes }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $strokeWidth }}" stroke-linecap="round" stroke-linejoin="round">
    @switch($icon)
        @case(App\Enums\RecipeIcon::Stack)
            <ellipse cx="12" cy="8" rx="8" ry="2.5"/><path d="M4 8v2.5c0 1.4 3.6 2.5 8 2.5s8-1.1 8-2.5V8"/><path d="M4 13v2.5c0 1.4 3.6 2.5 8 2.5s8-1.1 8-2.5V13"/>
            @break
        @case(App\Enums\RecipeIcon::Cake)
            <path d="M4 20h16v-7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2z"/><path d="M4 15c2 1.5 4 1.5 5.3 0s4-1.5 5.4 0 4 1.5 5.3 0"/><path d="M12 11V8"/><path d="M12 5.5c.8-.8.8-1.7 0-2.5-.8.8-.8 1.7 0 2.5z"/>
            @break
        @case(App\Enums\RecipeIcon::Cookie)
            <circle cx="12" cy="12" r="9"/><circle cx="9" cy="9" r="1"/><circle cx="15" cy="10" r="1"/><circle cx="10" cy="15" r="1"/><circle cx="15.5" cy="15" r="1"/>
            @break
        @case(App\Enums\RecipeIcon::Cup)
            <path d="M5 8h14l-1.5 11a2 2 0 0 1-2 1.7h-7a2 2 0 0 1-2-1.7z"/><path d="M5.5 12h13"/><path d="M9 8c0-2 1.3-3.5 3-3.5S15 6 15 8"/>
            @break
        @default
            <path d="M3 11h18a9 9 0 0 1-18 0z"/><path d="M8 7.5c0-1.5 1-2 1-3.5M12 7.5c0-1.5 1-2 1-3.5M16 7.5c0-1.5 1-2 1-3.5"/>
    @endswitch
</svg>
