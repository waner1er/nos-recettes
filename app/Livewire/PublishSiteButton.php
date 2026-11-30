<?php

namespace App\Livewire;

use App\Actions\StartSitePublication;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Bouton flottant « Publier le site » du site local : lance site:publish en arrière-plan
 * et affiche où en est la publication (en cours, publiée, échec).
 */
class PublishSiteButton extends Component
{
    /**
     * @var array{state: 'idle'|'running'|'succeeded'|'failed', startedAt?: string, finishedAt?: string, message?: string}
     */
    public array $status = ['state' => 'idle'];

    public function mount(StartSitePublication $publication): void
    {
        $this->status = $publication->status();
    }

    public function publish(StartSitePublication $publication): void
    {
        abort_unless(auth()->check() && ! config('site.static_export'), 403);

        $publication->start();
        $this->status = $publication->status();
    }

    /**
     * Appelé toutes les deux secondes tant que la publication tourne.
     */
    public function refreshStatus(StartSitePublication $publication): void
    {
        $this->status = $publication->status();
    }

    public function render(): View
    {
        return view('livewire.publish-site-button', [
            'pagesUrl' => StartSitePublication::pagesUrl((string) config('site.repository')),
        ]);
    }
}
