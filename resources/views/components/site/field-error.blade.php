@props(['for'])

@error($for)
    <p id="{{ $for }}-erreur" class="m-0 inline-flex items-start gap-2.5 self-start border-2 border-ink bg-rose px-3.5 py-2 text-[19px] leading-snug font-bold text-ink">
        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square" class="mt-0.5 shrink-0"><path d="M12 3 2 21h20zM12 10v5M12 18v.5"/></svg>
        {{ $message }}
    </p>
@enderror
