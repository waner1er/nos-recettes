@php
    $inputClass = 'box-border border-2 border-ink bg-white px-4 text-ink';
    // Champ du formulaire → élément de la page, pour les liens de l'encadré d'erreurs.
    $fieldAnchors = [
        'form.title' => 'nom',
        'form.categoryId' => 'moment',
        'form.difficulty' => 'niveau',
        'form.duration' => 'temps',
        'form.servings' => 'pers',
        'form.ingredients' => 'ingr',
        'form.steps' => 'etapes',
        'form.photo' => 'photo',
    ];
    $describedBy = fn (string $field, ?string $help = null): string => trim(($help ?? '').' '.($errors->has($field) ? "{$field}-erreur" : ''));
@endphp

<div class="min-h-screen">
    <x-site.top-bar />

    <main class="mx-auto flex max-w-[880px] flex-col gap-8 px-4 pt-12 pb-18 sm:px-7">
        <div class="flex flex-col gap-3.5">
            <h1 class="display-title m-0 text-[clamp(48px,7vw,88px)] leading-[0.9]">{{ $isEditing ? 'Modifier la recette' : 'Nouvelle recette' }}</h1>
            <p class="m-0 font-hand text-xl leading-[1.9]">{{ $isEditing ? 'une faute, un ingrédient oublié ? corrige la fiche !' : 'tu as trouvé une super recette ? remplis la fiche !' }}</p>
        </div>

        <div role="status">
            @if ($savedRecipeSlug)
                <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4 border-2 border-ink bg-white px-6 py-5.5">
                    <span class="inline-block -rotate-5 border-4 border-ink bg-rose px-5 py-2.5 font-display text-[34px] leading-none font-black font-stretch-125% uppercase">{{ $isEditing ? 'Corrigée !' : 'Rangée !' }}</span>
                    <span class="flex-[1_1_240px] text-xl font-bold">{{ $isEditing ? 'La fiche est à jour.' : 'La recette est dans la boîte. Bravo les chefs.' }}</span>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('recipes.show', $savedRecipeSlug) }}" class="btn-line min-h-[54px]">Voir la fiche</a>
                        <a href="{{ route('home') }}" class="btn-ink min-h-[54px] px-5.5">Voir le sommaire</a>
                    </div>
                </div>
            @elseif ($importedFrom ?? null)
                <x-site.status :message="'Recette importée depuis '.$importedFrom.'. Relis les quantités et les étapes, puis choisis quand on la mange.'" class="break-words" />
            @endif
        </div>

        <form
            wire:submit="save"
            novalidate
            class="fiche-bristol flex flex-col gap-7.5 px-5 pt-7 pb-9 sm:pr-8 sm:pl-24"
            x-data
            x-on:recipe-form-invalid.window="requestAnimationFrame(() => {
                const summary = $el.querySelector('[data-form-errors]');
                summary?.scrollIntoView({ block: 'start', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                summary?.focus({ preventScroll: true });
            })"
        >
            @if ($errors->any())
                <div role="alert" tabindex="-1" data-form-errors class="flex scroll-mt-6 flex-col gap-3 border-2 border-ink bg-rose px-5 py-4.5 text-ink focus:outline-none">
                    <p class="m-0 flex items-center gap-3 font-display text-[24px] leading-tight font-extrabold font-stretch-112%">
                        <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square" class="shrink-0"><path d="M12 3 2 21h20zM12 10v5M12 18v.5"/></svg>
                        {{ $errors->count() === 1 ? 'Il manque une chose sur la fiche' : 'Il manque '.$errors->count().' choses sur la fiche' }}
                    </p>
                    <ul class="m-0 flex list-none flex-col gap-1.5 p-0 text-[19px] font-bold">
                        @foreach ($errors->getMessages() as $field => $messages)
                            <li>
                                <a href="#{{ $fieldAnchors[$field] ?? 'nom' }}" class="text-ink underline decoration-2 underline-offset-4 hover:bg-jaune">{{ $messages[0] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="label-mono flex flex-wrap items-baseline justify-between gap-2 border-b-2 border-ink pb-1.5 text-[15px]">
                <span>Fiche recette n° {{ $ficheNumber }}</span>
                <span>Boîte à recettes · Tome 1</span>
            </div>

            <div class="flex flex-col gap-2">
                <label for="nom" class="text-xl font-extrabold">Le nom de la recette</label>
                <input id="nom" type="text" wire:model.live.blur="form.title" placeholder="Par exemple : crêpes au chocolat" aria-invalid="{{ $errors->has('form.title') ? 'true' : 'false' }}" aria-describedby="{{ $describedBy('form.title') }}" class="{{ $inputClass }} h-[62px] font-display text-[26px] font-bold font-stretch-110%">
                <x-site.field-error for="form.title" />

                @php($similarRecipes = $isEditing && $form->title === $form->recipe?->title ? collect() : $form->similarRecipes())
                @if ($similarRecipes->isNotEmpty())
                    {{-- Nouvelle liste de fiches proches → nouvel élément (wire:key), donc la modale se rouvre ; sinon elle reste fermée. --}}
                    @php($similarKey = $similarRecipes->pluck('id')->implode('-'))
                    <dialog
                        wire:key="similar-{{ $similarKey }}"
                        wire:ignore
                        data-similar-recipes
                        aria-labelledby="similar-title"
                        x-data="{ key: '{{ $similarKey }}' }"
                        x-init="if (! (window.dismissedSimilarRecipes ?? []).includes(key)) { $el.showModal() }"
                        x-on:close="window.dismissedSimilarRecipes = [...(window.dismissedSimilarRecipes ?? []), key]"
                        x-on:click="if ($event.target === $el) { $el.close() }"
                        class="m-auto w-[calc(100%-32px)] max-w-[560px] border-2 border-ink bg-white p-0 text-ink backdrop:bg-ink/60"
                    >
                        <div class="flex flex-col gap-5 p-7">
                            <div class="flex flex-col gap-2">
                                <h2 id="similar-title" class="m-0 flex items-start gap-3 font-display text-[28px] leading-[1.1] font-extrabold font-stretch-112%">
                                    <svg aria-hidden="true" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square" class="mt-0.5 shrink-0"><path d="M12 3 2 21h20zM12 10v5M12 18v.5"/></svg>
                                    Attention, cette recette semble déjà exister
                                </h2>
                                <p class="m-0 font-hand text-[19px] leading-[1.8]">{{ $similarRecipes->count() === 1 ? 'il y a déjà une fiche qui lui ressemble :' : 'il y a déjà des fiches qui lui ressemblent :' }}</p>
                            </div>

                            <ul class="m-0 flex list-none flex-col p-0">
                                @foreach ($similarRecipes as $similarRecipe)
                                    <li class="border-b-2 border-dashed border-ink first:border-t-2">
                                        <a href="{{ route('recipes.show', $similarRecipe) }}" target="_blank" rel="noopener" class="flex min-h-14 items-center justify-between gap-4 px-2 py-2.5 text-xl font-extrabold text-ink no-underline transition-colors hover:bg-jaune">
                                            {{ $similarRecipe->title }}
                                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="square" class="shrink-0"><path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/></svg>
                                            <span class="sr-only">(s'ouvre dans un nouvel onglet)</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="flex flex-wrap justify-end gap-3">
                                <button type="button" x-on:click="$root.close()" autofocus class="btn-line min-h-[54px]">C'est une autre, je continue</button>
                                <a href="{{ $isEditing && $form->recipe ? route('recipes.show', $form->recipe) : route('home') }}" class="btn-ink min-h-[54px]">{{ $isEditing ? 'Annuler les changements' : 'Annuler, on l\'a déjà' }}</a>
                            </div>
                        </div>
                    </dialog>
                @endif
            </div>

            <fieldset id="moment" class="m-0 flex flex-col border-0 p-0">
                <legend class="mb-2.5 p-0 text-xl font-extrabold">C'est pour quand ?</legend>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($categories as $category)
                        <button type="button" wire:key="category-{{ $category->id }}" wire:click="$set('form.categoryId', {{ $category->id }})" aria-pressed="{{ $form->categoryId === $category->id ? 'true' : 'false' }}" @class(['min-h-14', 'btn-on' => $form->categoryId === $category->id, 'btn-line px-5.5' => $form->categoryId !== $category->id])>
                            {{ $category->name }}
                        </button>
                    @endforeach
                </div>
                <div class="mt-2"><x-site.field-error for="form.categoryId" /></div>
            </fieldset>

            <fieldset id="niveau" class="m-0 flex flex-col border-0 p-0">
                <legend class="mb-2.5 p-0 text-xl font-extrabold">C'est difficile ?</legend>
                <div class="flex flex-wrap gap-2.5">
                    @foreach ($difficulties as $difficulty)
                        @php($isChosen = $form->difficulty === $difficulty->value)
                        <button type="button" wire:key="difficulty-{{ $difficulty->value }}" wire:click="$set('form.difficulty', '{{ $difficulty->value }}')" aria-pressed="{{ $isChosen ? 'true' : 'false' }}" @class(['min-h-14', 'btn-on' => $isChosen, 'btn-line gap-3 px-5.5' => ! $isChosen])>
                            <x-site.difficulty :difficulty="$difficulty" :size="12" :color="$isChosen ? 'var(--color-jaune)' : 'var(--color-ink)'" class="gap-3" />
                        </button>
                    @endforeach
                </div>
                <div class="mt-2"><x-site.field-error for="form.difficulty" /></div>
            </fieldset>

            <div class="flex flex-wrap gap-5">
                <div class="flex flex-[1_1_220px] flex-col gap-2">
                    <label for="temps" class="text-xl font-extrabold">Combien de temps ?</label>
                    <input id="temps" type="text" wire:model="form.duration" placeholder="30 min" aria-invalid="{{ $errors->has('form.duration') ? 'true' : 'false' }}" aria-describedby="{{ $describedBy('form.duration') }}" class="{{ $inputClass }} h-[58px] font-mono text-xl">
                    <x-site.field-error for="form.duration" />
                </div>
                <div class="flex flex-[1_1_220px] flex-col gap-2">
                    <label for="pers" class="text-xl font-extrabold">Pour combien de personnes ?</label>
                    <input id="pers" type="number" min="1" max="20" wire:model="form.servings" placeholder="4" aria-invalid="{{ $errors->has('form.servings') ? 'true' : 'false' }}" aria-describedby="{{ $describedBy('form.servings') }}" class="{{ $inputClass }} h-[58px] font-mono text-xl">
                    <x-site.field-error for="form.servings" />
                </div>
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="ingr" class="text-xl font-extrabold">Les ingrédients</label>
                <span id="ingr-aide" class="font-mono text-[15px] font-bold">un ingrédient par ligne</span>
                <textarea id="ingr" rows="5" wire:model="form.ingredients" aria-invalid="{{ $errors->has('form.ingredients') ? 'true' : 'false' }}" aria-describedby="{{ $describedBy('form.ingredients', 'ingr-aide') }}" placeholder="250 g de farine&#10;4 œufs&#10;50 cl de lait" class="box-border resize-y border-2 border-ink bg-transparent px-4 py-1.5 font-mono text-[19px] leading-10 text-ink"></textarea>
                <x-site.field-error for="form.ingredients" />
            </div>

            <div class="flex flex-col gap-1.5">
                <label for="etapes" class="text-xl font-extrabold">Les étapes</label>
                <span id="etapes-aide" class="font-mono text-[15px] font-bold">une étape par ligne, dans l'ordre</span>
                <textarea id="etapes" rows="6" wire:model="form.steps" aria-invalid="{{ $errors->has('form.steps') ? 'true' : 'false' }}" aria-describedby="{{ $describedBy('form.steps', 'etapes-aide') }}" placeholder="Verser la farine dans un saladier&#10;Ajouter les œufs&#10;…" class="box-border resize-y border-2 border-ink bg-transparent px-4 py-1.5 text-xl leading-10 text-ink"></textarea>
                <x-site.field-error for="form.steps" />
            </div>

            <div class="flex flex-col gap-2">
                <span class="text-xl font-extrabold">Une photo ? <span class="font-normal">(pas obligé)</span></span>
                <label for="photo" class="relative box-border flex w-full max-w-[380px] -rotate-[1.5deg] cursor-pointer flex-col items-center gap-2 self-start border-2 border-dashed border-ink bg-paper px-6 pt-8.5 pb-6.5 text-center">
                    <span aria-hidden="true" class="absolute -top-3 -left-4.5 h-6 w-20 -rotate-30 bg-jaune/80"></span>
                    <span aria-hidden="true" class="absolute -right-4.5 -bottom-2.5 h-6 w-20 -rotate-30 bg-jaune/80"></span>
                    @if ($form->photo && $form->photo->isPreviewable())
                        <img src="{{ $form->photo->temporaryUrl() }}" alt="Aperçu de la photo" class="max-h-48 border-2 border-ink object-cover">
                        <span class="font-extrabold">Changer la photo</span>
                    @elseif ($form->importedImage())
                        <img src="{{ Storage::disk('public')->url($form->importedImage()) }}" alt="Photo trouvée avec la recette" class="max-h-48 border-2 border-ink object-cover">
                        <span class="font-extrabold">Changer la photo</span>
                    @elseif ($form->recipe?->image_url && ! $form->removePhoto)
                        <img src="{{ $form->recipe->image_url }}" alt="Photo actuelle de la recette" class="max-h-48 border-2 border-ink object-cover">
                        <span class="font-extrabold">Changer la photo</span>
                    @else
                        <svg aria-hidden="true" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" stroke-linejoin="miter"><path d="M3 8h4l2-3h6l2 3h4v11H3z"/><circle cx="12" cy="13" r="3.5"/></svg>
                        <span class="font-extrabold">Coller une photo du plat</span>
                        <span class="font-hand text-base leading-[1.9]">celle d'après la dégustation</span>
                    @endif
                    <span wire:loading wire:target="form.photo" class="font-mono text-[15px] font-bold">envoi en cours…</span>
                    <input id="photo" type="file" accept="image/*" wire:model="form.photo" class="absolute size-px opacity-0">
                </label>
                @if (($form->recipe?->image_path || $form->importedImagePath) && ! $form->photo)
                    <label class="flex cursor-pointer items-center gap-3 self-start text-lg font-bold">
                        <input type="checkbox" wire:model.live="form.removePhoto" class="m-0 size-6 accent-ink">
                        Retirer la photo
                    </label>
                @endif
                <x-site.field-error for="form.photo" />
            </div>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-4 border-t-2 border-ink pt-3">
                <button type="submit" wire:loading.attr="disabled" class="btn-ink min-h-[62px] px-7.5 text-[21px] disabled:opacity-60">
                    <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="m5 12 5 5 9-10"/></svg>
                    {{ $isEditing ? 'Enregistrer les changements' : 'Ranger dans la boîte' }}
                </button>
                <a href="{{ $isEditing && $form->recipe ? route('recipes.show', $form->recipe) : route('home') }}" class="text-[19px] font-extrabold decoration-2 underline-offset-4">Annuler</a>
            </div>
        </form>
    </main>
</div>
