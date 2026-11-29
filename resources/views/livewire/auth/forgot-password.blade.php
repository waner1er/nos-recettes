<x-layouts::auth title="Mot de passe oublié">
    <div class="flex flex-col gap-3.5">
        <h1 class="display-title m-0 text-[clamp(48px,7vw,88px)] leading-[0.9]">Mot de passe oublié</h1>
        <p class="m-0 font-hand text-xl leading-[1.9]">indique ton e-mail, on t'envoie un lien pour en choisir un nouveau</p>
    </div>

    <x-site.status :message="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="fiche-bristol flex flex-col gap-7.5 px-5 pt-8 pb-9 sm:pr-8 sm:pl-24">
        @csrf

        <x-site.field name="email" label="Ton e-mail" type="email" :value="old('email')" required autofocus autocomplete="email" placeholder="prenom@exemple.fr" />

        <div class="flex flex-wrap items-center gap-x-6 gap-y-4 border-t-2 border-ink pt-3">
            <button type="submit" class="btn-ink min-h-[62px] px-7.5 text-[21px]" data-test="email-password-reset-link-button">
                Envoyer le lien
            </button>
            <a href="{{ route('login') }}" class="text-[19px] font-extrabold decoration-2 underline-offset-4">Retour à la connexion</a>
        </div>
    </form>
</x-layouts::auth>
