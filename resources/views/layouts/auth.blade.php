{{-- Pages de connexion du site local, dans le style du carnet (voir DESIGN.md). --}}
<x-layouts::site :title="$title ?? null">
    <x-site.top-bar />

    <main class="mx-auto flex max-w-[640px] flex-col gap-8 px-4 pt-12 pb-18 sm:px-7">
        {{ $slot }}
    </main>
</x-layouts::site>
