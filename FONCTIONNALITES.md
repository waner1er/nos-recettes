# Fonctionnalités de La Boîte à Recettes

Ce fichier recense ce que fait le site et où chaque fonctionnalité vit dans le code.
Il se met à jour à chaque nouvelle fonctionnalité.

Pour la cible, le ton et les principes du produit, voir `PRODUCT.md`. Pour le visuel, voir `DESIGN.md` et `design-system_frames/`.

## Vue d'ensemble

- **Site local** (Laravel + Livewire, connecté) : on y range, corrige, note et supprime les recettes.
- **Site public** (HTML/CSS/JS statique sur GitHub Pages) : lecture seule, sans serveur. Tout ce qui bouge sur la page (recherche, filtres, portions, étapes) tourne en JavaScript (`resources/js/site.js`), pour que le site exporté se comporte comme le site local.

## Le sommaire (page d'accueil)

| Fonctionnalité | Où |
| --- | --- |
| Liste des recettes publiées, numérotées dans l'ordre d'ajout | `RecipeController::index`, `resources/views/recipes/index.blade.php` |
| Recherche sans tenir compte des accents | `data-search` sur chaque ligne, `setUpRecipeIndex` dans `site.js` |
| Onglets de catégorie avec compteurs | `Category`, `data-category-tab` |
| **Filtres de thème** (ex. « Harry Potter ») avec compteurs, combinés à la recherche et aux catégories ; un second clic retire le filtre | `themes` dans `RecipeController::index`, `data-theme-filter` / `data-themes`, `site.js` |
| Lien direct vers un thème : `index.html#theme-harry-potter` | `themeFromHash` dans `site.js` |
| Importer une recette (adresse web, page enregistrée, PDF, une ou plusieurs photos de pages, texte collé), connecté | `RecipeImportController`, `App\Actions\ImportRecipe`, `App\Support\RecipeImport\*` |
| Supprimer une fiche, connecté (avec sa photo, les images de ses étapes et les thèmes qui n'ont plus de recette) | `RecipeController::destroy` |

## La fiche recette

| Fonctionnalité | Où |
| --- | --- |
| Portions de 1 à 12 avec quantités recalculées (grammes arrondis à 5, œufs à l'unité, cuillères au quart ou à la demie, pincées fixes) | `Ingredient::roundingStep`, `setUpRecipeCard` dans `site.js` |
| Ingrédients à cocher, étapes à valider une par une | `site.js` |
| Mention « Avec un adulte : ça chauffe ! » sur certaines étapes | `steps.needs_adult` |
| **Image d'étape** : affichée sous le texte de l'étape ; sans image, rien n'est réservé | `steps.image_path`, `Step::image_url`, `recipes/show.blade.php` |
| **Thèmes** en étiquettes jaunes, qui renvoient au sommaire filtré | `Recipe::tags`, `recipes/show.blade.php` |
| Photo du plat, astuce des petits chefs, note de 0 à 5 (connecté pour noter) | `recipes.image_path`, `recipes.tip`, `RecipeRatingController` |

## Ajouter ou modifier une recette (connecté)

Une seule vue sert aux deux : `resources/views/livewire/recipes/form.blade.php`, avec la logique dans `App\Livewire\Forms\RecipeForm` et les composants `Recipes\Create` / `Recipes\Edit`.

| Fonctionnalité | Où |
| --- | --- |
| Ingrédients : un par ligne, découpés en quantité / unité / nom (« 250 g de farine ») | `Ingredient::parseLine` |
| Étapes : une par ligne | `RecipeForm::stepTexts` |
| **Images d'étapes** : sous les étapes, une ligne par étape avec « Ajouter / Changer » et une croix pour retirer. L'image suit le **numéro** de l'étape | `RecipeForm::$stepPhotos`, `$stepImagePaths`, `keptStepImage`, rangées dans `storage/app/public/recipes/etapes` |
| **Découper l'image d'une étape dans la photo d'une page** : « Prendre dans la page » ouvre la page (venue de l'import ou ajoutée dans le formulaire), on trace un rectangle, le navigateur découpe le morceau et l'envoie comme image de l'étape | `RecipeForm::$pagePhotoPaths`, `$pageUploads`, `pagePhotoUrls`, `resources/js/step-image-cropper.js` |
| **Thèmes** : boutons des thèmes existants + champ « un nouveau thème » (8 au plus, 40 caractères) | `RecipeForm::$tags`, `App\Actions\SaveRecipeTags` |
| Alerte quand une recette ressemble à une fiche déjà rangée | `RecipeForm::similarRecipes` |
| En modification, la mention « avec un adulte » reste sur les étapes dont le texte n'a pas changé | `UpdateRecipe::keepAdultFlags` |

Enregistrement : `App\Actions\CreateRecipe` et `App\Actions\UpdateRecipe`, qui passent par `SaveRecipeContents` (ingrédients, étapes, ménage des images d'étapes devenues inutiles) et `SaveRecipeTags` (thèmes créés au besoin, thèmes vides supprimés).

## Import d'une photo de livre ou de magazine

Tout se fait sur la machine, sans IA ni service extérieur.

1. **Remise droite** : les téléphones enregistrent souvent la photo couchée (donnée EXIF « orientation »). Une copie droite est faite avec GD avant la lecture (`ImportRecipe::uprightCopy`).
2. **Lecture** du texte par Tesseract en français, page après page, dans l'ordre d'envoi.
3. **Recollage des lignes** coupées par la mise en page et retrait des débris de lecture (`WrappedLines`).
4. **Découpage** en titre (gros titre en majuscules), ingrédients (y compris « Sucre glace » sans quantité juste sous un ingrédient), étapes ; la liste « Matériel » est ignorée (`PlainTextRecipeParser`).
5. Les **photos des pages** sont gardées dans `storage/app/public/recipes/imports/pages` pour y découper les images des étapes dans le formulaire.

## Données

| Table | Contenu |
| --- | --- |
| `categories` | Petit-déj, Plats, Desserts, Goûters, Bases (ordre via `sort_order`) |
| `recipes` | titre, slug, catégorie, durée, repos, portions, difficulté, astuce, photo, coup de cœur, note, date de publication |
| `ingredients` | position, quantité, unité, nom |
| `steps` | position, texte, `needs_adult`, `image_path` |
| `tags` + `recipe_tag` | thèmes libres (nom, slug) et leur lien avec les recettes |

## Publier

| Commande | Rôle |
| --- | --- |
| `php artisan site:export` | Écrit le site statique dans `dist/` (pages, CSS/JS, photos et images d'étapes), avec des liens relatifs |
| `php artisan site:publish` | Commit + push du code, puis export et push sur la branche `gh-pages` ; aussi lancé par le bouton de publication du site local (`StartSitePublication`) |
| `php artisan user:create` | Crée un compte de la famille |

## Limites connues

- Import photo : sur une page en plusieurs colonnes, Tesseract mélange parfois des étapes voisines ou en saute une ; le titre manuscrit des livres n'est pas toujours lu. La fiche importée se relit toujours avant d'être rangée.
- Les photos de pages gardées par l'import ne sont jamais effacées, même une fois la fiche rangée.
- Le formulaire n'a pas de champ pour l'astuce des petits chefs ni pour cocher « avec un adulte ».
- L'unité « c. à s. » n'est pas reconnue (seulement « c. à soupe ») : la quantité reste juste, mais « c. à s. » s'affiche avec le nom de l'ingrédient.
- La découpe dans la page se fait au doigt ou à la souris, pas au clavier.

- Les images d'étapes suivent le numéro de l'étape. Si on insère une ligne au milieu des étapes, les images suivantes se décalent : la liste sous les étapes le montre tout de suite, il suffit de les rechanger.
- Le formulaire ne permet pas encore de cocher « avec un adulte » sur une étape : la mention se pose à la création par le seeder ou en base, puis se conserve tant que le texte de l'étape ne change pas.
