<x-layouts::site :title="$recipe->title">
    @php($canRate = auth()->check() && ! config('site.static_export'))
    @php($canEdit = $canRate)

    <div data-recipe-card data-base-servings="{{ $recipe->servings }}">
        <x-site.top-bar />

        <header class="relative overflow-hidden border-b-2 border-ink">
            <div aria-hidden="true" class="trame absolute top-10 right-10 hidden size-[360px] rounded-full md:block"></div>
            <div aria-hidden="true" class="absolute top-[180px] right-[200px] hidden size-[230px] -rotate-8 bg-jaune mix-blend-multiply md:block"></div>
            @if ($recipe->image_url)
                <img aria-hidden="true" src="{{ $recipe->image_url }}" alt="" class="absolute top-[110px] right-[130px] hidden size-[240px] rotate-3 border-2 border-ink object-cover md:block">
            @else
                <div aria-hidden="true" class="absolute top-[120px] right-[150px] hidden size-[220px] items-center justify-center text-ink md:flex">
                    <x-site.recipe-icon :icon="$recipe->icon" :size="210" :stroke-width="1.1" />
                </div>
            @endif

            <div class="relative mx-auto flex max-w-[1200px] flex-col gap-5.5 px-4 py-12 sm:px-7">
                @if (in_array(session('recipe-saved'), ['created', 'updated'], true))
                    @php($wasCreated = session('recipe-saved') === 'created')
                    <div role="status" class="flex flex-wrap items-center gap-x-5 gap-y-3 self-start border-2 border-ink bg-white px-5 py-4">
                        <span class="inline-block -rotate-5 border-4 border-ink bg-rose px-4 py-2 font-display text-[28px] leading-none font-black font-stretch-125% uppercase">{{ $wasCreated ? 'Rangée !' : 'Corrigée !' }}</span>
                        <span class="text-xl font-bold">{{ $wasCreated ? 'La recette est dans la boîte. Bravo les chefs.' : 'La fiche est à jour.' }}</span>
                    </div>
                @endif
                <div class="label-mono flex flex-wrap items-center gap-x-4 gap-y-3 text-[15px]">
                    <span class="font-display text-[40px] font-black font-stretch-120% tracking-normal text-riso">{{ $number }}</span>
                    <span class="border-2 border-ink bg-white px-2.5 py-0.5">{{ $recipe->category->name }}</span>
                    @if ($recipe->is_favorite)
                        <span class="inline-block -rotate-4 border-2 border-ink bg-rose px-2.5 py-0.75">Coup de cœur</span>
                    @endif
                    @foreach ($recipe->tags as $tag)
                        <a href="{{ route('home') }}#theme-{{ $tag->slug }}" class="inline-block rotate-2 border-2 border-ink bg-jaune px-2.5 py-0.75 text-ink no-underline transition-colors hover:bg-white"><span class="sr-only">Thème : </span>{{ $tag->name }}</a>
                    @endforeach
                </div>
                <h1 class="display-title m-0 max-w-[900px] text-[clamp(34px,6vw,84px)] leading-[0.92] text-balance">{{ $recipe->title }}</h1>
                @if ($recipe->image_url)
                    {{-- Sur ordinateur la photo est collée dans l'en-tête ; sur téléphone elle vient sous le titre. --}}
                    <img src="{{ $recipe->image_url }}" alt="" class="aspect-[4/3] w-full max-w-[460px] -rotate-1 border-2 border-ink object-cover md:hidden">
                @endif
                @if ($canEdit)
                    <a href="{{ route('recipes.edit', $recipe) }}" class="btn-line min-h-[50px] self-start">
                        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"><path d="M4 20h4L19 9l-4-4L4 16z"/></svg>
                        Modifier la fiche
                    </a>
                @endif
            </div>
        </header>

        <section aria-label="En bref" class="border-b-2 border-ink bg-white">
            <div class="mx-auto flex max-w-[1200px] flex-wrap">
                @if ($recipe->duration_label)
                    <div class="flex flex-[1_1_240px] flex-col gap-1 border-b-2 border-ink px-7 py-5.5 sm:border-r-2 sm:border-b-0">
                        <span class="label-mono text-sm">Temps</span>
                        <span class="font-display text-[28px] leading-[1.15] font-extrabold font-stretch-110%">
                            {{ $recipe->duration_label }}
                            @if ($recipe->rest_label)
                                <span class="text-xl">+ {{ $recipe->rest_label }} de repos</span>
                            @endif
                        </span>
                    </div>
                @endif
                <div class="flex flex-[1_1_200px] flex-col gap-1 border-b-2 border-ink px-7 py-5.5 sm:border-r-2 sm:border-b-0">
                    <span class="label-mono text-sm">Niveau</span>
                    <x-site.difficulty :difficulty="$recipe->difficulty" :size="16" class="gap-3 font-display text-[28px] leading-[1.15] font-extrabold font-stretch-110%" />
                </div>
                <div class="flex flex-[1_1_300px] flex-col gap-1.5 px-7 py-4">
                    <span id="portions-label" class="label-mono text-sm">Pour combien ?</span>
                    <div role="group" aria-labelledby="portions-label" class="flex items-center gap-3.5">
                        <button type="button" aria-label="Une personne de moins" data-servings-less class="btn-line size-[52px] justify-center px-0 disabled:cursor-not-allowed disabled:opacity-50">
                            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="M5 12h14"/></svg>
                        </button>
                        <span aria-live="polite" class="min-w-[130px] text-center font-display text-[28px] font-extrabold font-stretch-110%"><span data-servings>{{ $recipe->servings }}</span> pers.</span>
                        <button type="button" aria-label="Une personne de plus" data-servings-more class="btn-ink size-[52px] justify-center px-0 disabled:cursor-not-allowed disabled:opacity-50">
                            <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="M12 5v14M5 12h14"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <main class="mx-auto flex max-w-[1200px] flex-wrap items-start gap-11 px-4 pt-11 pb-16 sm:px-7">
            <section aria-labelledby="t-ingr" class="flex min-w-0 flex-[1_1_340px] flex-col gap-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b-2 border-ink pb-2.5">
                    <h2 id="t-ingr" class="m-0 font-display text-[32px] font-extrabold font-stretch-115%">Ingrédients</h2>
                    <span class="font-mono text-[15px] font-bold"><span data-ready-count>0</span> / {{ $ingredients->count() }} prêts</span>
                </div>
                <p class="m-0 font-hand text-[17px] leading-[1.9]">coche ce que tu as déjà sorti</p>
                <ul class="m-0 flex list-none flex-col p-0">
                    @foreach ($ingredients as ['ingredient' => $ingredient, 'step' => $roundingStep])
                        <li class="border-b-2 border-dashed border-ink">
                            <label class="ingredient flex min-h-[60px] cursor-pointer items-center gap-4 px-2 py-1.5 transition-colors hover:bg-jaune max-sm:gap-3 max-sm:px-1">
                                <input type="checkbox" data-ingredient-check class="m-0 size-7 shrink-0 accent-ink">
                                <span class="min-w-[86px] shrink-0 font-mono text-lg font-bold max-sm:min-w-[68px]" @if ($roundingStep !== null) data-quantity="{{ $ingredient->quantity }}" data-step="{{ $roundingStep }}" data-unit="{{ $ingredient->unit }}" @endif>{{ $ingredient->quantityLabel() }}</span>
                                <span class="ingredient-name text-xl decoration-2">{{ $ingredient->name }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>

                @if ($recipe->tip)
                    <aside class="relative mt-6 -rotate-[1.5deg] border-2 border-ink bg-jaune px-6 pt-7.5 pb-5.5">
                        <span aria-hidden="true" class="absolute -top-3.5 left-1/2 -ml-[55px] h-[26px] w-[110px] rotate-3 border border-ink/25 bg-white/70"></span>
                        <strong class="label-mono mb-1.5 block text-sm">L'astuce des petits chefs</strong>
                        <span>{{ $recipe->tip }}</span>
                    </aside>
                @endif
            </section>

            <section aria-labelledby="t-etapes" class="flex min-w-0 flex-[999_1_480px] flex-col gap-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2 border-b-2 border-ink pb-2.5">
                    <h2 id="t-etapes" class="m-0 font-display text-[32px] font-extrabold font-stretch-115%">Étapes</h2>
                    <span class="font-mono text-[15px] font-bold"><span data-done-count>0</span> / {{ $recipe->steps->count() }} faites</span>
                </div>

                <ol class="m-0 flex list-none flex-col p-0">
                    @foreach ($recipe->steps as $step)
                        <li class="step flex items-start gap-5.5 border-b-2 border-dashed border-ink py-5.5 max-sm:gap-3.5" data-recipe-step>
                            <span aria-hidden="true" class="step-number w-16 shrink-0 font-display text-[54px] leading-[0.9] font-black font-stretch-120% text-riso max-sm:w-10 max-sm:text-[40px]">{{ $loop->iteration }}</span>
                            <span aria-hidden="true" class="step-check mr-2 size-14 shrink-0 -rotate-6 items-center justify-center bg-ink text-jaune max-sm:mr-0 max-sm:size-10">
                                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="m5 12 5 5 9-10"/></svg>
                            </span>

                            <div class="flex min-w-0 grow flex-col gap-3">
                                <p class="m-0 text-[21px] leading-normal max-sm:text-[19px]">
                                    <span class="sr-only">Étape {{ $loop->iteration }}<span class="step-done-label">, terminée</span> : </span>
                                    <span class="step-text">{{ $step->text }}</span>
                                </p>
                                @if ($step->image_url)
                                    <img src="{{ $step->image_url }}" alt="" loading="lazy" class="w-full max-w-[420px] -rotate-1 border-2 border-ink object-cover">
                                @endif
                                @if ($step->needs_adult)
                                    <span class="inline-flex -rotate-2 items-center gap-2.5 self-start border-2 border-ink bg-rose px-3.5 py-1.5 text-lg font-extrabold">
                                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c1 3 5 5 5 10a5 5 0 0 1-10 0c0-2 1-3.5 2-4.5 0 2 1 3 2 3 0-3-1-5 1-8.5z"/></svg>
                                        Avec un adulte : ça chauffe !
                                    </span>
                                @endif
                                <button type="button" data-step-toggle class="step-todo-button btn-line min-h-[50px] self-start text-lg">
                                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="square"><path d="m5 12 5 5 9-10"/></svg>
                                    C'est fait !
                                </button>
                                <button type="button" data-step-toggle class="step-undo-button btn-line min-h-[50px] self-start border-dashed bg-transparent text-lg">
                                    Oups, pas encore
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ol>

                <div role="status" class="self-start">
                    <div hidden data-all-done class="mt-2 -rotate-2 bg-ink px-6.5 py-4.5 font-display text-[32px] leading-[1.1] font-black font-stretch-115% text-jaune">C'est prêt, bon appétit !</div>
                </div>

                <div id="note" class="mt-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-3 border-t-2 border-ink pt-5">
                    <div class="flex flex-col gap-0.5">
                        <span id="note-label" class="label-mono text-sm">Notre note</span>
                        <span class="font-hand text-[19px] leading-[1.9]">{{ $recipe->ratingLabel() }}</span>
                    </div>
                    @if ($canRate)
                        <form method="POST" action="{{ route('recipes.rate', $recipe) }}" role="group" aria-labelledby="note-label" class="flex gap-1.5">
                            @csrf
                            @foreach (range(1, App\Models\Recipe::MAX_RATING) as $star)
                                <button type="submit" name="rating" value="{{ $star }}" aria-label="{{ $star }} {{ Str::plural('étoile', $star) }} sur 5" aria-pressed="{{ $star === $recipe->rating ? 'true' : 'false' }}" class="btn-line size-[54px] justify-center px-0">
                                    <x-site.star :on="$star <= $recipe->rating" />
                                </button>
                            @endforeach
                        </form>
                    @else
                        <div class="flex gap-1.5" role="img" aria-label="{{ $recipe->rating }} {{ Str::plural('étoile', $recipe->rating) }} sur 5">
                            @foreach (range(1, App\Models\Recipe::MAX_RATING) as $star)
                                <span aria-hidden="true" class="flex size-[54px] items-center justify-center border-2 border-ink bg-white">
                                    <x-site.star :on="$star <= $recipe->rating" />
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        </main>
    </div>
</x-layouts::site>
