<x-layouts::app :title="$miner->name">
    <flux:heading size="xl" level="1">{{ $miner->name }}</flux:heading>
    <flux:text>{{ $miner->ip_address }} · {{ $miner->worker_name }}</flux:text>
    <form method="post" class="mt-8 max-w-xl space-y-5" action="{{ route('miners.pool',$miner) }}" onsubmit="return confirm('Save this pool URL for this miner?')">
        @csrf @method('PATCH')
        <flux:input name="pool_url" label="Stored pool URL" :value="old('pool_url',$miner->pool_url)" required />
        <flux:button type="submit" variant="primary">Update stored pool</flux:button>
    </form>
</x-layouts::app>
