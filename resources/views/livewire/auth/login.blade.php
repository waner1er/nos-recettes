<x-layouts::auth title="Se connecter">
    <div class="flex flex-col gap-3.5">
        <h1 class="display-title m-0 text-[clamp(48px,7vw,88px)] leading-[0.9]">Se connecter</h1>
        <p class="m-0 font-hand text-xl leading-[1.9]">pour ranger une recette ou donner notre note</p>
    </div>

    <x-site.status :message="session('status')" />

    <form method="POST" action="{{ route('login.store') }}" class="fiche-bristol flex flex-col gap-7.5 px-5 pt-8 pb-9 sm:pr-8 sm:pl-24">
        @csrf

        <x-site.field name="email" label="Ton e-mail" type="email" :value="old('email')" required autofocus autocomplete="email" placeholder="prenom@exemple.fr" />

        <x-site.field name="password" label="Ton mot de passe" type="password" required autocomplete="current-password" />

        <label class="flex min-h-12 cursor-pointer items-center gap-3.5 self-start text-lg font-bold">
            <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="m-0 size-7 shrink-0 accent-ink">
            Se souvenir de moi sur cet appareil
        </label>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-4 border-t-2 border-ink pt-3">
            <button type="submit" class="btn-ink min-h-[62px] px-7.5 text-[21px]" data-test="login-button">
                <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="M4 12h15M13 6l6 6-6 6"/></svg>
                Ouvrir la boîte
            </button>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-[19px] font-extrabold decoration-2 underline-offset-4">Mot de passe oublié ?</a>
            @endif
        </div>
    </form>

    <p class="m-0 font-hand text-[17px] leading-[1.9]">pas de compte ? les comptes de la famille se créent sur l'ordinateur de la maison</p>
</x-layouts::auth>
