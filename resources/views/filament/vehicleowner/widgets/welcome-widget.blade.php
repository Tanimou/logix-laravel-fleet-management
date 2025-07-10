<x-filament-widgets::widget>
    <x-filament::section>
        <div class="text-center">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">
                {{ $welcome_message }}
            </h2>
            <p class="text-gray-600 dark:text-gray-400 mb-6">
                Gérez vos informations de véhicule et suivez vos contrats en toute simplicité.
            </p>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg">
                    <div class="text-green-600 dark:text-green-400 font-semibold">
                        Contrats Actifs
                    </div>
                    <div class="text-2xl font-bold text-green-700 dark:text-green-300">
                        {{ $active_contracts_count }}
                    </div>
                    <div class="text-xs text-green-600 dark:text-green-400 mt-1">
                        Contrats en cours
                    </div>
                </div>
                
                <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                    <div class="text-blue-600 dark:text-blue-400 font-semibold">
                        Véhicules Assignés
                    </div>
                    <div class="text-2xl font-bold text-blue-700 dark:text-blue-300">
                        {{ $active_vehicles_count }}
                    </div>
                    <div class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                        Dans les contrats actifs
                    </div>
                </div>
                
                <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg">
                    <div class="text-amber-600 dark:text-amber-400 font-semibold">
                        Notifications
                    </div>
                    <div class="text-2xl font-bold text-amber-700 dark:text-amber-300">
                        0
                    </div>
                    <div class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                        Messages en attente
                    </div>
                </div>
            </div>

            
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
