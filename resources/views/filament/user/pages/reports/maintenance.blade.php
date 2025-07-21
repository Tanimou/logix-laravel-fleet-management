<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Formulaire de configuration -->
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @if($reportData)
            <!-- Métriques principales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-wrench-screwdriver class="w-8 h-8 text-red-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Coût total de maintenance</p>
                            <p class="text-2xl font-bold text-red-600">{{ number_format($reportData['total_cost'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Sur la période sélectionnée</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-pause-circle class="w-8 h-8 text-yellow-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Temps d'immobilisation</p>
                            <p class="text-2xl font-bold text-yellow-600">{{ $reportData['total_downtime_hours'] }} heures</p>
                            <p class="text-xs text-gray-500">Total véhicules immobilisés</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-cog class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Interventions</p>
                            <p class="text-2xl font-bold text-blue-600">{{ $reportData['total_interventions'] }}</p>
                            <p class="text-xs text-gray-500">Nombre total d'opérations</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-calculator class="w-8 h-8 text-purple-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Coût moyen</p>
                            <p class="text-2xl font-bold text-purple-600">{{ number_format($reportData['average_cost_per_intervention'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Par intervention</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphiques et analyses -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top 5 des interventions -->
                <x-filament::section>
                    <x-slot name="heading">
                        Top 5 des types d'intervention
                    </x-slot>
                    
                    <div class="space-y-3">
                        @foreach($reportData['top_interventions'] as $type => $count)
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <span class="font-medium">{{ $type ?: 'Non spécifié' }}</span>
                                <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-sm">
                                    {{ $count }} intervention(s)
                                </span>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>

                <!-- Véhicules nécessitant une attention -->
                <x-filament::section>
                    <x-slot name="heading">
                        Véhicules nécessitant une attention
                    </x-slot>
                    
                    @if($reportData['vehicles_needing_attention']->count() > 0)
                        <div class="space-y-3">
                            @foreach($reportData['vehicles_needing_attention'] as $vehicle)
                                <div class="flex items-center justify-between p-3 bg-red-50 border border-red-200 rounded-lg">
                                    <div>
                                        <span class="font-medium">{{ $vehicle->plate_number ?: $vehicle->temporary_plate_number ?: 'N/A' }}</span>
                                        <p class="text-sm text-gray-600">{{ $vehicle->vehicleBrand?->name }} {{ $vehicle->vehicleModel?->name }}</p>
                                    </div>
                                    <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-sm">
                                        Attention requise
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-8">
                            <x-heroicon-o-check-circle class="w-16 h-16 text-green-400 mx-auto mb-4" />
                            <p class="text-gray-500">
                                Aucun véhicule ne nécessite d'attention particulière
                            </p>
                        </div>
                    @endif
                </x-filament::section>
            </div>

            <!-- Alertes et recommandations -->
            <x-filament::section>
                <x-slot name="heading">
                    Analyses et recommandations
                </x-slot>
                
                <div class="space-y-4">
                    @if($reportData['average_cost_per_intervention'] > 50000)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Coût de maintenance élevé</h4>
                                    <p class="text-red-700 text-sm">
                                        Le coût moyen par intervention ({{ number_format($reportData['average_cost_per_intervention'], 0) }} FCFA) 
                                        est supérieur à la norme. Considérez un audit des prestataires.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['total_downtime_hours'] > 168) <!-- Plus d'une semaine -->
                        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-clock class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-yellow-800">Temps d'immobilisation important</h4>
                                    <p class="text-yellow-700 text-sm">
                                        Total de {{ $reportData['total_downtime_hours'] }} heures d'immobilisation. 
                                        Optimisez la planification des maintenances.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <x-heroicon-o-light-bulb class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-blue-800">Recommandation</h4>
                                <p class="text-blue-700 text-sm">
                                    Mettez en place un planning de maintenance préventive pour réduire les coûts 
                                    et améliorer la disponibilité de votre flotte.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </x-filament::section>
        @else
            <!-- Message d'invite -->
            <x-filament::section>
                <div class="text-center py-12">
                    <x-heroicon-o-wrench-screwdriver class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Générez votre rapport de maintenance
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Sélectionnez une période et optionnellement un véhicule, puis cliquez sur "Générer le Rapport".
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
