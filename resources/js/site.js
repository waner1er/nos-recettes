import { stepImageCropper } from './step-image-cropper';

/*
 * Interactions du site public, sans dépendance ni appel serveur :
 * elles fonctionnent à l'identique sur le site local et dans l'export statique.
 */

const normalize = (value) => value
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .replace(/œ/gi, 'oe')
    .replace(/æ/gi, 'ae')
    .toLowerCase()
    .replace(/\s+/g, ' ')
    .trim();

const pluralizeRecipes = (count) => {
    if (count === 0) {
        return 'Aucune recette';
    }

    return count === 1 ? '1 recette' : `${count} recettes`;
};

/**
 * Sommaire : recherche insensible aux accents, onglets de catégorie et filtres de thème,
 * qui se combinent, avec des compteurs tenus à jour.
 */
function setUpRecipeIndex(root) {
    const searchInput = root.querySelector('[data-search-input]');
    const tabs = [...root.querySelectorAll('[data-category-tab]')];
    const themeFilters = [...root.querySelectorAll('[data-theme-filter]')];
    const items = [...root.querySelectorAll('[data-recipe]')];
    const results = root.querySelector('[data-results]');
    const empty = root.querySelector('[data-empty]');
    const resultsCount = root.querySelector('[data-results-count]');

    let category = '';
    let theme = '';

    const isInCategory = (item, slug) => slug === '' || item.dataset.category === slug;
    const hasTheme = (item, slug) => slug === '' || item.dataset.themes.split(' ').includes(slug);

    // Le thème choisi se lit dans l'adresse (#theme-harry-potter) : une fiche peut y renvoyer.
    const themeFromHash = () => {
        const slug = decodeURIComponent(location.hash).replace(/^#theme-/, '');

        return themeFilters.some((filter) => filter.dataset.themeFilter === slug) ? slug : '';
    };

    const render = () => {
        const query = normalize(searchInput.value);
        const matchingSearch = items.filter((item) => query === '' || item.dataset.search.includes(query));

        tabs.forEach((tab) => {
            const slug = tab.dataset.categoryTab;
            const count = matchingSearch.filter((item) => isInCategory(item, slug) && hasTheme(item, theme)).length;

            tab.querySelector('[data-tab-count]').textContent = count;
            tab.setAttribute('aria-pressed', slug === category ? 'true' : 'false');
        });

        themeFilters.forEach((filter) => {
            const slug = filter.dataset.themeFilter;
            const count = matchingSearch.filter((item) => isInCategory(item, category) && hasTheme(item, slug)).length;

            filter.querySelector('[data-theme-count]').textContent = count;
            filter.setAttribute('aria-pressed', slug === theme ? 'true' : 'false');
        });

        let visibleCount = 0;

        items.forEach((item) => {
            const isVisible = matchingSearch.includes(item) && isInCategory(item, category) && hasTheme(item, theme);

            item.hidden = ! isVisible;
            visibleCount += isVisible ? 1 : 0;
        });

        results.hidden = visibleCount === 0;
        empty.hidden = visibleCount > 0;
        resultsCount.textContent = pluralizeRecipes(visibleCount);
    };

    setUpDeleteDialog(root);
    setUpImportDialog(root);

    searchInput.addEventListener('input', render);
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        category = tab.dataset.categoryTab;
        render();
    }));
    themeFilters.forEach((filter) => filter.addEventListener('click', () => {
        // Un second clic sur le thème choisi le retire.
        theme = theme === filter.dataset.themeFilter ? '' : filter.dataset.themeFilter;
        history.replaceState(null, '', theme === '' ? location.pathname + location.search : `#theme-${theme}`);
        render();
    }));

    window.addEventListener('hashchange', () => {
        theme = themeFromHash();
        render();
    });

    theme = themeFromHash();
    render();
}

/** Referme une modale quand on clique sur le fond assombri, autour de la boîte. */
const closeOnBackdropClick = (dialog) => dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
        dialog.close();
    }
});

/** Sommaire (membre connecté) : confirmation avant de supprimer une fiche. */
function setUpDeleteDialog(root) {
    const dialog = root.querySelector('[data-delete-dialog]');

    if (! dialog) {
        return;
    }

    const form = dialog.querySelector('[data-delete-form]');
    const title = dialog.querySelector('[data-delete-title]');

    root.querySelectorAll('[data-delete-recipe]').forEach((button) => button.addEventListener('click', () => {
        form.action = button.dataset.action;
        title.textContent = button.dataset.title;
        dialog.showModal();
    }));

    closeOnBackdropClick(dialog);
}

/** Sommaire (membre connecté) : importer une recette depuis une page, un fichier ou un texte. */
function setUpImportDialog(root) {
    const dialog = root.querySelector('[data-import-dialog]');

    if (! dialog) {
        return;
    }

    const submit = dialog.querySelector('[data-import-submit]');

    root.querySelector('[data-import-open]').addEventListener('click', () => dialog.showModal());
    closeOnBackdropClick(dialog);

    // La lecture d'une page ou d'une photo peut prendre quelques secondes.
    dialog.querySelector('[data-import-form]').addEventListener('submit', (event) => {
        if (event.submitter !== submit) {
            return;
        }

        submit.disabled = true;
        submit.textContent = 'Lecture en cours…';
    });

    if (dialog.hasAttribute('data-open-on-load')) {
        dialog.showModal();
    }
}

/** Fiche recette : portions recalculées, ingrédients cochés, étapes validées une par une. */
function setUpRecipeCard(root) {
    const baseServings = Number(root.dataset.baseServings);
    const servingsLabel = root.querySelector('[data-servings]');
    const lessButton = root.querySelector('[data-servings-less]');
    const moreButton = root.querySelector('[data-servings-more]');
    const quantities = [...root.querySelectorAll('[data-quantity]')];
    const checks = [...root.querySelectorAll('[data-ingredient-check]')];
    const readyCount = root.querySelector('[data-ready-count]');
    const steps = [...root.querySelectorAll('[data-recipe-step]')];
    const doneCount = root.querySelector('[data-done-count]');
    const allDone = root.querySelector('[data-all-done]');

    let servings = baseServings;

    // Grammes arrondis à 5, œufs à l'unité, cl au centilitre (pas d'arrondi fourni par le serveur).
    const renderQuantities = () => {
        servingsLabel.textContent = servings;
        lessButton.disabled = servings <= 1;
        moreButton.disabled = servings >= 12;

        quantities.forEach((element) => {
            const step = Number(element.dataset.step);
            const scaled = Number(element.dataset.quantity) * servings / baseServings;
            const rounded = Math.max(step, Math.round(scaled / step) * step);
            const number = rounded.toLocaleString('fr-FR', { maximumFractionDigits: 2 });

            element.textContent = element.dataset.unit ? `${number} ${element.dataset.unit}` : number;
        });
    };

    const renderProgress = () => {
        readyCount.textContent = checks.filter((check) => check.checked).length;

        const done = steps.filter((step) => step.classList.contains('is-done')).length;
        doneCount.textContent = done;
        allDone.hidden = steps.length === 0 || done < steps.length;
    };

    lessButton.addEventListener('click', () => {
        servings = Math.max(1, servings - 1);
        renderQuantities();
    });

    moreButton.addEventListener('click', () => {
        servings = Math.min(12, servings + 1);
        renderQuantities();
    });

    checks.forEach((check) => check.addEventListener('change', renderProgress));

    steps.forEach((step) => step.querySelectorAll('[data-step-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            step.classList.toggle('is-done');
            step.querySelector(step.classList.contains('is-done') ? '.step-undo-button' : '.step-todo-button').focus();
            renderProgress();
        });
    }));

    renderQuantities();
    renderProgress();
}

document.querySelectorAll('[data-recipe-index]').forEach(setUpRecipeIndex);
document.querySelectorAll('[data-recipe-card]').forEach(setUpRecipeCard);

// Formulaire d'une recette (site local, avec Livewire) : découpe des images d'étapes.
document.addEventListener('alpine:init', () => window.Alpine.data('stepImageCropper', stepImageCropper));
