<x-layouts::auth title="MinerGuard">
    <flux:heading size="xl" level="1">MinerGuard</flux:heading>
    <flux:text>Store miner configurations and review every pool change in your account.</flux:text>
    <flux:button :href="route('login')" variant="primary">Sign in</flux:button>
    <flux:link :href="route('register')">Create an account</flux:link>
</x-layouts::auth>
