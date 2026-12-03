<x-layouts::site title="Sommaire">
    @php($isStaticExport = (bool) config('site.static_export'))
    @php($canManage = auth()->check() && ! $isStaticExport)

    <div data-recipe-index>
        <div class="border-b-2 border-ink">
            <div
                class="label-mono mx-auto flex max-w-[1200px] flex-wrap justify-between gap-x-6 gap-y-2 px-4 py-3 text-sm sm:px-7">
                <span>Édition maison · Tome 1</span>
                <span>Trouvées · testées · gardées</span>
            </div>
        </div>

        <header class="relative overflow-hidden border-b-2 border-ink">
            <div aria-hidden="true"
                class="trame absolute -top-[90px] -right-[70px] hidden size-[440px] rounded-full mix-blend-multiply md:block">
            </div>
            <div aria-hidden="true"
                class="absolute top-[150px] right-[190px] hidden size-[250px] rotate-[11deg] bg-riso opacity-92 mix-blend-multiply md:block">
            </div>
            <div aria-hidden="true"
                class="absolute top-[270px] right-[70px] hidden size-[120px] rounded-full bg-jaune mix-blend-multiply md:block">
            </div>

            <div class="relative mx-auto flex max-w-[1200px] flex-col gap-7 px-4 pt-10 pb-10 sm:px-7 sm:pt-16 sm:pb-14">
                <h1 class="display-title m-0 text-[min(calc((100vw-32px)/7),60px)] sm:text-[clamp(60px,9.5vw,136px)] leading-[0.86]">La Boîte<br>à Recettes</h1>
                <p class="m-0 max-w-[560px] font-hand text-2xl leading-[1.7]">les recettes qu'on trouve, on les garde
                    ici</p>
                @unless ($isStaticExport)
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('recipes.create') }}" class="btn-ink min-h-[58px] px-6.5">
                            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="3" stroke-linecap="square">
                                <path d="M12 4v16M4 12h16" />
                            </svg>
                            Ajouter une recette
                        </a>
                        @if ($canManage)
                            <button type="button" data-import-open class="btn-line min-h-[58px] px-6">
                                <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.6" stroke-linecap="square">
                                    <path d="M12 4v11M7 10l5 5 5-5M5 20h14" />
                                </svg>
                                Importer une recette
                            </button>
                        @endif
                    </div>
                @endunless
            </div>
        </header>

        <main class="mx-auto flex max-w-[1200px] flex-col gap-9 px-4 pt-11 pb-10 sm:px-7">
            <x-site.status :message="session('status')" />

            <div class="flex max-w-[720px] flex-col gap-2.5">
                <label for="recherche" class="label-mono text-[15px]">Chercher une recette</label>
                <div class="relative">
                    <span class="pointer-events-none absolute top-1/2 left-5 flex -translate-y-1/2">
                        <svg aria-hidden="true" width="26" height="26" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2.5" stroke-linecap="square">
                            <circle cx="10.5" cy="10.5" r="6.5" />
                            <path d="m16 16 5 5" />
                        </svg>
                    </span>
                    <input id="recherche" type="search" data-search-input placeholder="crêpes, gâteau, pâtes…"
                        autocomplete="off"
                        class="box-border h-[68px] w-full border-2 border-ink bg-white pr-5 pl-15 text-[22px] text-ink">
                </div>
            </div>

            @if ($themes->isNotEmpty())
                <div class="flex flex-col gap-2.5">
                    <span id="themes-label" class="label-mono text-[15px]">Les thèmes</span>
                    <div role="group" aria-labelledby="themes-label" class="flex flex-wrap gap-2.5">
                        @foreach ($themes as $theme)
                            <button type="button" data-theme-filter="{{ $theme['slug'] }}" aria-pressed="false"
                                class="theme-filter btn-line min-h-[50px] rotate-1 even:-rotate-1">
                                {{ $theme['label'] }}
                                <span class="theme-count font-mono text-[15px] font-bold"
                                    data-theme-count>{{ $theme['count'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex flex-col">
                <div role="group" aria-label="Catégories"
                    class="flex flex-wrap items-end gap-2 sm:gap-1.5 sm:border-b-2 sm:border-ink sm:pl-2">
                    @foreach ($tabs as $tab)
                        <button type="button" data-category-tab="{{ $tab['slug'] }}"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            class="tab inline-flex cursor-pointer items-center gap-2.5 border-2 border-ink font-extrabold transition-colors">
                            {{ $tab['label'] }}
                            <span class="tab-count font-mono text-[15px] font-bold"
                                data-tab-count>{{ $tab['count'] }}</span>
                        </button>
                    @endforeach
                </div>

                <section aria-labelledby="sommaire" class="flex flex-col">
                    <div class="flex flex-wrap items-baseline justify-between gap-2 px-2 pt-7 pb-3.5">
                        <h2 id="sommaire" class="m-0 font-display text-3xl font-extrabold font-stretch-115%">Sommaire
                        </h2>
                        <span class="font-mono text-[15px] font-bold tracking-[0.06em] uppercase" aria-live="polite"
                            data-results-count>
                            {{ $recipes->isEmpty() ? 'Aucune recette' : $recipes->count() . ' ' . Str::plural('recette', $recipes->count()) }}
                        </span>
                    </div>

                    <ol class="m-0 list-none border-t-2 border-ink p-0" data-results
                        @if ($recipes->isEmpty()) hidden @endif>
                        @foreach ($recipes as ['recipe' => $recipe, 'number' => $number, 'searchKey' => $searchKey])
                            <li class="flex items-center border-b-2 border-ink" data-recipe data-search="{{ $searchKey }}"
                                data-category="{{ $recipe->category->slug }}"
                                data-themes="{{ $recipe->tags->pluck('slug')->implode(' ') }}">
                                <a href="{{ route('recipes.show', $recipe) }}"
                                    class="group flex min-w-0 flex-1 flex-wrap items-center gap-x-7 gap-y-4 px-2 py-5 text-ink no-underline transition-colors hover:bg-jaune max-sm:grid max-sm:grid-cols-[80px_minmax(0,1fr)] max-sm:items-start max-sm:gap-x-4 max-sm:gap-y-1.5 max-sm:py-4">
                                    <span aria-hidden="true"
                                        class="w-[88px] font-display text-[46px] leading-none font-black font-stretch-120% text-riso max-sm:col-start-2 max-sm:row-start-1 max-sm:w-auto max-sm:text-[30px]">{{ $number }}</span>

                                    <x-site.thumbnail :recipe="$recipe" class="max-sm:col-start-1 max-sm:row-span-3 max-sm:row-start-1 max-sm:size-20" />

                                    <span class="flex min-w-0 flex-[1_1_300px] flex-col gap-1.5 max-sm:col-start-2">
                                        <span class="flex flex-wrap items-center gap-x-3.5 gap-y-2.5">
                                            <h3
                                                class="m-0 font-display text-[32px] leading-[1.05] font-extrabold font-stretch-112% text-balance max-sm:text-[24px]">
                                                {{ $recipe->title }}</h3>
                                            @if ($recipe->is_favorite)
                                                <span class="sticker -rotate-4 bg-rose">Coup de cœur</span>
                                            @endif
                                            @foreach ($recipe->tags as $tag)
                                                <span class="sticker rotate-2 bg-jaune">{{ $tag->name }}</span>
                                            @endforeach
                                        </span>
                                    </span>

                                    <span
                                        class="flex min-w-[190px] flex-col items-start gap-2 font-mono text-[15px] font-bold tracking-[0.05em] uppercase max-sm:col-start-2 max-sm:min-w-0 max-sm:flex-row max-sm:flex-wrap max-sm:items-center max-sm:gap-x-3 max-sm:pt-1 max-sm:text-[13px]">
                                        <span
                                            class="border-2 border-ink bg-white px-2.5 py-0.5">{{ $recipe->category->name }}</span>
                                        <span class="inline-flex flex-wrap items-center gap-x-3 gap-y-1">
                                            @if ($recipe->duration_label)
                                                <span class="whitespace-nowrap">{{ $recipe->duration_label }}</span>
                                                <span aria-hidden="true" class="max-sm:hidden">·</span>
                                            @endif
                                            <x-site.difficulty :difficulty="$recipe->difficulty" />
                                        </span>
                                    </span>

                                    <svg class="transition-transform group-hover:translate-x-1.5 max-sm:hidden" aria-hidden="true"
                                        width="34" height="34" viewBox="0 0 24 24" fill="none"
                                        stroke="currentColor" stroke-width="2.4" stroke-linecap="square">
                                        <path d="M4 12h15M13 6l6 6-6 6" />
                                    </svg>
                                </a>

                                @if ($canManage)
                                    <button type="button" data-delete-recipe
                                        data-action="{{ route('recipes.destroy', $recipe) }}"
                                        data-title="{{ $recipe->title }}"
                                        aria-label="Supprimer « {{ $recipe->title }} »"
                                        class="btn-line mx-2 size-[52px] shrink-0 justify-center px-0 hover:bg-rose">
                                        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none"
                                            stroke="currentColor" stroke-width="2.4" stroke-linecap="square">
                                            <path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6" />
                                        </svg>
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    </ol>

                    <div class="flex flex-col items-start gap-4 border-2 border-dashed border-ink bg-white px-6 py-12"
                        data-empty @if ($recipes->isNotEmpty()) hidden @endif>
                        <p class="m-0 font-display text-3xl leading-[1.1] font-extrabold font-stretch-112%">Pas encore
                            de recette comme ça.</p>
                        @if ($isStaticExport)
                            <p class="m-0 font-hand text-[19px] leading-[1.8]">essaie un autre mot !</p>
                        @else
                            <p class="m-0 font-hand text-[19px] leading-[1.8]">essaie un autre mot, ou ajoute-la à la
                                boîte !</p>
                            <a href="{{ route('recipes.create') }}" class="btn-ink min-h-14">Ajouter une recette</a>
                        @endif
                    </div>
                </section>
            </div>
        </main>

        @if ($canManage)
            <dialog data-delete-dialog aria-labelledby="delete-dialog-title"
                class="m-auto w-[calc(100%-32px)] max-w-[520px] border-2 border-ink bg-white p-0 text-ink backdrop:bg-ink/60">
                <div class="flex flex-col gap-5 p-7">
                    <h2 id="delete-dialog-title"
                        class="m-0 font-display text-[30px] leading-[1.05] font-extrabold font-stretch-112%">
                        Supprimer « <span data-delete-title></span> » ?
                    </h2>
                    <p class="m-0 font-hand text-[19px] leading-[1.8]">la fiche, ses ingrédients et ses étapes partent
                        à la poubelle. pas de retour possible !</p>
                    <div class="flex flex-wrap justify-end gap-3">
                        <form method="dialog">
                            <button type="submit" autofocus class="btn-line min-h-[54px]">Garder la fiche</button>
                        </form>
                        <form method="POST" data-delete-form>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ink min-h-[54px] hover:bg-rose">Supprimer</button>
                        </form>
                    </div>
                </div>
            </dialog>
        @endif

        @if ($canManage)
            <dialog data-import-dialog aria-labelledby="import-dialog-title"
                @if ($errors->import->any()) data-open-on-load @endif
                class="m-auto w-[calc(100%-32px)] max-w-[600px] border-2 border-ink bg-white p-0 text-ink backdrop:bg-ink/60">
                <form method="POST" action="{{ route('recipes.import') }}" enctype="multipart/form-data"
                    data-import-form class="flex flex-col gap-6 p-7">
                    @csrf
                    <div class="flex flex-col gap-2">
                        <h2 id="import-dialog-title"
                            class="m-0 font-display text-[30px] leading-[1.05] font-extrabold font-stretch-112%">
                            Importer une recette</h2>
                        <p class="m-0 font-hand text-[19px] leading-[1.8]">donne une seule source : on remplit la fiche,
                            tu n'as plus qu'à vérifier.</p>
                    </div>

                    @error('source', 'import')
                        <p role="alert" class="m-0 border-2 border-ink bg-rose px-4 py-3 font-bold">{{ $message }}</p>
                    @enderror

                    <div class="flex flex-col gap-2">
                        <label for="import-url" class="text-lg font-extrabold">L'adresse d'une page</label>
                        <input id="import-url" name="url" type="url" value="{{ old('url') }}"
                            placeholder="https://…" autocomplete="off"
                            class="field-input h-[54px] text-lg">
                        @error('url', 'import')
                            <span class="font-bold text-riso">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="import-file" class="text-lg font-extrabold">ou un fichier : la page enregistrée
                            (Ctrl+S), un PDF, ou la photo de la recette (plusieurs si elle tient sur plusieurs
                            pages)</label>
                        <input id="import-file" name="files[]" type="file" multiple
                            accept=".html,.htm,text/html,application/pdf,image/*"
                            class="border-2 border-dashed border-ink bg-paper px-4 py-3 text-base">
                        @error('files*', 'import')
                            <span class="font-bold text-riso">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="import-text" class="text-lg font-extrabold">ou son texte, copié-collé</label>
                        <textarea id="import-text" name="text" rows="4"
                            placeholder="Crêpes&#10;Pour 4 personnes&#10;Ingrédients : …"
                            class="box-border resize-y border-2 border-ink bg-white px-4 py-2 text-lg text-ink">{{ old('text') }}</textarea>
                        @error('text', 'import')
                            <span class="font-bold text-riso">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex flex-wrap justify-end gap-3">
                        <button type="submit" formmethod="dialog" formnovalidate class="btn-line min-h-[54px]">Annuler</button>
                        <button type="submit" data-import-submit class="btn-ink min-h-[54px]">Lire la recette</button>
                    </div>
                </form>
            </dialog>
        @endif

        <footer class="border-t-2 border-ink">
            <div
                class="mx-auto flex max-w-[1200px] flex-wrap justify-between gap-x-8 gap-y-3 px-4 pt-6 pb-10 font-mono text-[15px] font-bold tracking-[0.04em] sm:px-7">
                <span>Fait à la maison</span>
                <span class="inline-flex items-center gap-2.5"><span aria-hidden="true"
                        class="size-3.5 border-2 border-ink bg-rose"></span>Four, poêle, couteau : on appelle un
                    adulte</span>
            </div>
        </footer>
    </div>
</x-layouts::site>
