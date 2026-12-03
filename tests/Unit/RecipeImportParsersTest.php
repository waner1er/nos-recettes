<?php

use App\Support\Duration;
use App\Support\RecipeImport\HtmlRecipeExtractor;
use App\Support\RecipeImport\JsonLdRecipeExtractor;
use App\Support\RecipeImport\PlainTextRecipeParser;
use App\Support\RecipeImport\WrappedLines;

function recipeFixture(string $name): string
{
    return file_get_contents(__DIR__.'/../Fixtures/recipe-import/'.$name);
}

test('an ISO 8601 duration from a recipe site is read into minutes', function (string $iso, ?int $expected) {
    expect(Duration::fromIso8601($iso))->toBe($expected);
})->with([
    'hours and minutes' => ['PT1H15M', 75],
    'minutes only' => ['PT45M', 45],
    'with days' => ['P0DT2H', 120],
    'with seconds' => ['PT20M30S', 20],
    'zero' => ['PT0M', null],
    'not a duration' => ['20 minutes', null],
]);

test('a schema.org recipe is read from its JSON-LD block', function () {
    $recipe = (new JsonLdRecipeExtractor)->extract(recipeFixture('jsonld-simple.html'));

    expect($recipe)
        ->title->toBe('Crêpes faciles & rapides')
        ->ingredients->toBe(['250 g de farine', '4 œufs', '50 cl de lait', '1 pincée de sel'])
        ->steps->toBe(['Verse la farine dans un saladier.', 'Ajoute les œufs puis le lait, petit à petit.', 'Laisse reposer 1 heure.'])
        ->durationMinutes->toBe(75)
        ->servings->toBe(6)
        ->categoryHint->toBe('Dessert')
        ->imageUrl->toBe('/images/crepes.jpg');
});

test('a recipe nested in a JSON-LD graph has its sections flattened and its times added up', function () {
    $recipe = (new JsonLdRecipeExtractor)->extract(recipeFixture('jsonld-graph.html'));

    expect($recipe)
        ->title->toBe('Quiche lorraine')
        ->steps->toBe(['Étale la pâte dans le moule.', 'Fais revenir les lardons.', 'Mélange les œufs et la crème, verse sur la pâte.'])
        ->durationMinutes->toBe(45)
        ->servings->toBe(4)
        ->imageUrl->toBe('https://exemple.test/quiche.jpg');
});

test('a page without JSON-LD gives nothing to the JSON-LD extractor', function () {
    expect((new JsonLdRecipeExtractor)->extract(recipeFixture('html-lists.html')))->toBeNull();
});

test('a page without JSON-LD is read from the lists under its headings', function () {
    $recipe = (new HtmlRecipeExtractor(new PlainTextRecipeParser))->extract(recipeFixture('html-lists.html'));

    expect($recipe)
        ->title->toBe('Cookies au chocolat')
        ->ingredients->toBe(['200 g de farine', '100 g de beurre', '150 g de pépites de chocolat'])
        ->steps->toBe(['Mélange le beurre mou et le sucre.', 'Ajoute la farine et les pépites.', 'Fais cuire 10 min à 180 °C.'])
        ->imageUrl->toBe('https://exemple.test/cookies.png');
});

test('a page with no recipe in it gives nothing', function () {
    $html = '<html><body><h1>Mentions légales</h1><p>Ce site est édité par une association.</p></body></html>';

    expect((new HtmlRecipeExtractor(new PlainTextRecipeParser))->extract($html)?->ingredients)->toBeEmpty();
});

test('a pasted recipe text is split into title, servings, time, ingredients and steps', function () {
    $recipe = (new PlainTextRecipeParser)->parse(recipeFixture('recette.txt'));

    expect($recipe)
        ->title->toBe('Gâteau au yaourt')
        ->servings->toBe(6)
        ->durationMinutes->toBe(45)
        ->ingredients->toBe(['1 pot de yaourt nature', '3 pots de farine', '2 pots de sucre', '3 œufs', '½ sachet de levure'])
        ->steps->toBe([
            'Mélange le yaourt et le sucre.',
            'Ajoute les œufs un par un, puis la farine et la levure.',
            'Verse dans un moule beurré et fais cuire.',
        ]);
});

test('a recipe text without section titles is read from quantities and step headings', function () {
    $recipe = (new PlainTextRecipeParser)->parse(recipeFixture('recette-sans-sections.txt'));

    expect($recipe)
        ->title->toBe('Soupe de potiron')
        ->ingredients->toBe(['1 kg de potiron', '2 pommes de terre', '1 oignon'])
        ->steps->toBe([
            'Épluche et coupe les légumes en morceaux.',
            "Fais-les cuire 30 minutes dans l'eau, puis mixe le tout.",
        ])
        ->durationMinutes->toBeNull();
});

test('a page with its ingredients in one paragraph and its steps in the next ones is read', function () {
    $recipe = (new HtmlRecipeExtractor(new PlainTextRecipeParser))->extract(recipeFixture('html-paragraphs.html'));

    expect($recipe)
        ->title->toBe('Gratin de courgettes')
        ->ingredients->toBe(['1 kg de courgettes', '2 oignons', '20 cl de crème', 'Gruyère râpé', 'Sel et poivre'])
        ->steps->toBe([
            'Couper les courgettes en rondelles.',
            'Faire revenir les oignons, ajouter les courgettes et laisser fondre 15 min.',
            'Verser dans un plat, napper de crème, parsemer de gruyère et enfourner à 200 °C.',
        ])
        ->servings->toBe(4)
        ->durationMinutes->toBe(80)
        ->imageUrl->toBe('https://blog.test/uploads/GratinCourgettes-1024x683.jpg');
});

test('the number of people is never taken for an ingredient', function () {
    $recipe = (new PlainTextRecipeParser)->parse("Crêpes\nIngrédients\n6 personnes\n250 g de farine\n4 œufs");

    expect($recipe)
        ->servings->toBe(6)
        ->ingredients->toBe(['250 g de farine', '4 œufs']);
});

test('sentences after the ingredients of a text without section titles become steps', function () {
    $recipe = (new PlainTextRecipeParser)->parse(implode("\n", [
        'Salade de tomates',
        'Une entrée toute simple pour l\'été.',
        '4 tomates',
        '1 filet d\'huile d\'olive',
        'Couper les tomates en quartiers.',
        'Arroser d\'huile et servir bien frais.',
    ]));

    expect($recipe)
        ->ingredients->toBe(['4 tomates', '1 filet d\'huile d\'olive'])
        ->steps->toBe(['Couper les tomates en quartiers.', 'Arroser d\'huile et servir bien frais.']);
});

test('several times written on one line are all read', function () {
    $recipe = (new PlainTextRecipeParser)->parse("Gratin\nTemps de préparation : 20 minutes - Temps de cuisson : 1 h\n1 kg de pommes de terre");

    expect($recipe->durationMinutes)->toBe(80);
});

test('lines cut by the layout of a printed page are glued back together', function () {
    $text = "1 génoise de\n24 x 16 cm environ\n(page 12)\n) 200 g de crème\n\nDémoulez la génoise sur une\n| grande assiette,\n\ncoupez les bords.\n\nÉtalez la pâte en un rec-\ntangle.\n+ œr sr !\nPOUR 8\n© | PERSONNES";

    expect(WrappedLines::join($text))->toBe(implode("\n", [
        '1 génoise de 24 x 16 cm environ (page 12)',
        '200 g de crème',
        '',
        'Démoulez la génoise sur une grande assiette, coupez les bords.',
        '',
        'Étalez la pâte en un rectangle.',
        '',
        'POUR 8 PERSONNES',
    ]));
});

test('a photographed book page gives its capital title, all its ingredients and its steps, without the equipment', function () {
    $recipe = (new PlainTextRecipeParser)->parse(WrappedLines::join(recipeFixture('page-de-livre.txt')));

    expect($recipe)
        ->title->toBe('Gâteau des sorciers')
        ->servings->toBe(8)
        ->ingredients->toBe([
            '1 génoise de 24 x 16 cm environ (page 12)',
            '200 g de crème au beurre au chocolat',
            '150 g de pâte à sucre blanche',
            'Colorant alimentaire noir',
            'Sucre glace',
        ])
        ->steps->toBe([
            "Démoulez la génoise sur une grande assiette, coupez les bords pour qu'ils soient bien nets. Étalez la crème au beurre sur le dessus.",
            'Étalez la pâte à sucre en un rectangle de même taille que le gâteau.',
        ]);
});

test('an introduction sentence is not taken for the name of the recipe', function () {
    $recipe = (new PlainTextRecipeParser)->parse("Ce gâteau est parfait pour un goûter entre amis.\nN'oubliez pas de bien vous laver les mains avant de commencer |\n\n250 g de farine\n\nMélange tout dans un grand saladier.");

    expect($recipe)
        ->title->toBe('')
        ->ingredients->toBe(['250 g de farine'])
        ->steps->toBe(['Mélange tout dans un grand saladier.']);
});
