<?php

use App\Models\Recipe;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->workspace = sys_get_temp_dir().'/site-publish-'.uniqid();
    $this->output = "{$this->workspace}/dist";

    fakeBuiltSiteAssets("{$this->workspace}/public");
    config(['site.repository' => 'git@github.com:famille/nos-recettes.git']);
});

afterEach(function () {
    File::deleteDirectory($this->workspace);
});

/**
 * Simule un dépôt git existant avec des changements à commiter, et des commandes qui réussissent.
 *
 * @param  array<string, mixed>  $overrides
 */
function fakeGitAndNpm(array $overrides = []): void
{
    $defaults = [
        "*'rev-parse'*'--is-inside-work-tree'*" => Process::result('true'),
        "*'remote'*'get-url'*" => Process::result('git@github.com:famille/nos-recettes.git'),
        "*'diff'*'--cached'*" => Process::result(exitCode: 1),
        "*'rev-parse'*'--abbrev-ref'*" => Process::result('main'),
    ];

    // Les surcharges passent avant les valeurs par défaut, et « * » reste en dernier.
    Process::fake([...$overrides, ...array_diff_key($defaults, $overrides), '*' => Process::result()]);
}

/**
 * @param  list<string>  $command
 */
function ranInProject(array $command): Closure
{
    return fn (PendingProcess $process): bool => $process->command === $command && $process->path === base_path();
}

/**
 * @param  list<string>  $command
 */
function ranForPages(array $command): Closure
{
    return fn (PendingProcess $process): bool => $process->command === $command && $process->path === storage_path('framework/site-publish');
}

test('the code is committed and pushed, then the exported site is pushed to the pages branch', function () {
    fakeGitAndNpm();
    Recipe::factory()->create(['title' => 'Les crêpes']);

    $this->artisan('site:publish', ['--output' => $this->output, '--message' => 'Ajout des crêpes'])
        ->expectsOutputToContain('https://famille.github.io/nos-recettes/')
        ->assertSuccessful();

    Process::assertRan(ranInProject(['git', 'add', '--all']));
    Process::assertRan(ranInProject(['git', 'commit', '-m', 'Ajout des crêpes']));
    Process::assertRan(ranInProject(['git', 'push', '--set-upstream', 'origin', 'main']));
    Process::assertRan(ranInProject(['npm', 'run', 'build']));
    Process::assertRan(ranForPages(['git', 'init', '-b', 'gh-pages']));
    Process::assertRan(ranForPages(['git', 'push', '--force', 'git@github.com:famille/nos-recettes.git', 'gh-pages']));

    expect("{$this->output}/recettes/les-crepes.html")->toBeFile()
        ->and(storage_path('framework/site-publish'))->not->toBeDirectory();
});

test('nothing is committed when the code has not changed, but it is still pushed', function () {
    fakeGitAndNpm(["*'diff'*'--cached'*" => Process::result(exitCode: 0)]);

    $this->artisan('site:publish', ['--output' => $this->output])->assertSuccessful();

    Process::assertDidntRun(fn (PendingProcess $process): bool => ($process->command[1] ?? null) === 'commit' && $process->path === base_path());
    Process::assertRan(ranInProject(['git', 'push', '--set-upstream', 'origin', 'main']));
});

test('the code step can be skipped to publish only the site', function () {
    fakeGitAndNpm();

    $this->artisan('site:publish', ['--output' => $this->output, '--skip-code' => true])->assertSuccessful();

    Process::assertDidntRun(fn (PendingProcess $process): bool => in_array($process->command[1] ?? null, ['commit', 'push'], true) && $process->path === base_path());
    Process::assertRan(ranForPages(['git', 'push', '--force', 'git@github.com:famille/nos-recettes.git', 'gh-pages']));
});

test('the project becomes a git repository linked to the configured remote on first publish', function () {
    fakeGitAndNpm([
        "*'rev-parse'*'--is-inside-work-tree'*" => Process::result(errorOutput: 'not a git repository', exitCode: 128),
        "*'remote'*'get-url'*" => Process::result(errorOutput: 'No such remote', exitCode: 2),
    ]);

    $this->artisan('site:publish', ['--output' => $this->output])->assertSuccessful();

    Process::assertRan(ranInProject(['git', 'init', '-b', 'main']));
    Process::assertRan(ranInProject(['git', 'remote', 'add', 'origin', 'git@github.com:famille/nos-recettes.git']));
});

test('a failed code push stops everything before the site is published', function () {
    fakeGitAndNpm(["*'push'*'--set-upstream'*" => Process::result(errorOutput: 'Repository not found.', exitCode: 128)]);

    $this->artisan('site:publish', ['--output' => $this->output])
        ->expectsOutputToContain('Repository not found.')
        ->assertFailed();

    Process::assertDidntRun(fn (PendingProcess $process): bool => $process->command === ['npm', 'run', 'build']);
    Process::assertDidntRun(fn (PendingProcess $process): bool => $process->path === storage_path('framework/site-publish'));
});

test('a failed pages push is reported and leaves no temporary folder behind', function () {
    fakeGitAndNpm(["*'push'*'--force'*" => Process::result(errorOutput: 'Permission denied (publickey).', exitCode: 128)]);

    $this->artisan('site:publish', ['--output' => $this->output])
        ->expectsOutputToContain('Permission denied (publickey).')
        ->assertFailed();

    expect(storage_path('framework/site-publish'))->not->toBeDirectory();
});
