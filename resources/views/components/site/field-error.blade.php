@props(['for'])

@error($for)
    <p id="{{ $for }}-erreur" class="flex items-center gap-2.5 font-mono text-[15px] font-bold">
        <span aria-hidden="true" class="size-3.5 shrink-0 border-2 border-ink bg-rose"></span>
        {{ $message }}
    </p>
@enderror
