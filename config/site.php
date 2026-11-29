<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Export statique
    |--------------------------------------------------------------------------
    |
    | Passe à true pendant « php artisan site:export » : les vues masquent alors
    | tout ce qui dépend du site local (ajout de recette, note, connexion).
    |
    */

    'static_export' => false,

    /*
    |--------------------------------------------------------------------------
    | Dépôt GitHub
    |--------------------------------------------------------------------------
    |
    | Dépôt où « php artisan site:publish » pousse le code (branche main)
    | et le site exporté (branche gh-pages, servie par GitHub Pages).
    |
    */

    'repository' => env('SITE_REPOSITORY', 'git@github.com:waner1er/nos-recettes.git'),

    'pages_branch' => env('SITE_PAGES_BRANCH', 'gh-pages'),

];
