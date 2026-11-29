@props(['message' => null])

@if ($message)
    <div role="status" {{ $attributes->class('flex items-center gap-3 border-2 border-ink bg-jaune px-5 py-4 font-bold') }}>
        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square" class="shrink-0"><path d="m5 12 5 5 9-10"/></svg>
        {{ $message }}
    </div>
@endif
