@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
])

{{-- Champ texte du carnet : libellé, saisie et message d'erreur reliés pour les lecteurs d'écran. --}}
<div class="flex flex-col gap-2">
    <label for="{{ $name }}" class="text-xl font-extrabold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($value !== null) value="{{ $value }}" @endif
        aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}"
        @if ($errors->has($name)) aria-describedby="{{ $name }}-erreur" @endif
        {{ $attributes->class('field-input') }}
    >
    <x-site.field-error :for="$name" />
</div>
