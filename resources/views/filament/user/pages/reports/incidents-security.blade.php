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
                            <p class="text-xs text-gray-500">En cours de traitement</p>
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
                        <x-heroicon-o-currency-euro class="w-8 h-8 text-yellow-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Coût total</p>
                            <p class="text-2xl font-bold text-yellow-600">{{ number_format($reportData['total_actual_cost'], 0, ',', ' ') }}FCFA</p>
                            <p class="text-xs text-gray-500">Coûts réels</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Répartition par type d'incident -->
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center">
                        <x-heroicon-o-chart-pie class="w-5 h-5 mr-2" />
                        Répartition des incidents par type
                    </div>
                </x-slot>
                
                @if($reportData['incidents_by_type']->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                        @foreach($reportData['incidents_by_type'] as $type => $count)
                            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200">
                                <div class="text-2xl font-bold text-blue-900">{{ $count }}</div>
                                <div class="text-sm text-blue-700 font-medium">{{ $type ?: 'Non spécifié' }}</div>
                                <div class="text-xs text-blue-600 mt-1">
                                    {{ round(($count / $reportData['total_incidents']) * 100, 1) }}% du total
                                </div>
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

            <!-- Répartition par priorité -->
            @if($reportData['incidents_by_priority']->count() > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center">
                            <x-heroicon-o-flag class="w-5 h-5 mr-2" />
                            Répartition par priorité
                        </div>
                    </x-slot>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach($reportData['incidents_by_priority'] as $priority => $count)
                            <div class="p-4 rounded-lg border
                                @if($priority === 'Critique') bg-red-50 border-red-200
                                @elseif($priority === 'Haute') bg-orange-50 border-orange-200
                                @elseif($priority === 'Moyenne') bg-yellow-50 border-yellow-200
                                @else bg-gray-50 border-gray-200
                                @endif
                            ">
                                <div class="text-2xl font-bold
                                    @if($priority === 'Critique') text-red-900
                                    @elseif($priority === 'Haute') text-orange-900
                                    @elseif($priority === 'Moyenne') text-yellow-900
                                    @else text-gray-900
                                    @endif
                                ">{{ $count }}</div>
                                <div class="text-sm font-medium
                                    @if($priority === 'Critique') text-red-700
                                    @elseif($priority === 'Haute') text-orange-700
                                    @elseif($priority === 'Moyenne') text-yellow-700
                                    @else text-gray-700
                                    @endif
                                ">{{ $priority }}</div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            <!-- Top véhicules à incidents -->
            @if($reportData['incidents_by_vehicle']->count() > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center">
                            <x-heroicon-o-truck class="w-5 h-5 mr-2" />
                            Véhicules les plus impliqués
                        </div>
                    </x-slot>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Véhicule</th>
                                    <th class="px-4 py-2 text-center">Total incidents</th>
                                    <th class="px-4 py-2 text-center">Résolus</th>
                                    <th class="px-4 py-2 text-center">Coût total</th>
                                    <th class="px-4 py-2 text-center">Taux résolution</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reportData['incidents_by_vehicle']->take(10) as $vehiclePlate => $data)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium">{{ $vehiclePlate }}</td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs font-medium">
                                                {{ $data['count'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs font-medium">
                                                {{ $data['resolved'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-center font-medium">
                                            {{ number_format($data['total_cost'], 0, ',', ' ') }}FCFA
                                        </td>
                                        <td class="px-4 py-2 text-center">
                                            @php
                                                $resolutionRate = $data['count'] > 0 ? round(($data['resolved'] / $data['count']) * 100) : 0;
                                            @endphp
                                            <div class="flex items-center justify-center">
                                                <div class="w-12 bg-gray-200 rounded-full h-2 mr-2">
                                                    <div class="bg-green-600 h-2 rounded-full" style="width: {{ $resolutionRate }}%"></div>
                                                </div>
                                                <span class="text-xs">{{ $resolutionRate }}%</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            <!-- Top conducteurs à incidents -->
            @if($reportData['incidents_by_driver']->count() > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center">
                            <x-heroicon-o-user-group class="w-5 h-5 mr-2" />
                            Conducteurs les plus impliqués
                        </div>
                    </x-slot>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Conducteur</th>
                                    <th class="px-4 py-2 text-center">Total incidents</th>
                                    <th class="px-4 py-2 text-center">Résolus</th>
                                    <th class="px-4 py-2 text-center">Coût total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reportData['incidents_by_driver']->take(10) as $driverName => $data)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium">{{ $driverName }}</td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs font-medium">
                                                {{ $data['count'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs font-medium">
                                                {{ $data['resolved'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-center font-medium">
                                            {{ number_format($data['total_cost'], 0, ',', ' ') }}FCFA
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-filament::section>
            @endif

            <!-- Incidents récents -->
            @if(count($reportData['recent_incidents']) > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center">
                            <x-heroicon-o-clock class="w-5 h-5 mr-2" />
                            Incidents récents
                        </div>
                    </x-slot>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Date</th>
                                    <th class="px-4 py-2 text-left">Type</th>
                                    <th class="px-4 py-2 text-left">Véhicule</th>
                                    <th class="px-4 py-2 text-left">Conducteur</th>
                                    <th class="px-4 py-2 text-left">Lieu</th>
                                    <th class="px-4 py-2 text-left">Priorité</th>
                                    <th class="px-4 py-2 text-left">Statut</th>
                                    <th class="px-4 py-2 text-left">Coût</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reportData['recent_incidents'] as $incident)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2">
                                            {{ \Carbon\Carbon::parse($incident->claim_date)->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">
                                                {{ $incident->incident_type_label ?? 'Non spécifié' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 font-medium">
                                            {{ $incident->vehicle->plate_number ?? $incident->vehicle->temporary_plate_number ?? 'N/A' }}
                                        </td>
                                        <td class="px-4 py-2">
                                            {{ $incident->driver->full_name ?? 'N/A' }}
                                        </td>
                                        <td class="px-4 py-2">{{ $incident->claim_location }}</td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-1 rounded-full text-xs
                                                @if($incident->priority === 'critical') bg-red-100 text-red-800
                                                @elseif($incident->priority === 'high') bg-orange-100 text-orange-800
                                                @elseif($incident->priority === 'medium') bg-yellow-100 text-yellow-800
                                                @else bg-gray-100 text-gray-800
                                                @endif
                                            ">
                                                {{ $incident->priority_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-1 rounded-full text-xs
                                                @if($incident->status === 'resolved' || $incident->status === 'closed') bg-green-100 text-green-800
                                                @elseif($incident->status === 'in_progress') bg-blue-100 text-blue-800
                                                @else bg-yellow-100 text-yellow-800
                                                @endif
                                            ">
                                                {{ $incident->status_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 font-medium">
                                            {{ $incident->actual_cost ? number_format($incident->actual_cost, 0, ',', ' ') . 'FCFA' : 
                                               ($incident->estimated_cost ? '~' . number_format($incident->estimated_cost, 0, ',', ' ') . 'FCFA' : '-') }}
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
                    <div class="flex items-center">
                        <x-heroicon-o-light-bulb class="w-5 h-5 mr-2" />
                        Analyses et recommandations de sécurité
                    </div>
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
                                        est préoccupante. Renforcez la formation des conducteurs et les contrôles préventifs.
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
                                        peut être amélioré. Optimisez vos processus de gestion des incidents et de communication.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['average_incident_cost'] > 1000)
                        <div class="p-4 bg-orange-50 border border-orange-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-currency-euro class="w-5 h-5 text-orange-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-orange-800">Coût moyen élevé</h4>
                                    <p class="text-orange-700 text-sm">
                                        Le coût moyen par incident ({{ number_format($reportData['average_incident_cost'], 0, ',', ' ') }}FCFA) 
                                        est élevé. Considérez des mesures préventives et une meilleure maintenance préventive.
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
                            <x-heroicon-o-academic-cap class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-blue-800">Recommandations</h4>
                                <ul class="text-blue-700 text-sm mt-2 space-y-1">
                                    <li>• Organisez des formations de sécurité routière régulières</li>
                                    <li>• Mettez en place un système de suivi proactif des véhicules</li>
                                    <li>• Analysez les causes récurrentes d'incidents pour les prévenir</li>
                                    <li>• Établissez des procédures de maintenance préventive</li>
                                    <li>• Utilisez les données de télématique pour identifier les comportements à risque</li>
                                </ul>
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
