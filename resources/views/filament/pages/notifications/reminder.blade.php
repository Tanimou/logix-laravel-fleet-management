<x-filament::page>
    <div class="space-y-6">
        {{-- Summary card --}}
        <x-filament::card>
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                        Rappels
                    </h3>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ $unreadCount }} non lus
                    </p>
                </div>
                <x-heroicon-o-bell class="w-8 h-8 text-info-500" />
            </div>
        </x-filament::card>

        {{-- Reminders list --}}
        <x-filament::card>
            @if($this->notifications->count())
                <div class="space-y-4">
                    @foreach($this->notifications as $notification)
                        <div @class([
                            'p-4 rounded-lg border transition-colors',
                            'bg-gray-50 border-gray-200 dark:bg-gray-800 dark:border-gray-700' => $notification->is_read,
                            'bg-info-50 border-info-200 dark:bg-info-800/20 dark:border-info-700' => !$notification->is_read,
                        ])>
                            <div class="flex items-start justify-between">
                                <div class="space-y-1">
                                    <h4 class="text-sm font-medium text-gray-900 dark:text-white">
                                        {{ $notification->title }}
                                    </h4>

                                    @if($notification->body)
                                        <p class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $notification->body }}
                                        </p>
                                    @endif

                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $notification->created_at->diffForHumans() }}
                                    </p>
                                </div>

                                @if(!$notification->is_read)
                                    <x-filament::button
                                        color="gray"
                                        size="sm"
                                        icon="heroicon-m-check"
                                        wire:click="markAsRead('{{ $notification->id }}')"
                                    >
                                        Marquer comme lu
                                    </x-filament::button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    {{ $this->notifications->links() }}
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-6 space-y-4">
                    <div class="flex items-center justify-center w-16 h-16 rounded-full bg-info-50 dark:bg-info-800/20">
                        <x-heroicon-o-bell class="w-8 h-8 text-info-500" />
                    </div>
                    <div class="text-center">
                        <h3 class="text-sm font-medium text-gray-900 dark:text-white">
                            Aucun rappel
                        </h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Vous n'avez aucun rappel pour le moment.
                        </p>
                    </div>
                </div>
            @endif
        </x-filament::card>
    </div>
</x-filament::page>
