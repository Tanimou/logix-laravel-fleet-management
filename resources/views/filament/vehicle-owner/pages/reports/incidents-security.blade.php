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
                        <x-heroicon-o-exclamation-triangle class="w-8 h-8 text-red-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Incidents ouverts</p>
                            <p class="text-2xl font-bold text-red-600">{{ $reportData['open_incidents'] }}</p>
                            <p class="text-xs text-gray-500">En cours de résolution</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-check-circle class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Incidents résolus</p>
                            <p class="text-2xl font-bold text-green-600">{{ $reportData['resolved_incidents'] }}</p>
                            <p class="text-xs text-gray-500">Traités avec succès</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-clock class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Temps de résolution</p>
                            <p class="text-2xl font-bold text-blue-600">{{ $reportData['average_resolution_time_days'] }} jours</p>
                            <p class="text-xs text-gray-500">Durée moyenne</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-chart-bar class="w-8 h-8 text-yellow-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Fréquence</p>
                            <p class="text-2xl font-bold text-yellow-600">{{ $reportData['frequency_per_10000km'] }}</p>
                            <p class="text-xs text-gray-500">Pour 10 000 km</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Répartition par type -->
            <x-filament::section>
                <x-slot name="heading">
                    Répartition des incidents par type
                </x-slot>
                
                @if($reportData['incidents_by_type']->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($reportData['incidents_by_type'] as $type => $count)
                            <div class="bg-gray-50 p-4 rounded-lg text-center">
                                <div class="text-2xl font-bold text-gray-900">{{ $count }}</div>
                                <div class="text-sm text-gray-600">{{ $type ?: 'Non spécifié' }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8">
                        <x-heroicon-o-shield-check class="w-16 h-16 text-green-400 mx-auto mb-4" />
                        <p class="text-gray-500">Aucun incident enregistré sur cette période</p>
                    </div>
                @endif
            </x-filament::section>

            <!-- Incidents récents -->
            @if(count($reportData['recent_incidents']) > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        Incidents récents
                    </x-slot>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Date</th>
                                    <th class="px-4 py-2 text-left">Véhicule</th>
                                    <th class="px-4 py-2 text-left">Type</th>
                                    <th class="px-4 py-2 text-left">Lieu</th>
                                    <th class="px-4 py-2 text-left">Statut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reportData['recent_incidents'] as $incident)
                                    <tr class="border-b">
                                        <td class="px-4 py-2">
                                            {{ \Carbon\Carbon::parse($incident->claim_date)->format('d/m/Y') }}
                                        </td>
                                        <td class="px-4 py-2">
                                            {{ $incident->vehicle->plate_number ?? $incident->vehicle->temporary_plate_number ?? 'N/A' }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">
                                                {{ $incident->categorie ?? 'Non spécifié' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2">{{ $incident->claim_location }}</td>
                                        <td class="px-4 py-2">
                                            <span class="bg-gray-100 text-gray-800 px-2 py-1 rounded-full text-xs">
                                                En cours
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            <!-- Analyses et recommandations -->
            <x-filament::section>
                <x-slot name="heading">
                    Analyses et recommandations de sécurité
                </x-slot>
                
                <div class="space-y-4">
                    @if($reportData['frequency_per_10000km'] > 2)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Fréquence d'incidents élevée</h4>
                                    <p class="text-red-700 text-sm">
                                        La fréquence de {{ $reportData['frequency_per_10000km'] }} incidents pour 10 000 km 
                                        est préoccupante. Renforcez la formation des conducteurs.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['average_resolution_time_days'] > 7)
                        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-clock class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-yellow-800">Temps de résolution long</h4>
                                    <p class="text-yellow-700 text-sm">
                                        Le temps moyen de résolution ({{ $reportData['average_resolution_time_days'] }} jours) 
                                        peut être amélioré. Optimisez vos processus de gestion des incidents.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['open_incidents'] == 0)
                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-shield-check class="w-5 h-5 text-green-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-green-800">Excellente gestion</h4>
                                    <p class="text-green-700 text-sm">
                                        Aucun incident en attente. Votre équipe gère efficacement la sécurité de la flotte.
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
                                    Mettez en place des formations de sécurité routière régulières et 
                                    un système de suivi proactif pour prévenir les incidents.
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
                    <x-heroicon-o-shield-exclamation class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Générez votre rapport d'incidents et sécurité
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Analysez la sécurité de votre flotte en sélectionnant une période et en générant le rapport.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
