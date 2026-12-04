<x-layouts::app title="Audit history">
    <flux:heading size="xl" level="1">Audit history</flux:heading>
    @forelse ($entries as $entry)
        <article class="space-y-1 border-b py-5 break-all">
            <flux:heading>{{ $entry->miner->name }}</flux:heading>
            <flux:text>{{ $entry->created_at }} UTC · {{ $entry->ip_address }} · {{ auth()->user()->name }}</flux:text>
            <p>Previous <code>{{ $entry->old_pool_url }}</code></p>
            <p>Updated <code>{{ $entry->new_pool_url }}</code></p>
        </article>
    @empty
        <flux:text class="mt-5">Your pool changes will appear here.</flux:text>
    @endforelse
    {{ $entries->links() }}
</x-layouts::app>
