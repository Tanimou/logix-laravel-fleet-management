<div class="space-y-4">
    @if($contract->vehicles->count() > 0)
        <div class="overflow-hidden bg-white dark:bg-gray-800 shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <div class="grid grid-cols-1 gap-4">
                    @foreach($contract->vehicles as $vehicle)
                        <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                            <div class="flex-1">
                                <div class="flex items-center space-x-3">
                                    <div class="flex-shrink-0">
                                        <svg class="w-8 h-8 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l2.414 2.414A1 1 0 0116 10v6a1 1 0 01-1 1z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'Pas de plaque' }}
                                        </div>
                                        <div class="text-sm text-gray-500 dark:text-gray-300">
                                            @if($vehicle->vehicleBrand && $vehicle->vehicleModel)
                                                {{ $vehicle->vehicleBrand->name }} {{ $vehicle->vehicleModel->name }}
                                            @else
                                                Modèle non spécifié
                                            @endif
                                        </div>
                                        @if($vehicle->vin_number)
                                            <div class="text-xs text-gray-400 dark:text-gray-400">
                                                VIN: {{ $vehicle->vin_number }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="flex-shrink-0">
                                <div class="text-right">
                                    <div class="text-sm text-gray-900 dark:text-white">
                                        Assigné au contrat
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $contract->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="mt-1">
                                        @if($vehicle->status === 'Disponible')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-800 text-green-800 dark:text-green-100">
                                                Actif
                                            </span>
                                        @elseif($vehicle->status === 'inactive')
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-800 text-red-800 dark:text-red-100">
                                                Inactif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-600 text-gray-800 dark:text-gray-200">
                                                {{ $vehicle->status ?? 'Inconnu' }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        
        <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-700 rounded-lg p-4">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <svg class="w-5 h-5 text-green-400 dark:text-green-300" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-green-800 dark:text-green-200">
                        Mes véhicules dans ce contrat
                    </h3>
                    <div class="mt-2 text-sm text-green-700 dark:text-green-300">
                        <p>
                            <strong>{{ $contract->vehicles->count() }}</strong> de mes véhicules sont inclus dans ce contrat.
                        </p>
                        <p class="mt-1">
                            Période du contrat: du {{ $contract->start_date?->format('d/m/Y') }} au {{ $contract->end_date?->format('d/m/Y') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-8">
            <svg class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"></path>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l2.414 2.414A1 1 0 0116 10v6a1 1 0 01-1 1z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Aucun véhicule assigné</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Ce contrat n'a aucun de vos véhicules assigné pour le moment.
            </p>
        </div>
    @endif
</div>
