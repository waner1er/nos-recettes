@php($state = $status['state'])

<div
    class="fixed top-3 right-3 z-40 flex max-w-[calc(100vw-24px)] flex-col items-end gap-2 sm:top-4 sm:right-4"
    x-data
    @if ($state === 'running') wire:poll.2s="refreshStatus" @endif
>
    @if ($state === 'running')
        <button type="button" disabled class="btn-ink min-h-12 cursor-wait px-4.5">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square" class="animate-spin motion-reduce:animate-none"><path d="M12 3a9 9 0 1 1-9 9"/></svg>
            Publication en cours…
        </button>
    @else
        <button type="button" x-on:click="$refs.confirm.showModal()" class="btn-ink min-h-12 px-4.5">
            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg>
            {{ $state === 'failed' ? 'Réessayer de publier' : 'Publier le site' }}
        </button>
    @endif

    <div role="status" class="flex flex-col items-end gap-2">
        @if ($state === 'succeeded')
            <p class="m-0 flex flex-wrap items-center justify-end gap-x-2 border-2 border-ink bg-jaune px-3.5 py-2 text-base font-bold text-ink">
                Publié à {{ \Illuminate\Support\Carbon::parse($status['finishedAt'] ?? 'now')->timezone(config('app.timezone'))->format('H:i') }}
                <a href="{{ $pagesUrl }}" target="_blank" rel="noopener" class="text-ink underline decoration-2 underline-offset-4">voir le site<span class="sr-only"> (s'ouvre dans un nouvel onglet)</span></a>
            </p>
        @elseif ($state === 'failed')
            <div class="flex w-[min(420px,calc(100vw-24px))] flex-col gap-2 border-2 border-ink bg-rose px-4 py-3 text-ink">
                <p class="m-0 text-base font-extrabold">La publication a échoué</p>
                @if (filled($status['message'] ?? null))
                    <pre class="m-0 max-h-40 overflow-auto font-mono text-[13px] leading-snug whitespace-pre-wrap">{{ $status['message'] }}</pre>
                @endif
            </div>
        @endif
    </div>

    <dialog x-ref="confirm" aria-labelledby="publish-title" wire:ignore class="m-auto w-[calc(100%-32px)] max-w-[480px] border-2 border-ink bg-white p-0 text-ink backdrop:bg-ink/60" x-on:click="if ($event.target === $el) { $el.close() }">
        <div class="flex flex-col gap-5 p-7">
            <h2 id="publish-title" class="m-0 font-display text-[28px] leading-[1.1] font-extrabold font-stretch-112%">Publier la boîte ?</h2>
            <p class="m-0 text-[19px] leading-normal">Le code part sur GitHub, puis le site public est mis à jour avec toutes les recettes d'ici. Ça prend une à deux minutes.</p>
            <div class="flex flex-wrap justify-end gap-3">
                <button type="button" x-on:click="$refs.confirm.close()" autofocus class="btn-line min-h-[54px]">Pas maintenant</button>
                <button type="button" wire:click="publish" x-on:click="$refs.confirm.close()" class="btn-ink min-h-[54px]">Publier</button>
            </div>
        </div>
    </dialog>
</div>
