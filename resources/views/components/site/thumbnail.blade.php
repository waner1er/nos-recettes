@props(['recipe'])

@php
    /*
     * Vignette « collage » : un disque en trame + un carré pivoté en multiply + le pictogramme.
     * Les 8 compositions viennent de la maquette ; chaque recette en garde une selon son id.
     */
    $rose = 'var(--color-rose)';
    $riso = 'var(--color-riso)';
    $jaune = 'var(--color-jaune)';
    $compositions = [
        [$rose, $jaune, -8, -10, 52, 48, 14],
        [$riso, $rose, 40, -14, -6, 56, -9],
        [$riso, $jaune, -12, 40, 50, -8, 20],
        [$rose, $riso, 44, 38, -4, -6, 8],
        [$rose, $jaune, 30, -18, -2, 54, -16],
        [$riso, $rose, -14, -12, 54, 50, 6],
        [$jaune, $riso, 36, 40, 0, -10, -12],
        [$rose, $riso, -10, 42, 52, -4, 18],
    ];
    [$dotColor, $squareColor, $dotX, $dotY, $squareX, $squareY, $rotation] = $compositions[($recipe->id - 1) % count($compositions)];
@endphp

<span aria-hidden="true" {{ $attributes->class('relative size-28 shrink-0 overflow-hidden border-2 border-ink bg-white') }}>
    @if ($recipe->image_url)
        <img src="{{ $recipe->image_url }}" alt="" class="absolute inset-0 size-full object-cover">
    @else
        <span class="trame absolute size-[78px] rounded-full" style="--trame: {{ $dotColor }}; --trame-size: 7px; left: {{ $dotX }}px; top: {{ $dotY }}px"></span>
        <span class="absolute size-[58px] mix-blend-multiply" style="background: {{ $squareColor }}; left: {{ $squareX }}px; top: {{ $squareY }}px; transform: rotate({{ $rotation }}deg)"></span>
        <span class="absolute inset-0 flex items-center justify-center text-ink">
            <x-site.recipe-icon :icon="$recipe->icon" />
        </span>
    @endif
</span>
