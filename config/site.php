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

    /*
    |--------------------------------------------------------------------------
    | Publication depuis le site local
    |--------------------------------------------------------------------------
    |
    | Le bouton « Publier » lance site:publish depuis le serveur web, dont le PATH
    | est minimal. Dossiers à ajouter pour qu'il trouve npm et node (nvm, par exemple).
    |
    */

    'publish_path' => env('SITE_PUBLISH_PATH', ''),

];
