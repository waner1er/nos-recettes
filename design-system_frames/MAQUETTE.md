# La Boîte à Recettes — fiche de passation de la maquette

Maquette de référence : `Main.dc.html` (sommaire), `Recette.dc.html` (fiche recette), `Ajouter.dc.html` (formulaire).
Ces fichiers sont des prototypes au format du canvas de design : ils servent de **référence visuelle et fonctionnelle**, pas de code à copier tel quel. Le balisage (structure, styles inline, textes) est à reprendre en Blade + Tailwind ; la partie `<script type="text/x-dc">` décrit le comportement attendu.

## Direction graphique : « Imprimerie maison »

Esprit fanzine / risographie. Angles droits partout, filets noirs de 2 px, aplats d'encre qui se superposent (`mix-blend-mode: multiply`), trames de points, étiquettes légèrement de travers. Pas d'arrondis, pas d'ombres douces, pas de dégradés décoratifs.

### Couleurs

| Rôle | Valeur | Usage |
|---|---|---|
| Papier | `#F5F3EE` | fond de page |
| Blanc | `#FFFFFF` | champs, vignettes, onglets inactifs |
| Encre | `#141414` | texte, filets, boutons principaux |
| Texte secondaire | `#4D4A44` | compteurs, texte barré |
| Bleu Riso | `#0078BF` | gros numéros uniquement (≥ 24 px gras) — trop clair pour du petit texte sur papier |
| Rose fluo | `#FF48B0` | aplats, étiquettes (texte encre dessus), marge de la fiche bristol |
| Jaune | `#FFE800` | survol, surlignage, texte sur fond encre |
| Lignes bristol | `#B9D7EE` | lignes du formulaire |

Variantes possibles du bleu : vert sapin `#00838A`, violet `#765BA7`.

### Typographies

- Titres : **Anybody** (variable, axes `wdth` 50–150 et `wght`), graisse 800–900, `font-stretch: 112–125%`, interlignage serré (0.86–1.05).
- Texte : **Atkinson Hyperlegible Next** 400/700/800, 19–21 px.
- Étiquettes, quantités, compteurs : **Atkinson Hyperlegible Mono** 700, souvent en capitales avec `letter-spacing: 0.08em`.
- Notes manuscrites (« trouvée par… ») : **Playwrite FR Moderne** 400, avec un interlignage large (1.8–1.9).

Polices Google Fonts : à auto-héberger dans le projet plutôt que de charger fonts.googleapis.com (RGPD).

### Composants récurrents

- **Bouton principal** : fond encre, texte blanc, bordure 2 px encre, hauteur ≥ 56 px ; au survol fond jaune et texte encre.
- **Bouton secondaire** : fond blanc, bordure 2 px encre ; au survol fond jaune.
- **Bouton choisi** (catégorie, difficulté) : fond encre, texte jaune, `aria-pressed="true"`.
- **Onglets de catégorie** : posés sur un filet de 2 px, bordure basse absente ; l'onglet actif est plein (encre / jaune).
- **Étiquette « sticker »** : fond rose ou jaune, bordure 2 px encre, `rotate(-2deg … -5deg)`, mono capitales.
- **Difficulté** : 3 carrés de 11 px (pleins = niveau), toujours accompagnés du mot (Facile / Moyen / Défi).
- **Vignette collage** : carré 112 px bordé, un disque en trame de points + un carré pivoté en multiply + l'icône au trait encre par-dessus.
- **Focus clavier** : `outline: 3px solid #141414; outline-offset: 3px; box-shadow: 0 0 0 7px #FFE800`.

## Comportements à reproduire

### Sommaire (`Main.dc.html`)
- Recherche instantanée sur le titre, insensible aux accents (« crepe » trouve « Les crêpes »).
- Filtre par catégorie : Tout, Petit-déj, Plats, Desserts, Goûters, avec le nombre de résultats par onglet (compte qui tient compte de la recherche).
- État vide avec un lien vers le formulaire.
- Chaque ligne entière est un lien vers la fiche ; numéro sur 2 chiffres dans l'ordre d'ajout.
→ Composant Livewire (`wire:model.live.debounce` sur la recherche) ou Alpine.js si la liste est petite.

### Fiche recette (`Recette.dc.html`)
- Portions 1 à 12 avec boutons − / + : quantités recalculées (grammes arrondis à 5, œufs à l'unité, lait en cl).
- Ingrédients à cocher (barrés quand cochés) et compteur « x / 6 prêts ».
- Étapes à valider une par une (« C'est fait ! » / « Oups, pas encore »), surlignage jaune quand faite, message final quand tout est fait.
- Étape « Avec un adulte » mise en évidence (champ booléen par étape).
- Note de 1 à 5 étoiles.
→ Portions, cases et étapes : état local en Alpine.js (pas besoin d'aller-retour serveur). La note : à enregistrer en base.

### Formulaire (`Ajouter.dc.html`)
- Champs : nom, catégorie (boutons), difficulté (boutons), temps, nombre de personnes, qui l'a trouvée, où, ingrédients (un par ligne), étapes (une par ligne), photo facultative.
- Après envoi : tampon « Rangée ! » et lien vers le sommaire.
→ Livewire Form + `WithFileUploads`, validation côté serveur, messages d'erreur à placer sous chaque champ dans le même style.

## Modèle de données suggéré

`recipes` : `title`, `slug`, `category` (enum), `difficulty` (1–3), `duration` (texte), `rest_time` (texte, nullable), `servings` (int), `found_by`, `source`, `photo_path` (nullable), `is_favorite` (bool), `rating` (0–5).
`ingredients` : `recipe_id`, `position`, `quantity` (decimal, nullable), `unit`, `name`.
`steps` : `recipe_id`, `position`, `text`, `needs_adult` (bool).

Garder la quantité et l'unité séparées pour pouvoir recalculer les portions.

## Accessibilité (déjà dans la maquette, à conserver)

Contraste ≥ 4.5:1 pour le texte, cibles tactiles ≥ 48 px, vrais `<button>`, `<a>`, `<label>`, `fieldset`/`legend` pour les choix, `aria-pressed` sur les boutons à bascule, `aria-label` sur les boutons sans texte, décor en `aria-hidden`.
