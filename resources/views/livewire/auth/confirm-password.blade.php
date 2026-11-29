<x-layouts::auth title="Confirmer le mot de passe">
    <div class="flex flex-col gap-3.5">
        <h1 class="display-title m-0 text-[clamp(48px,7vw,88px)] leading-[0.9]">Ton mot de passe</h1>
        <p class="m-0 font-hand text-xl leading-[1.9]">c'est une partie protégée : redis-nous ton mot de passe pour continuer</p>
    </div>

    <form method="POST" action="{{ route('password.confirm.store') }}" class="fiche-bristol flex flex-col gap-7.5 px-5 pt-8 pb-9 sm:pr-8 sm:pl-24">
        @csrf

        <x-site.field name="password" label="Ton mot de passe" type="password" required autofocus autocomplete="current-password" />

        <div class="flex flex-wrap items-center gap-x-6 gap-y-4 border-t-2 border-ink pt-3">
            <button type="submit" class="btn-ink min-h-[62px] px-7.5 text-[21px]" data-test="confirm-password-button">
                Confirmer
            </button>
        </div>
    </form>
</x-layouts::auth>
