<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Formulaire de configuration -->
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @if($reportData)
            <!-- Statistiques globales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-fire class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Consommation totale</p>
                            <p class="text-2xl font-bold text-blue-600">{{ number_format($reportData['total_consumption'], 0) }} L</p>
                            <p class="text-xs text-gray-500">Sur la période</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-currency-dollar class="w-8 h-8 text-yellow-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Coût total carburant</p>
                            <p class="text-2xl font-bold text-yellow-600">{{ number_format($reportData['total_fuel_cost'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Dépenses carburant</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-chart-bar class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Consommation moyenne</p>
                            <p class="text-2xl font-bold text-green-600">{{ number_format($reportData['average_consumption'], 1) }} L/100km</p>
                            <p class="text-xs text-gray-500">Performance flotte</p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Évolution de la consommation -->
            <x-filament::section>
                <x-slot name="heading">
                    📈 Évolution de la consommation par période
                </x-slot>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left">Période</th>
                                <th class="px-4 py-2 text-left">Consommation (L)</th>
                                <th class="px-4 py-2 text-left">Coût (FCFA)</th>
                                <th class="px-4 py-2 text-left">Distance (km)</th>
                                <th class="px-4 py-2 text-left">Moy. L/100km</th>
                                <th class="px-4 py-2 text-left">Évolution</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($reportData['consumption_by_period'] as $period)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-2 font-medium">{{ $period['period'] }}</td>
                                    <td class="px-4 py-2">{{ number_format($period['consumption'], 1) }} L</td>
                                    <td class="px-4 py-2">{{ number_format($period['cost'], 0) }} FCFA</td>
                                    <td class="px-4 py-2">{{ number_format($period['distance'], 0) }} km</td>
                                    <td class="px-4 py-2">
                                        <span class="px-2 py-1 rounded-full text-xs font-medium
                                            @if($period['avg_consumption'] <= 8) bg-green-100 text-green-800
                                            @elseif($period['avg_consumption'] <= 10) bg-yellow-100 text-yellow-800
                                            @else bg-red-100 text-red-800
                                            @endif">
                                            {{ number_format($period['avg_consumption'], 1) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2">
                                        @if($period['evolution'] > 0)
                                            <span class="text-red-600 flex items-center">
                                                <x-heroicon-o-arrow-trending-up class="w-4 h-4 mr-1" />
                                                +{{ number_format($period['evolution'], 1) }}%
                                            </span>
                                        @elseif($period['evolution'] < 0)
                                            <span class="text-green-600 flex items-center">
                                                <x-heroicon-o-arrow-trending-down class="w-4 h-4 mr-1" />
                                                {{ number_format($period['evolution'], 1) }}%
                                            </span>
                                        @else
                                            <span class="text-gray-500">Stable</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <!-- Consommation par véhicule -->
            <x-filament::section>
                <x-slot name="heading">
                    🚗 Consommation par véhicule
                </x-slot>
                
                <div class="space-y-4">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Véhicule</th>
                                    <th class="px-4 py-2 text-left">Marque/Modèle</th>
                                    <th class="px-4 py-2 text-left">Distance (km)</th>
                                    <th class="px-4 py-2 text-left">Carburant (L)</th>
                                    <th class="px-4 py-2 text-left">Coût (FCFA)</th>
                                    <th class="px-4 py-2 text-left">Consommation</th>
                                    <th class="px-4 py-2 text-left">Performance</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($this->getPaginatedVehicles() as $vehicleData)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium">
                                            {{ $vehicleData['vehicle']->plate_number ?? $vehicleData['vehicle']->temporary_plate_number ?? 'N/A' }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-600">
                                            {{ $vehicleData['vehicle']->brand ?? 'N/A' }} {{ $vehicleData['vehicle']->model ?? '' }}
                                        </td>
                                        <td class="px-4 py-2">{{ number_format($vehicleData['distance'], 0) }}</td>
                                        <td class="px-4 py-2">{{ number_format($vehicleData['fuel_liters'], 1) }}</td>
                                        <td class="px-4 py-2">{{ number_format($vehicleData['fuel_cost'], 0) }}</td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-1 rounded-full text-xs font-medium
                                                @if($vehicleData['consumption_per_100km'] <= 8) bg-green-100 text-green-800
                                                @elseif($vehicleData['consumption_per_100km'] <= 10) bg-yellow-100 text-yellow-800
                                                @else bg-red-100 text-red-800
                                                @endif">
                                                {{ number_format($vehicleData['consumption_per_100km'], 1) }} L/100km
                                            </span>
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($vehicleData['consumption_per_100km'] <= 8)
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                    <x-heroicon-s-check-circle class="w-3 h-3 mr-1" />
                                                    Excellente
                                                </span>
                                            @elseif($vehicleData['consumption_per_100km'] <= 10)
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                    <x-heroicon-s-exclamation-circle class="w-3 h-3 mr-1" />
                                                    Correcte
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                    <x-heroicon-s-x-circle class="w-3 h-3 mr-1" />
                                                    À améliorer
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Controls -->
                    @if($this->getTotalPages() > 1 || $totalVehicles > 10)
                        <div class="flex items-center justify-between px-4 py-3 bg-white border-t border-gray-200 sm:px-6">
                            <div class="flex items-center justify-between w-full">
                                <div class="flex items-center space-x-4">
                                    <p class="text-sm text-gray-700">
                                        Affichage de
                                        <span class="font-medium">{{ $this->getStartRecord() }}</span>
                                        à
                                        <span class="font-medium">{{ $this->getEndRecord() }}</span>
                                        sur
                                        <span class="font-medium">{{ $totalVehicles }}</span>
                                        véhicules
                                    </p>
                                    
                                    <!-- Per Page Selector -->
                                    <div class="flex items-center space-x-2">
                                        <label for="perPage" class="text-sm text-gray-700">Afficher:</label>
                                        <select 
                                            wire:change="changePerPage($event.target.value)" 
                                            class="border border-gray-300 rounded-md px-2 py-1 text-sm"
                                            id="perPage">
                                            <option value="10" @if($perPage == 10) selected @endif>10</option>
                                            <option value="25" @if($perPage == 25) selected @endif>25</option>
                                            <option value="50" @if($perPage == 50) selected @endif>50</option>
                                            <option value="100" @if($perPage == 100) selected @endif>100</option>
                                        </select>
                                        <span class="text-sm text-gray-700">par page</span>
                                    </div>
                                </div>
                                
                                @if($this->getTotalPages() > 1)
                                    <div>
                                        <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                            <!-- Previous Button -->
                                            <button 
                                                wire:click="previousPage" 
                                                @if($currentPage <= 1) disabled @endif
                                                class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                <span class="sr-only">Précédent</span>
                                                <x-heroicon-s-chevron-left class="h-5 w-5" />
                                            </button>

                                            <!-- Page Numbers -->
                                            @for($i = 1; $i <= $this->getTotalPages(); $i++)
                                                @if($i == $currentPage)
                                                    <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-blue-50 text-sm font-medium text-blue-600">
                                                        {{ $i }}
                                                    </span>
                                                @elseif($i == 1 || $i == $this->getTotalPages() || ($i >= $currentPage - 2 && $i <= $currentPage + 2))
                                                    <button 
                                                        wire:click="goToPage({{ $i }})"
                                                        class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                                        {{ $i }}
                                                    </button>
                                                @elseif($i == $currentPage - 3 || $i == $currentPage + 3)
                                                    <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700">
                                                        ...
                                                    </span>
                                                @endif
                                            @endfor

                                            <!-- Next Button -->
                                            <button 
                                                wire:click="nextPage" 
                                                @if($currentPage >= $this->getTotalPages()) disabled @endif
                                                class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed">
                                                <span class="sr-only">Suivant</span>
                                                <x-heroicon-s-chevron-right class="h-5 w-5" />
                                            </button>
                                        </nav>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </x-filament::section>

        

            <!-- Alertes carburant -->
            @if(!empty($reportData['fuel_alerts']))
                <x-filament::section>
                    <x-slot name="heading">
                        ⚠️ Alertes consommation
                    </x-slot>
                    
                    <div class="space-y-3">
                        @foreach($reportData['fuel_alerts'] as $alert)
                            <div class="p-4 border-l-4 
                                @if($alert['type'] === 'high_consumption') border-red-500 bg-red-50
                                @elseif($alert['type'] === 'cost_spike') border-orange-500 bg-orange-50
                                @else border-yellow-500 bg-yellow-50
                                @endif rounded-r-lg">
                                <div class="flex items-start">
                                    @if($alert['type'] === 'high_consumption')
                                        <x-heroicon-o-fire class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                    @elseif($alert['type'] === 'cost_spike')
                                        <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-orange-500 mr-2 mt-0.5" />
                                    @else
                                        <x-heroicon-o-information-circle class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                    @endif
                                    <div>
                                        <h4 class="font-medium">{{ $alert['title'] }}</h4>
                                        <p class="text-sm text-gray-600">{{ $alert['message'] }}</p>
                                        @if(isset($alert['vehicle']))
                                            <p class="text-xs text-gray-500 mt-1">
                                                Véhicule: {{ $alert['vehicle']->plate_number ?? $alert['vehicle']->temporary_plate_number ?? 'N/A' }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            <!-- Recommandations d'optimisation -->
            <x-filament::section>
                <x-slot name="heading">
                    Recommandations d'optimisation
                </x-slot>
                
                <div class="space-y-4">
                    @if($reportData['average_consumption'] > 10)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Consommation excessive</h4>
                                    <p class="text-red-700 text-sm">
                                        La consommation moyenne de {{ number_format($reportData['average_consumption'], 1) }} L/100km est au-dessus des standards.
                                        Formez vos conducteurs à l'éco-conduite et vérifiez l'état des véhicules.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <x-heroicon-o-light-bulb class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-blue-800">Plan d'économies</h4>
                                <ul class="text-blue-700 text-sm space-y-1 mt-1">
                                    <li>• Surveillez la pression des pneus régulièrement</li>
                                    <li>• Planifiez des formations d'éco-conduite</li>
                                    <li>• Optimisez les itinéraires pour réduire les distances</li>
                                    <li>• Envisagez le renouvellement des véhicules les plus consommateurs</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    @if($reportData['potential_savings'] > 100000)
                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-banknotes class="w-5 h-5 text-green-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-green-800">Potentiel d'économies important</h4>
                                    <p class="text-green-700 text-sm">
                                        Vous pourriez économiser jusqu'à {{ number_format($reportData['potential_savings'], 0) }} FCFA 
                                        en optimisant la consommation de vos véhicules les moins performants.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </x-filament::section>
        @else
            <!-- Message d'invite -->
            <x-filament::section>
                <div class="text-center py-12">
                    <x-heroicon-o-fire class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Analysez la consommation de carburant
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Obtenez des insights détaillés sur les coûts et l'efficacité énergétique de votre flotte.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
