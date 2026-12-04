<x-layouts::app title="Add miner">
    <flux:heading size="xl" level="1">Add miner</flux:heading>
    <form class="mt-6 max-w-xl space-y-5" method="post" action="{{ route('miners.store') }}">
        @csrf
        @foreach (['name'=>'Miner name','ip_address'=>'IP address','pool_url'=>'Pool URL','worker_name'=>'Worker name'] as $key=>$label)
            <flux:input :name="$key" :label="$label" :value="old($key)" required />
        @endforeach
        <flux:text>Example pool URL <code>stratum+ssl://pool.example.com:443</code></flux:text>
        <flux:button variant="primary" type="submit">Save miner</flux:button>
    </form>
</x-layouts::app>
