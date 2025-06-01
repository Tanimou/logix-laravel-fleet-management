{{-- resources/views/livewire/notification-bell.blade.php --}}
<x-filament::dropdown placement="bottom-end" shift class="shrink-0">
    {{-- === Trigger (bell icon) === --}}
    <x-slot name="trigger">
        <button type="button"
                class="relative flex items-center justify-center w-10 h-10 rounded-full hover:bg-gray-500/5 dark:hover:bg-gray-300/5 transition">
            <x-heroicon-o-bell class="w-6 h-6 text-gray-500 dark:text-gray-400"/>

            @if ($totalCount > 0)
                <span
                    class="absolute top-1 right-1 min-w-[1rem] h-4 flex items-center justify-center rounded-full bg-danger-500 text-white text-xs font-medium px-1">
                    {{ $totalCount }}
                </span>
            @endif
        </button>
    </x-slot>

    {{-- === The three quick-access items === --}}
    <x-filament::dropdown.list class="min-w-56">
        @foreach ($notifications as $type => $data)
        <x-filament::dropdown.list.item
        tag="a"
        href="{{ route('filament.user.pages.notifications', ['type' => $type]) }}"
        class="flex items-center justify-between"
    >
        <span>{{ $data['label'] }}</span>
    
        @if ($data['count'] > 0)
            <span @class([
                'ml-2 min-w-[1.25rem] rounded-full px-1 py-0.5 text-xs font-medium text-white',
                'bg-danger-500' => $type === 'alert',
                'bg-primary-500' => $type === 'notification',
                'bg-info-500'    => $type === 'reminder',
            ])>
                {{ $data['count'] }}
            </span>
        @endif
    </x-filament::dropdown.list.item>
        @endforeach
    </x-filament::dropdown.list>
</x-filament::dropdown>
