<?php

namespace Database\Seeders;

use App\Actions\CreateRecipe;
use App\Enums\Difficulty;
use App\Enums\RecipeIcon;
use App\Models\Category;
use Illuminate\Database\Seeder;

class RecipeSeeder extends Seeder
{
    /**
     * Les 8 recettes de la maquette, dans l'ordre d'ajout (numéros 01 à 08).
     */
    public function run(CreateRecipe $createRecipe): void
    {
        $categories = Category::pluck('id', 'name');

        foreach ($this->recipes() as $index => $recipe) {
            $createRecipe->create(
                [
                    'category_id' => $categories[$recipe['category']],
                    'title' => $recipe['title'],
                    'found_by' => $recipe['found_by'],
                    'source' => $recipe['source'],
                    'tip' => $recipe['tip'] ?? null,
                    'icon' => $recipe['icon'],
                    'duration_minutes' => $recipe['duration'],
                    'rest_minutes' => $recipe['rest'] ?? null,
                    'servings' => $recipe['servings'] ?? 4,
                    'difficulty' => $recipe['difficulty'],
                    'is_favorite' => $recipe['favorite'] ?? false,
                    'rating' => $recipe['rating'] ?? 0,
                    'published_at' => now()->subDays(30 - $index),
                ],
                $recipe['ingredients'],
                $recipe['steps'],
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recipes(): array
    {
        return [
            [
                'title' => 'Les crêpes',
                'category' => 'Goûters',
                'found_by' => 'Léa',
                'source' => 'le carnet de Mamie',
                'icon' => RecipeIcon::Stack,
                'duration' => 30,
                'rest' => 60,
                'difficulty' => Difficulty::Easy,
                'favorite' => true,
                'rating' => 5,
                'tip' => 'La première crêpe est souvent ratée : c\'est normal, c\'est elle qui graisse la poêle !',
                'ingredients' => ['250 g de farine', '4 œufs', '50 cl de lait', '50 g de beurre fondu', '1 c. à soupe de sucre', '1 pincée de sel'],
                'steps' => [
                    'Verse la farine dans un grand saladier et creuse un petit trou au milieu, comme un volcan.',
                    'Casse les œufs dans le trou et mélange doucement avec un fouet.',
                    'Ajoute le lait petit à petit, en fouettant pour éviter les grumeaux.',
                    'Ajoute le beurre fondu, le sucre et la pincée de sel. Mélange encore.',
                    'Laisse reposer la pâte 1 heure. C\'est le moment de ranger un peu !',
                    ['text' => 'Fais cuire les crêpes dans une poêle chaude un peu huilée, 1 minute de chaque côté.', 'needs_adult' => true],
                ],
            ],
            [
                'title' => 'Gâteau au yaourt',
                'category' => 'Desserts',
                'found_by' => 'Tom',
                'source' => 'l\'école',
                'icon' => RecipeIcon::Cake,
                'duration' => 45,
                'difficulty' => Difficulty::Easy,
                'rating' => 4,
                'tip' => 'Garde le pot de yaourt vide : c\'est lui qui sert de verre doseur pour tout le reste.',
                'ingredients' => ['1 pot de yaourt nature', '3 œufs', '2 pots de sucre', '3 pots de farine', '1/2 pot d\'huile', '1 sachet de levure'],
                'steps' => [
                    'Verse le yaourt dans un saladier, puis rince et sèche le pot.',
                    'Ajoute les œufs et le sucre, et mélange bien.',
                    'Ajoute la farine, la levure puis l\'huile, en mélangeant entre chaque.',
                    'Verse la pâte dans un moule beurré.',
                    ['text' => 'Fais cuire 35 minutes au four à 180 °C.', 'needs_adult' => true],
                ],
            ],
            [
                'title' => 'Pâtes au pesto',
                'category' => 'Plats',
                'found_by' => 'Papa',
                'source' => 'un voyage en Italie',
                'icon' => RecipeIcon::Bowl,
                'duration' => 15,
                'difficulty' => Difficulty::Easy,
                'rating' => 4,
                'ingredients' => ['400 g de pâtes', '1 bouquet de basilic', '50 g de parmesan', '30 g de pignons de pin', '1 gousse d\'ail', '10 cl d\'huile d\'olive'],
                'steps' => [
                    'Lave et sèche les feuilles de basilic.',
                    'Mixe le basilic, le parmesan, les pignons, l\'ail et l\'huile : voilà le pesto.',
                    ['text' => 'Fais cuire les pâtes dans une grande casserole d\'eau salée bouillante.', 'needs_adult' => true],
                    'Égoutte les pâtes et mélange-les avec le pesto.',
                ],
            ],
            [
                'title' => 'Croque-monsieur',
                'category' => 'Plats',
                'found_by' => 'Léa',
                'source' => 'un livre',
                'icon' => RecipeIcon::Bowl,
                'duration' => 20,
                'difficulty' => Difficulty::Easy,
                'ingredients' => ['8 tranches de pain de mie', '4 tranches de jambon', '100 g de gruyère râpé', '30 g de beurre'],
                'steps' => [
                    'Beurre un côté de chaque tranche de pain.',
                    'Pose le jambon et un peu de gruyère sur 4 tranches, côté beurré dessous.',
                    'Referme avec les autres tranches, côté beurré dessus, et parsème le reste de gruyère.',
                    ['text' => 'Fais dorer 10 minutes au four à 200 °C.', 'needs_adult' => true],
                ],
            ],
            [
                'title' => 'Cookies aux pépites',
                'category' => 'Goûters',
                'found_by' => 'Tom',
                'source' => 'un site',
                'icon' => RecipeIcon::Cookie,
                'duration' => 30,
                'difficulty' => Difficulty::Medium,
                'favorite' => true,
                'rating' => 5,
                'tip' => 'Sors-les du four quand ils sont encore mous au milieu : ils durcissent en refroidissant.',
                'ingredients' => ['125 g de beurre mou', '100 g de sucre roux', '1 œuf', '200 g de farine', '1 c. à café de levure', '150 g de pépites de chocolat'],
                'steps' => [
                    'Mélange le beurre mou et le sucre jusqu\'à obtenir une crème.',
                    'Ajoute l\'œuf, puis la farine et la levure.',
                    'Ajoute les pépites de chocolat.',
                    'Fais des petites boules et pose-les sur une plaque, bien espacées.',
                    ['text' => 'Fais cuire 10 minutes au four à 180 °C.', 'needs_adult' => true],
                ],
            ],
            [
                'title' => 'Pancakes moelleux',
                'category' => 'Petit-déj',
                'found_by' => 'Papa',
                'source' => 'un livre',
                'icon' => RecipeIcon::Stack,
                'duration' => 25,
                'difficulty' => Difficulty::Easy,
                'rating' => 4,
                'ingredients' => ['250 g de farine', '2 œufs', '30 cl de lait', '40 g de sucre', '1 sachet de levure', '30 g de beurre fondu'],
                'steps' => [
                    'Mélange la farine, le sucre et la levure dans un saladier.',
                    'Ajoute les œufs puis le lait, petit à petit.',
                    'Ajoute le beurre fondu et mélange.',
                    ['text' => 'Verse une petite louche de pâte dans une poêle chaude et retourne quand des bulles apparaissent.', 'needs_adult' => true],
                ],
            ],
            [
                'title' => 'Quiche lorraine',
                'category' => 'Plats',
                'found_by' => 'Léa',
                'source' => 'le carnet de Mamie',
                'icon' => RecipeIcon::Bowl,
                'duration' => 60,
                'difficulty' => Difficulty::Medium,
                'ingredients' => ['1 pâte brisée', '200 g de lardons', '3 œufs', '20 cl de crème fraîche', '20 cl de lait', '1 pincée de muscade'],
                'steps' => [
                    'Déroule la pâte dans un moule et pique le fond avec une fourchette.',
                    ['text' => 'Fais revenir les lardons dans une poêle.', 'needs_adult' => true],
                    'Bats les œufs avec la crème, le lait et la muscade.',
                    'Répartis les lardons sur la pâte et verse le mélange par-dessus.',
                    ['text' => 'Fais cuire 35 minutes au four à 180 °C.', 'needs_adult' => true],
                ],
            ],
            [
                'title' => 'Mousse au chocolat',
                'category' => 'Desserts',
                'found_by' => 'Tom',
                'source' => 'un site',
                'icon' => RecipeIcon::Cup,
                'duration' => 20,
                'rest' => 180,
                'servings' => 6,
                'difficulty' => Difficulty::Hard,
                'tip' => 'Pour monter les blancs en neige, le saladier doit être bien propre et bien sec.',
                'ingredients' => ['200 g de chocolat noir', '6 œufs', '1 pincée de sel', '30 g de sucre'],
                'steps' => [
                    ['text' => 'Fais fondre le chocolat au bain-marie.', 'needs_adult' => true],
                    'Sépare les blancs des jaunes d\'œufs.',
                    'Mélange les jaunes avec le chocolat fondu.',
                    'Monte les blancs en neige avec le sel, puis ajoute le sucre.',
                    'Incorpore délicatement les blancs au chocolat, sans les casser.',
                    'Verse dans des verrines et laisse au frais 3 heures.',
                ],
            ],
        ];
    }
}
