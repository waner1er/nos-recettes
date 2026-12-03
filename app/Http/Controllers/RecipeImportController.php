<?php

namespace App\Http\Controllers;

use App\Actions\ImportRecipe;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * « Importer une recette » (site local, membre connecté) : lit la source donnée,
 * garde le brouillon en session et ouvre le formulaire d'ajout prérempli.
 */
class RecipeImportController extends Controller
{
    /**
     * Clé de session où attend le brouillon, lue par le formulaire d'ajout.
     */
    public const string SESSION_KEY = 'recipe-import';

    public function store(Request $request, ImportRecipe $importRecipe): RedirectResponse
    {
        $validated = $request->validateWithBag('import', [
            'url' => ['nullable', 'required_without_all:files,text', 'url:http,https', 'max:2000'],
            'files' => ['nullable', 'array', 'max:6'],
            'files.*' => ['file', 'mimes:html,htm,pdf,jpg,jpeg,png,webp', 'max:10240'],
            'text' => ['nullable', 'string', 'max:10000'],
        ], [
            'url.required_without_all' => "Donne l'adresse d'une page, un fichier, ou colle le texte de la recette.",
            'url.url' => "Cette adresse ne ressemble pas à l'adresse d'un site.",
            'files.max' => 'Six photos au plus pour une même recette.',
            'files.*.mimes' => 'Envoie une page enregistrée (.html), un PDF ou des photos (jpg, png, webp).',
            'files.*.max' => 'Un fichier est trop lourd : 10 Mo maximum.',
            'text.max' => 'Le texte est trop long.',
        ]);

        $draft = match (true) {
            $request->hasFile('files') => $importRecipe->fromFiles(array_values($request->file('files'))),
            filled($validated['url'] ?? null) => $importRecipe->fromUrl($validated['url']),
            default => $importRecipe->fromText($validated['text']),
        };

        $request->session()->put(self::SESSION_KEY, $draft->toArray());

        return to_route('recipes.create');
    }
}
