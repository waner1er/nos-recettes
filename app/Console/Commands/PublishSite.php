<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Publie la boîte à recettes en une commande :
 * 1. commit et push du code sur la branche courante (main) ;
 * 2. compilation des assets ;
 * 3. export du site statique ;
 * 4. envoi du site exporté sur la branche gh-pages, servie par GitHub Pages.
 *
 * La branche gh-pages ne contient que le site généré : elle est réécrite à chaque publication.
 */
#[Signature('site:publish
    {--message= : Message du commit de code (par défaut : « Mise à jour des recettes » et la date)}
    {--skip-code : Ne publie que le site, sans commit ni push du code}
    {--output=dist : Dossier où le site est exporté avant publication}')]
#[Description('Commit et push le code, puis génère et publie le site sur GitHub Pages')]
class PublishSite extends Command
{
    public function handle(Filesystem $files): int
    {
        $repository = (string) config('site.repository');
        $pagesBranch = (string) config('site.pages_branch');

        try {
            $this->ensureGitRepository($repository);

            if (! $this->option('skip-code')) {
                $this->publishCode();
            }

            $this->buildSite();
            $this->publishPages($files, $repository, $pagesBranch);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Site publié. GitHub Pages le met en ligne d\'ici une minute : '.$this->pagesUrl($repository));

        return self::SUCCESS;
    }

    /**
     * Initialise le dépôt local et son remote « origin » s'ils n'existent pas encore.
     */
    private function ensureGitRepository(string $repository): void
    {
        if (! $this->runProcess(['git', 'rev-parse', '--is-inside-work-tree'], base_path(), mustSucceed: false)->successful()) {
            $this->components->task('Création du dépôt git local', fn () => $this->runProcess(['git', 'init', '-b', 'main'], base_path())->successful());
        }

        if (! $this->runProcess(['git', 'remote', 'get-url', 'origin'], base_path(), mustSucceed: false)->successful()) {
            $this->runProcess(['git', 'remote', 'add', 'origin', $repository], base_path());
        }
    }

    private function publishCode(): void
    {
        $this->runProcess(['git', 'add', '--all'], base_path());

        $hasStagedChanges = ! $this->runProcess(['git', 'diff', '--cached', '--quiet'], base_path(), mustSucceed: false)->successful();

        if ($hasStagedChanges) {
            $message = $this->option('message') ?: 'Mise à jour des recettes du '.now()->format('d/m/Y à H:i');
            $this->components->task('Commit du code', fn () => $this->runProcess(['git', 'commit', '-m', $message], base_path())->successful());
        } else {
            $this->components->twoColumnDetail('Commit du code', 'rien de nouveau');
        }

        $branch = trim($this->runProcess(['git', 'rev-parse', '--abbrev-ref', 'HEAD'], base_path())->output());

        $this->components->task("Push du code sur {$branch}", fn () => $this->runProcess(['git', 'push', '--set-upstream', 'origin', $branch], base_path())->successful());
    }

    private function buildSite(): void
    {
        $this->components->task('Compilation des assets', fn () => $this->runProcess(['npm', 'run', 'build'], base_path())->successful());

        $this->components->task('Export du site', function (): bool {
            if ($this->call('site:export', ['--output' => $this->exportPath()]) !== self::SUCCESS) {
                throw new RuntimeException('L\'export du site a échoué.');
            }

            return true;
        });
    }

    /**
     * Pousse le contenu exporté sur la branche GitHub Pages, depuis un dépôt jetable.
     */
    private function publishPages(Filesystem $files, string $repository, string $pagesBranch): void
    {
        $workspace = storage_path('framework/site-publish');

        $files->deleteDirectory($workspace);
        $files->copyDirectory($this->exportPath(), $workspace);

        $this->components->task("Publication sur {$pagesBranch}", function () use ($files, $workspace, $repository, $pagesBranch): bool {
            try {
                $this->runProcess(['git', 'init', '-b', $pagesBranch], $workspace);
                $this->runProcess(['git', 'add', '--all'], $workspace);
                $this->runProcess(['git', 'commit', '-m', 'Publication du site du '.now()->format('d/m/Y à H:i')], $workspace);
                $this->runProcess(['git', 'push', '--force', $repository, $pagesBranch], $workspace);
            } finally {
                $files->deleteDirectory($workspace);
            }

            return true;
        });
    }

    private function exportPath(): string
    {
        $output = (string) $this->option('output');

        return rtrim(str_starts_with($output, '/') ? $output : base_path($output), '/');
    }

    /**
     * @param  list<string>  $command
     */
    private function runProcess(array $command, string $path, bool $mustSucceed = true): ProcessResult
    {
        $result = Process::path($path)->timeout(300)->run($command);

        if ($mustSucceed && $result->failed()) {
            throw new RuntimeException(sprintf(
                "« %s » a échoué :\n%s",
                implode(' ', $command),
                trim($result->errorOutput() ?: $result->output()),
            ));
        }

        return $result;
    }

    /**
     * git@github.com:compte/depot.git → https://compte.github.io/depot/
     */
    private function pagesUrl(string $repository): string
    {
        if (! preg_match('#github\.com[:/]([^/]+)/(.+?)(?:\.git)?$#', $repository, $matches)) {
            return $repository;
        }

        return sprintf('https://%s.github.io/%s/', strtolower($matches[1]), $matches[2]);
    }
}
