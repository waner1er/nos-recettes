<?php

/*
 * Messages de validation en français pour les règles utilisées par le site.
 * Les règles absentes retombent sur l'anglais (fallback_locale).
 */
return [
    'between' => [
        'numeric' => ':Attribute doit être entre :min et :max.',
        'string' => ':Attribute doit faire entre :min et :max caractères.',
    ],
    'confirmed' => 'La confirmation ne correspond pas.',
    'current_password' => 'Ce mot de passe n\'est pas le bon.',
    'email' => ':Attribute doit être une adresse e-mail valide.',
    'exists' => ':Attribute n\'existe pas.',
    'image' => ':Attribute doit être une image.',
    'integer' => ':Attribute doit être un nombre entier.',
    'lowercase' => ':Attribute doit être en minuscules.',
    'max' => [
        'file' => ':Attribute ne doit pas dépasser :max Ko.',
        'string' => ':Attribute ne doit pas dépasser :max caractères.',
    ],
    'min' => [
        'string' => ':Attribute doit faire au moins :min caractères.',
    ],
    'required' => 'Il manque :attribute.',
    'string' => ':Attribute doit être du texte.',
    'unique' => 'Cette valeur est déjà utilisée.',

    'password' => [
        'letters' => ':Attribute doit contenir au moins une lettre.',
        'mixed' => ':Attribute doit contenir des majuscules et des minuscules.',
        'numbers' => ':Attribute doit contenir au moins un chiffre.',
        'symbols' => ':Attribute doit contenir au moins un symbole.',
        'uncompromised' => 'Ce mot de passe est apparu dans une fuite de données : choisis-en un autre.',
    ],

    'attributes' => [
        'email' => 'l\'e-mail',
        'password' => 'le mot de passe',
        'name' => 'le prénom',
        'rating' => 'la note',
    ],
];
