<?php

namespace App\Actions;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Process\PhpExecutableFinder;

/**
 * Lance « php artisan site:publish » en arrière-plan depuis le site local, et suit où il en est.
 * La publication (compilation, export, deux push) dure plus qu'une requête web :
 * elle tourne à part et écrit son journal et son code de sortie dans un dossier de travail.
 */
class StartSitePublication
{
    /**
     * Au-delà, une publication sans code de sortie est considérée comme interrompue.
     */
    private const int TIMEOUT_MINUTES = 15;

    public function __construct(private Filesystem $files) {}

    /**
     * Démarre la publication, sauf si une autre est déjà en cours.
     */
    public function start(): void
    {
        if ($this->status()['state'] === 'running') {
            return;
        }

        $this->files->ensureDirectoryExists($this->directory());
        $this->files->delete([$this->path('exit'), $this->path('log')]);
        $this->writeStatus(['state' => 'running', 'startedAt' => now()->toIso8601String()]);

        // Le sous-shell est détaché : la requête web répond tout de suite, la publication continue.
        Process::path(base_path())
            ->env($this->environment())
            ->run([
                'sh', '-c',
                '( "$0" artisan site:publish --no-interaction > "$1" 2>&1; echo $? > "$2" ) > /dev/null 2>&1 &',
                (new PhpExecutableFinder)->find(false) ?: 'php',
                $this->path('log'),
                $this->path('exit'),
            ]);
    }

    /**
     * État de la dernière publication.
     *
     * @return array{state: 'idle'|'running'|'succeeded'|'failed', startedAt?: string, finishedAt?: string, message?: string}
     */
    public function status(): array
    {
        $status = $this->readStatus();

        if ($status['state'] !== 'running') {
            return $status;
        }

        if ($this->files->exists($this->path('exit'))) {
            $succeeded = trim((string) $this->files->get($this->path('exit'))) === '0';

            return $this->writeStatus([
                'state' => $succeeded ? 'succeeded' : 'failed',
                'startedAt' => $status['startedAt'] ?? now()->toIso8601String(),
                'finishedAt' => now()->toIso8601String(),
                'message' => $succeeded ? '' : $this->logTail(),
            ]);
        }

        if (Carbon::parse($status['startedAt'] ?? 'now')->addMinutes(self::TIMEOUT_MINUTES)->isPast()) {
            return $this->writeStatus([
                'state' => 'failed',
                'startedAt' => $status['startedAt'] ?? now()->toIso8601String(),
                'finishedAt' => now()->toIso8601String(),
                'message' => 'La publication ne répond plus. '.$this->logTail(),
            ]);
        }

        return $status;
    }

    /**
     * git@github.com:compte/depot.git → https://compte.github.io/depot/
     */
    public static function pagesUrl(string $repository): string
    {
        if (! preg_match('#github\.com[:/]([^/]+)/(.+?)(?:\.git)?$#', $repository, $matches)) {
            return $repository;
        }

        return sprintf('https://%s.github.io/%s/', strtolower($matches[1]), $matches[2]);
    }

    /**
     * Le serveur web démarre avec un environnement minimal : on lui redonne le dossier
     * personnel (configuration git, clé SSH) et le chemin de npm (SITE_PUBLISH_PATH).
     *
     * @return array<string, string>
     */
    private function environment(): array
    {
        $home = (string) (getenv('HOME') ?: (function_exists('posix_getpwuid') ? (posix_getpwuid(posix_geteuid())['dir'] ?? '') : ''));
        $path = implode(':', array_filter([
            (string) config('site.publish_path'),
            (string) getenv('PATH'),
            '/usr/local/bin:/usr/bin:/bin',
        ]));

        return array_filter(['HOME' => $home, 'PATH' => $path]);
    }

    /**
     * État écrit sur le disque, vérifié champ par champ (fichier absent ou abîmé : aucune publication).
     *
     * @return array{state: 'idle'|'running'|'succeeded'|'failed', startedAt?: string, finishedAt?: string, message?: string}
     */
    private function readStatus(): array
    {
        $decoded = $this->files->exists($this->path('status'))
            ? json_decode((string) $this->files->get($this->path('status')), true)
            : null;

        $state = is_array($decoded) ? ($decoded['state'] ?? null) : null;

        if (! is_array($decoded) || ! in_array($state, ['running', 'succeeded', 'failed'], true)) {
            return ['state' => 'idle'];
        }

        $status = ['state' => $state];

        foreach (['startedAt', 'finishedAt', 'message'] as $key) {
            if (is_string($decoded[$key] ?? null)) {
                $status[$key] = $decoded[$key];
            }
        }

        return $status;
    }

    /**
     * Dernières lignes du journal, pour expliquer un échec sans tout afficher.
     */
    private function logTail(): string
    {
        if (! $this->files->exists($this->path('log'))) {
            return '';
        }

        $lines = array_filter(array_map(trim(...), explode("\n", (string) $this->files->get($this->path('log')))));

        return implode("\n", array_slice($lines, -6));
    }

    /**
     * @param  array{state: 'idle'|'running'|'succeeded'|'failed', startedAt?: string, finishedAt?: string, message?: string}  $status
     * @return array{state: 'idle'|'running'|'succeeded'|'failed', startedAt?: string, finishedAt?: string, message?: string}
     */
    private function writeStatus(array $status): array
    {
        $this->files->ensureDirectoryExists($this->directory());
        $this->files->put($this->path('status'), (string) json_encode($status, JSON_UNESCAPED_UNICODE));

        return $status;
    }

    private function directory(): string
    {
        return storage_path('app/private/site-publish');
    }

    private function path(string $name): string
    {
        return $this->directory().'/'.match ($name) {
            'status' => 'status.json',
            'log' => 'publish.log',
            default => 'exit-code',
        };
    }
}
