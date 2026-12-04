<?php
use Livewire\Attributes\Title;
use Livewire\Component;
new #[Title('Dashboard')] class extends Component {};
?>
<section class="space-y-8">
    <flux:heading size="xl" level="1">Dashboard</flux:heading>
    <flux:text>Manage the configurations stored for your miners.</flux:text>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ([['My miners', auth()->user()->miners()->count(), 'miners.index'], ['Pool changes', auth()->user()->audits()->count(), 'audit'], ['Two-factor authentication', auth()->user()->two_factor_confirmed_at ? 'Enabled' : 'Disabled', 'security.edit']] as [$label, $value, $route])
            <a href="{{ route($route) }}" class="rounded-xl border border-zinc-300 p-5 dark:border-zinc-600">
                <flux:text>{{ $label }}</flux:text><flux:heading size="xl">{{ $value }}</flux:heading>
            </a>
        @endforeach
    </div>
    <flux:button variant="primary" :href="route('miners.create')">Add miner</flux:button>
</section>
