{{-- Barre du haut des pages intérieures : titre du site + retour au sommaire. --}}
<div class="border-b-2 border-ink">
    <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-x-6 gap-y-2.5 px-4 py-2.5 sm:px-7">
        <a href="{{ route('home') }}" class="font-display text-[22px] font-black font-stretch-125% no-underline">La Boîte à Recettes</a>
        <a href="{{ route('home') }}" class="btn-line min-h-[50px]">
            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="square"><path d="M20 12H5M11 6l-6 6 6 6"/></svg>
            Retour au sommaire
        </a>
    </div>
</div>
