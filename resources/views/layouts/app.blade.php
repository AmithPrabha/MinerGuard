<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main>
        @if(session('status'))
            <p role="status" class="mb-4 rounded-lg border p-3">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
