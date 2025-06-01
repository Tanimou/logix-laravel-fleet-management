@php
    $profileName = $user->profile?->profile_name ?? 'Administrateur';
@endphp

<div class="filament-sidebar-footer px-6 py-4 border-t dark:border-gray-700">
    <div class="px-2 py-3 bg-gray-50 dark:bg-gray-800 rounded-lg">
        <div class="flex items-center gap-x-3">
            <div class="flex-1 overflow-hidden">
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                    Profil
                </p>
                <p class="text-sm font-medium text-primary-600 dark:text-primary-400 truncate">
                    {{ $profileName }}
                </p>
            </div>
            
            <x-filament::icon
                icon="heroicon-m-user-circle"
                class="w-5 h-5 text-gray-400 dark:text-gray-500 shrink-0"
            />
        </div>
    </div>
</div>