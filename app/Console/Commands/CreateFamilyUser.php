<?php

namespace App\Console\Commands;

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Crée un compte de la famille. Il n'y a pas d'inscription sur le site :
 * c'est le seul moyen d'ouvrir un compte, depuis l'ordinateur de la maison.
 */
#[Signature('user:create {--name= : Prénom ou surnom} {--email= : Adresse e-mail de connexion}')]
#[Description('Crée un compte de la famille pour ajouter des recettes et les noter')]
class CreateFamilyUser extends Command
{
    public function handle(CreateNewUser $createNewUser): int
    {
        $name = $this->option('name') ?: $this->ask('Prénom ou surnom');
        $email = $this->option('email') ?: $this->ask('E-mail');
        $password = $this->secret('Mot de passe');
        $passwordConfirmation = $this->secret('Encore une fois');

        try {
            $user = $createNewUser->create([
                'name' => (string) $name,
                'email' => (string) $email,
                'password' => (string) $password,
                'password_confirmation' => (string) $passwordConfirmation,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $this->components->info("Compte créé pour {$user->name} ({$user->email}).");

        return self::SUCCESS;
    }
}
