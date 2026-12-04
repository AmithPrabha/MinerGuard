<x-layouts::app title="Profile picture">
    <flux:heading size="xl" level="1">Profile picture</flux:heading>
    @if (auth()->user()->avatar_path)
        <img class="my-6 size-24 rounded-full object-cover" src="{{ route('avatar.show') }}" alt="Your current profile picture">
    @endif
    <form class="my-6 max-w-md space-y-5" method="post" enctype="multipart/form-data" action="{{ route('avatar.store') }}">
        @csrf
        <flux:input type="file" name="avatar" label="Choose a JPEG or PNG" description="Up to 2 MB and 2048 × 2048 pixels." accept="image/jpeg,image/png" required />
        <flux:button type="submit" variant="primary">Save picture</flux:button>
    </form>
    <flux:link :href="route('security.edit')">Account security</flux:link>
</x-layouts::app>
