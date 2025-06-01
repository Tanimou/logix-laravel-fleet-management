{{-- <x-filament::page>
    <div>
        @if($notifications->isEmpty())
            <div class="flex items-center justify-center h-48">
                <div class="text-center">
                    <x-heroicon-o-bell-slash class="mx-auto h-12 w-12 text-gray-400"/>
                    <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $type === 'all' ? 'Aucune notification' : 'Aucun ' . $type }}</h3>
                    <p class="mt-1 text-sm text-gray-500">{{ $type === 'all' ? 'Vous n\'avez pas de notifications pour le moment.' : 'Vous n\'avez pas de ' . $type . ' pour le moment.' }}</p>
                </div>
            </div>
        @else
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <div class="flex items-center space-x-2">
                        <x-heroicon-o-bell class="h-5 w-5 text-gray-400"/>
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ ucfirst($type) }}s</h2>
                        @if($unreadCount > 0)
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-100 text-primary-800 dark:bg-primary-800 dark:text-primary-100">
                                {{ $unreadCount }} non lu{{ $unreadCount > 1 ? 's' : '' }}
                            </span>
                        @endif
                    </div>

                    @if($unreadCount > 0)
                        <x-filament::button
                            color="gray"
                            size="sm"
                            wire:click="markAllAsRead"
                        >
                            Tout marquer comme lu
                        </x-filament::button>
                    @endif
                </div>

                <div class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-md">
                    <ul role="list" class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($allNotifications as $notification)
                            <li wire:key="{{ $notification->id }}">
                                <div @class([
                                    'px-4 py-4 sm:px-6 hover:bg-gray-50 dark:hover:bg-gray-700 transition duration-150 ease-in-out',
                                    'bg-primary-50 dark:bg-primary-900' => !$notification->is_read
                                ])>
                                    <div class="flex items-center justify-between">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex justify-between items-center mb-1">
                                                <p @class([
                                                    'text-sm font-medium truncate',
                                                    'text-gray-900 dark:text-gray-100' => !$notification->is_read,
                                                    'text-gray-600 dark:text-gray-400' => $notification->is_read,
                                                ])>
                                                    {{ $notification->title }}
                                                </p>
                                                <div class="ml-2 flex flex-shrink-0">
                                                    <p class="text-sm text-gray-500">
                                                        {{ $notification->created_at->diffForHumans() }}
                                                    </p>
                                                </div>
                                            </div>
                                            <p @class([
                                                'text-sm text-gray-500 dark:text-gray-400 truncate',
                                                'font-medium' => !$notification->is_read
                                            ])>
                                                {{ $notification->message }}
                                            </p>
                                        </div>
                                        
                                        @if(!$notification->is_read)
                                            <div class="ml-4 flex-shrink-0">
                                                <x-filament::button
                                                    color="gray"
                                                    size="sm"
                                                    wire:click="markAsRead({{ $notification->id }})"
                                                >
                                                    Marquer comme lu
                                                </x-filament::button>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </div>
</x-filament::page> --}}
