<x-layouts::auth title="Nouveau mot de passe">
    <div class="flex flex-col gap-3.5">
        <h1 class="display-title m-0 text-[clamp(48px,7vw,88px)] leading-[0.9]">Nouveau mot de passe</h1>
        <p class="m-0 font-hand text-xl leading-[1.9]">choisis-en un que tu retiendras</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="fiche-bristol flex flex-col gap-7.5 px-5 pt-8 pb-9 sm:pr-8 sm:pl-24">
        @csrf
        <input type="hidden" name="token" value="{{ request()->route('token') }}">

        <x-site.field name="email" label="Ton e-mail" type="email" :value="old('email', request('email'))" required autocomplete="email" />

        <x-site.field name="password" label="Nouveau mot de passe" type="password" required autofocus autocomplete="new-password" />

        <x-site.field name="password_confirmation" label="Encore une fois, pour être sûr" type="password" required autocomplete="new-password" />

        <div class="flex flex-wrap items-center gap-x-6 gap-y-4 border-t-2 border-ink pt-3">
            <button type="submit" class="btn-ink min-h-[62px] px-7.5 text-[21px]" data-test="reset-password-button">
                Changer le mot de passe
            </button>
        </div>
    </form>
</x-layouts::auth>
