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
        'form.stepPhotos' => 'illustrations',
        'form.pageUploads' => 'illustrations',
        'form.tags' => 'themes',
    ];
    // « form.stepPhotos.2 » → « form.stepPhotos » : toutes les illustrations mènent au même bloc.
    $anchorFor = fn (string $field): string => $fieldAnchors[preg_replace('/\.\d+$/', '', $field)] ?? 'nom';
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
            @if ($importedFrom ?? null)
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
                                <a href="#{{ $anchorFor($field) }}" class="text-ink underline decoration-2 underline-offset-4 hover:bg-jaune">{{ $messages[0] }}</a>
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
                <textarea id="etapes" rows="6" wire:model.live.blur="form.steps" aria-invalid="{{ $errors->has('form.steps') ? 'true' : 'false' }}" aria-describedby="{{ $describedBy('form.steps', 'etapes-aide') }}" placeholder="Verser la farine dans un saladier&#10;Ajouter les œufs&#10;…" class="box-border resize-y border-2 border-ink bg-transparent px-4 py-1.5 text-xl leading-10 text-ink"></textarea>
                <x-site.field-error for="form.steps" />
            </div>

            @php($stepTexts = $form->stepTexts())
            @php($pagePhotoUrls = $form->pagePhotoUrls())
            <div id="illustrations" class="flex flex-col gap-1.5">
                <span class="text-xl font-extrabold">Des images pour les étapes ? <span class="font-normal">(pas obligé)</span></span>

                <div class="mb-2 flex flex-col gap-3 border-2 border-dashed border-ink bg-paper px-4 py-3.5">
                    <p class="m-0 font-hand text-base leading-[1.9]">la recette vient d'un livre ? avec la photo de la page, tu peux y découper l'image de chaque étape.</p>
                    @if ($pagePhotoUrls !== [])
                        <ul class="m-0 flex list-none flex-wrap gap-2.5 p-0" aria-label="Photos des pages">
                            @foreach ($pagePhotoUrls as $pageNumber => $pagePhotoUrl)
                                <li wire:key="page-photo-{{ $pageNumber }}">
                                    <img src="{{ $pagePhotoUrl }}" data-page-photo="{{ $pagePhotoUrl }}" alt="Page {{ $pageNumber + 1 }}" class="h-24 border-2 border-ink bg-white object-contain">
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    <label for="pages" class="btn-line relative min-h-[50px] cursor-pointer self-start text-base">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"><path d="M5 3h10l4 4v14H5zM14 3v5h5"/></svg>
                        {{ $pagePhotoUrls === [] ? 'Ajouter la photo de la page' : 'Ajouter une autre page' }}
                        <input id="pages" type="file" accept="image/*" multiple wire:model="form.pageUploads" class="absolute size-px opacity-0">
                    </label>
                    <span wire:loading wire:target="form.pageUploads" class="font-mono text-[15px] font-bold">envoi en cours…</span>
                    <x-site.field-error for="form.pageUploads" />
                    @foreach (array_keys($form->pageUploads) as $pageUploadIndex)
                        <x-site.field-error :for="'form.pageUploads.'.$pageUploadIndex" />
                    @endforeach
                </div>

                @if ($stepTexts === [])
                    <p class="m-0 border-2 border-dashed border-ink bg-paper px-4 py-3.5 font-hand text-base leading-[1.9]">écris d'abord les étapes au-dessus : une ligne apparaîtra ici pour chacune, avec un bouton pour ajouter son image.</p>
                @else
                    <span class="font-mono text-[15px] font-bold">une image à côté de l'étape qu'elle montre</span>
                    <ol class="m-0 mt-1 flex list-none flex-col p-0">
                        @foreach ($stepTexts as $index => $stepText)
                            @php($upload = $form->stepPhotos[$index] ?? null)
                            @php($keptImage = $form->keptStepImage($index))
                            @php($previewUrl = $upload?->isPreviewable() ? $upload->temporaryUrl() : ($keptImage ? Storage::disk('public')->url($keptImage) : null))
                            <li wire:key="step-image-{{ $index }}" class="flex flex-col gap-2 border-b-2 border-dashed border-ink py-3 first:border-t-2">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                                    <span aria-hidden="true" class="w-9 shrink-0 font-display text-[34px] leading-none font-black font-stretch-120% text-riso">{{ $index + 1 }}</span>
                                    <span class="line-clamp-2 min-w-0 flex-[1_1_220px] text-lg">{{ $stepText }}</span>
                                    <span class="flex flex-wrap items-center gap-2.5">
                                        @if ($previewUrl)
                                            <img src="{{ $previewUrl }}" alt="Image de l'étape {{ $index + 1 }}" class="size-[60px] border-2 border-ink object-cover">
                                        @endif
                                        <label for="etape-image-{{ $index }}" class="btn-line relative min-h-[50px] cursor-pointer text-base">
                                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"><path d="M3 8h4l2-3h6l2 3h4v11H3z"/><circle cx="12" cy="13" r="3.5"/></svg>
                                            {{ $previewUrl ? 'Changer' : 'Ajouter' }}<span class="sr-only"> l'image de l'étape {{ $index + 1 }}</span>
                                            <input id="etape-image-{{ $index }}" type="file" accept="image/*" wire:model="form.stepPhotos.{{ $index }}" class="absolute size-px opacity-0">
                                        </label>
                                        @if ($pagePhotoUrls !== [])
                                            <button type="button" x-on:click="$dispatch('open-step-cropper', { index: {{ $index }} })" class="btn-line min-h-[50px] text-base">
                                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="square"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M8.5 7.5 20 18M8.5 16.5 20 6"/></svg>
                                                Prendre dans la page<span class="sr-only"> pour l'étape {{ $index + 1 }}</span>
                                            </button>
                                        @endif
                                        @if ($upload)
                                            <button type="button" wire:click="$set('form.stepPhotos.{{ $index }}', null)" aria-label="Annuler la nouvelle image de l'étape {{ $index + 1 }}" class="btn-line size-[50px] justify-center px-0 hover:bg-rose">
                                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="square"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                            </button>
                                        @elseif ($keptImage)
                                            <button type="button" wire:click="$set('form.stepImagePaths.{{ $index }}', null)" aria-label="Retirer l'image de l'étape {{ $index + 1 }}" class="btn-line size-[50px] justify-center px-0 hover:bg-rose">
                                                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="square"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                            </button>
                                        @endif
                                    </span>
                                </div>
                                <span wire:loading wire:target="form.stepPhotos.{{ $index }}" class="font-mono text-[15px] font-bold">envoi en cours…</span>
                                <x-site.field-error :for="'form.stepPhotos.'.$index" />
                            </li>
                        @endforeach
                    </ol>
                @endif

                {{-- Découpe dans la photo de la page : le navigateur découpe le rectangle tracé et l'envoie comme image de l'étape. --}}
                <dialog
                    wire:ignore
                    x-data="stepImageCropper"
                    x-on:open-step-cropper.window="open($event.detail.index)"
                    aria-labelledby="cropper-title"
                    class="m-auto w-[calc(100%-24px)] max-w-[980px] border-2 border-ink bg-white p-0 text-ink backdrop:bg-ink/60"
                >
                    <div class="flex flex-col gap-4 p-5 sm:p-7">
                        <div class="flex flex-col gap-1">
                            <h2 id="cropper-title" class="m-0 font-display text-[26px] leading-[1.1] font-extrabold font-stretch-112%">Image de l'étape <span x-text="stepIndex + 1"></span></h2>
                            <p class="m-0 font-hand text-[17px] leading-[1.8]">trace un rectangle autour de la photo de l'étape, avec le doigt ou la souris.</p>
                        </div>

                        <div class="flex flex-wrap gap-2" x-show="pages.length > 1">
                            <template x-for="(page, pageNumber) in pages" x-bind:key="page">
                                <button type="button" x-on:click="showPage(pageNumber)" x-bind:aria-pressed="pageNumber === pageIndex ? 'true' : 'false'" x-bind:class="pageNumber === pageIndex ? 'btn-on' : 'btn-line px-4.5'" class="min-h-[46px]">
                                    Page <span x-text="pageNumber + 1"></span>
                                </button>
                            </template>
                        </div>

                        <div class="flex justify-center bg-paper">
                            <div
                                x-ref="frame"
                                x-on:pointerdown="begin($event)"
                                x-on:pointermove="move($event)"
                                x-on:pointerup="end()"
                                x-on:pointercancel="end()"
                                class="relative inline-block cursor-crosshair touch-none select-none"
                            >
                                <img x-ref="page" x-bind:src="pages[pageIndex]" alt="" draggable="false" class="block max-h-[62vh] max-w-full">
                                <div
                                    x-show="selection"
                                    x-bind:style="selection && `left: ${selection.x * 100}%; top: ${selection.y * 100}%; width: ${selection.width * 100}%; height: ${selection.height * 100}%`"
                                    class="pointer-events-none absolute border-4 border-dashed border-rose bg-jaune/25 shadow-[0_0_0_9999px_rgb(20_20_20/0.45)]"
                                ></div>
                            </div>
                        </div>

                        <div class="flex flex-wrap justify-end gap-3">
                            <button type="button" x-on:click="$root.close()" class="btn-line min-h-[54px]">Annuler</button>
                            <button type="button" x-on:click="useSelection()" x-bind:disabled="! hasSelection()" class="btn-ink min-h-[54px] disabled:cursor-not-allowed disabled:opacity-50">
                                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="m5 12 5 5 9-10"/></svg>
                                Garder ce morceau
                            </button>
                        </div>
                    </div>
                </dialog>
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

            @php($chosenTags = $form->chosenTags())
            @php($chosenTagSlugs = array_map(fn (string $tagName): string => Str::slug($tagName), $chosenTags))
            @php($tagChoices = collect($existingTags)->concat($chosenTags)->unique(fn (string $tagName): string => Str::slug($tagName))->sortBy(fn (string $tagName): string => Str::slug($tagName))->values())
            <fieldset
                id="themes"
                class="m-0 flex flex-col gap-3 border-0 p-0"
                x-data="{
                    newTag: '',
                    sameTag(first, second) {
                        const key = (name) => name.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();

                        return key(first) === key(second);
                    },
                    toggle(name) {
                        const tags = this.$wire.form.tags ?? [];
                        const isChosen = tags.some((tag) => this.sameTag(tag, name));

                        this.$wire.$set('form.tags', isChosen ? tags.filter((tag) => ! this.sameTag(tag, name)) : [...tags, name]);
                    },
                    add() {
                        const name = this.newTag.trim();
                        const tags = this.$wire.form.tags ?? [];

                        if (name !== '' && ! tags.some((tag) => this.sameTag(tag, name))) {
                            this.$wire.$set('form.tags', [...tags, name]);
                        }

                        this.newTag = '';
                    },
                }"
            >
                <legend class="mb-1 p-0 text-xl font-extrabold">Des thèmes ? <span class="font-normal">(pas obligé)</span></legend>
                <p class="m-0 font-hand text-base leading-[1.9]">harry potter, noël, anniversaire… pour retrouver les recettes qui vont ensemble</p>
                @if ($tagChoices->isNotEmpty())
                    <div class="flex flex-wrap gap-2.5">
                        @foreach ($tagChoices as $tagName)
                            @php($isChosen = in_array(Str::slug($tagName), $chosenTagSlugs, true))
                            <button type="button" wire:key="tag-{{ Str::slug($tagName) }}" x-on:click="toggle(@js($tagName))" aria-pressed="{{ $isChosen ? 'true' : 'false' }}" @class(['min-h-[50px]', 'btn-on' => $isChosen, 'btn-line px-5' => ! $isChosen])>
                                {{ $tagName }}
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="flex flex-col gap-1.5">
                    <label for="nouveau-theme" class="font-mono text-[15px] font-bold">un nouveau thème</label>
                    <div class="flex flex-wrap gap-2.5">
                        <input id="nouveau-theme" type="text" x-model="newTag" x-on:keydown.enter.prevent="add()" maxlength="40" placeholder="Harry Potter" aria-invalid="{{ $errors->has('form.tags') || $errors->has('form.tags.*') ? 'true' : 'false' }}" class="{{ $inputClass }} h-[54px] min-w-0 flex-[1_1_220px] text-lg">
                        <button type="button" x-on:click="add()" class="btn-line min-h-[54px]">
                            <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="M12 4v16M4 12h16"/></svg>
                            Ajouter le thème
                        </button>
                    </div>
                </div>
                <x-site.field-error for="form.tags" />
                @foreach (array_keys($form->tags) as $tagIndex)
                    <x-site.field-error :for="'form.tags.'.$tagIndex" />
                @endforeach
            </fieldset>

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
