<?php

use App\Actions\StartSitePublication;
use App\Livewire\PublishSiteButton;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Livewire\Livewire;

beforeEach(function () {
    File::deleteDirectory(storage_path('app/private/site-publish'));
});

afterEach(function () {
    File::deleteDirectory(storage_path('app/private/site-publish'));
});

test('only signed-in family members see the publish button', function () {
    $this->get(route('home'))->assertDontSee('Publier le site');

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSee('Publier le site');
});

test('publishing starts site:publish in the background and shows it is running', function () {
    Process::fake();

    Livewire::actingAs(User::factory()->create())
        ->test(PublishSiteButton::class)
        ->call('publish')
        ->assertSet('status.state', 'running')
        ->assertSee('Publication en cours…');

    Process::assertRan(fn ($process): bool => $process->command[0] === 'sh'
        && str_contains($process->command[2], 'artisan site:publish'));
});

test('a second click while publishing does not start another publication', function () {
    Process::fake();
    $publication = app(StartSitePublication::class);

    $publication->start();
    $publication->start();

    Process::assertRanTimes(fn ($process): bool => $process->command[0] === 'sh', 1);
});

test('the finished publication is reported, with the link to the site', function () {
    Process::fake();
    app(StartSitePublication::class)->start();
    File::put(storage_path('app/private/site-publish/exit-code'), "0\n");

    Livewire::actingAs(User::factory()->create())
        ->test(PublishSiteButton::class)
        ->assertSet('status.state', 'succeeded')
        ->assertSee('Publié à')
        ->assertSee('https://waner1er.github.io/nos-recettes/');
});

test('a failed publication shows the end of its log', function () {
    Process::fake();
    app(StartSitePublication::class)->start();
    File::put(storage_path('app/private/site-publish/publish.log'), "Commit du code\n« git push » a échoué : Permission denied (publickey).\n");
    File::put(storage_path('app/private/site-publish/exit-code'), "1\n");

    Livewire::actingAs(User::factory()->create())
        ->test(PublishSiteButton::class)
        ->assertSet('status.state', 'failed')
        ->assertSee('La publication a échoué')
        ->assertSee('Permission denied (publickey).')
        ->assertSee('Réessayer de publier');
});

test('a guest cannot start a publication', function () {
    Process::fake();

    Livewire::test(PublishSiteButton::class)
        ->call('publish')
        ->assertForbidden();

    Process::assertNothingRan();
});
