<x-layouts::app title="My miners">
    <div class="mb-6 flex items-center justify-between"><flux:heading level="1" size="xl">My miners</flux:heading><flux:button :href="route('miners.create')">Add miner</flux:button></div>
    @forelse ($miners as $miner)
        <a class="block border-b py-4" href="{{ route('miners.show',$miner) }}"><flux:heading>{{ $miner->name }}</flux:heading><flux:text>{{ $miner->ip_address }} · {{ $miner->worker_name }}</flux:text></a>
    @empty
        <flux:text>You have no miners yet.</flux:text>
    @endforelse
    {{ $miners->links() }}
</x-layouts::app>
