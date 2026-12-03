# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Primary: the children of the family, independent readers aged 9 to 12.** They read a recipe on their own and follow it step by step in the kitchen, usually on a tablet or phone propped on the counter. An adult steps in for the oven, the hob and knives.
- **The parent ("Papa")** files recipes and rates them from the local site, and cooks alongside the children.
- **Anyone on the web.** The published site is public: relatives, friends, school mates, or a stranger who finds it. They read and cook; they cannot add or change anything.

## Product Purpose

"La Boîte à Recettes" is a family recipe box: the recipes the family finds (in Mamie's notebook, a book, a website, at school) are tested and kept in one place. The site lets a child find a recipe quickly, scale it to the number of people, gather the ingredients and work through the steps without losing their place.

Success: a 9-12-year-old cooks a recipe from start to finish on their own, calling an adult exactly at the steps that need one.

## Positioning

A recipe box made by and for a family with children, not a recipe site for adults. Every recipe carries who found it and where, a kid-level difficulty, a "tip for little chefs", and explicit "with an adult" steps. It is published as a static site: nothing online can be edited or hacked.

## Operating Context

- **In the kitchen:** a device on the counter, hands busy or floury, reading at arm's length; children tick ingredients as they take them out and validate steps one by one.
- **Filing a recipe:** done on the local Laravel site (`php artisan serve`), signed in, through the "Nouvelle recette" form (one ingredient per line, one step per line, optional photo). Rating ("Notre note") is also local only.
- **Publishing:** `npm run build` then `php artisan site:export` writes a pure HTML/CSS/JS site to `dist/`, which is pushed to GitHub Pages by hand. Only published recipes are exported.

## Capabilities and Constraints

- Summary with accent-insensitive search on the title and category tabs (Petit-déj, Plats, Desserts, Goûters) with live counts; numbered cards in order of addition.
- Recipe card: servings 1 to 12 with recalculated quantities (grams rounded to 5, eggs to the unit, pinches fixed), ingredients to tick, steps to validate, "with an adult" steps, a 0-5 rating, an optional tip and photo, an optional image per step (no empty frame when a step has none).
- Themes ("thèmes"): free tags such as "Harry Potter" or "Noël", shown as yellow stickers on the card and offered as filters on the summary (`#theme-<slug>` links land on the filtered summary).
- Feature-by-feature map of the code: `FONCTIONNALITES.md`.
- The public site must work without any server: all interactions run in plain client-side JavaScript; no forms, accounts or writes online.
- Relative URLs only: the export must work at a domain root or in a GitHub Pages sub-folder.
- Fonts are self-hosted (GDPR); no third-party requests from the public site.
- Terminology: "recette", "fiche", "boîte", "étape", "Coup de cœur", "Avec un adulte", difficulty "Facile / Moyen / Défi".
- Open: the GitHub Pages repository and its update workflow are not set up yet.

## Brand Commitments

- Name: **La Boîte à Recettes**, "Édition maison · Tome 1".
- Voice: French, addressing the child with "tu", short and warm, playful without being babyish ("C'est fait !", "Oups, pas encore", "Rangée ! Bravo les chefs.", "Four, poêle, couteau : on appelle un adulte").
- The approved mockups and hand-off notes in `design-system_frames/` (`Main`, `Recette`, `Ajouter` and `MAQUETTE.md`) are the binding visual reference.
- **Privacy: real first names of the children never appear online.** "Trouvée par…" and the footer credits use nicknames or initials only.

## Evidence on Hand

- Eight real family recipes with full ingredients, steps and tips, seeded from the mockup (`database/seeders/RecipeSeeder.php`); the "found by" values there ("Léa", "Tom") are placeholders to replace with the family's nicknames.
- No recipe photos yet; no testimonials, audience figures or press. Do not invent any.

## Product Principles

1. **A child can do it alone.** Every screen is readable and usable by a 9-12-year-old without help; the adult is called in by the recipe, not by the interface.
2. **Safety is explicit.** Heat and blades are always flagged at the step that needs an adult, never buried in prose.
3. **Hands-busy kitchen use first.** Big targets, state that survives a glance away (ticked ingredients, validated steps), nothing that needs precision.
4. **Nothing online to break.** The public site is static and read-only; anything that writes stays on the family's local machine.
5. **The family's voice, not a publisher's.** Who found it, where, and what we thought of it matter as much as the recipe.

## Accessibility & Inclusion

- Readers aged 9-12: plain short sentences, hyperlegible typefaces, generous text sizes.
- Text contrast at least 4.5:1; touch targets at least 48 px; real `<button>`, `<a>`, `<label>`; `fieldset`/`legend` for choices; `aria-pressed` on toggles; `aria-label` on icon-only buttons; decoration `aria-hidden`.
- Keyboard focus always visible.
