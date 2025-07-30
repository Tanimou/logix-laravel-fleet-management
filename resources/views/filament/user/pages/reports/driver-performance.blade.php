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
                        <x-heroicon-o-users class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Conducteurs analysés</p>
                            <p class="text-2xl font-bold text-blue-600">{{ count($reportData['drivers']) }}</p>
                            <p class="text-xs text-gray-500">Total des conducteurs</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-trophy class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Score moyen</p>
                            <p class="text-2xl font-bold text-green-600">{{ number_format($reportData['average_performance_score'], 1) }}/100</p>
                            <p class="text-xs text-gray-500">Performance globale</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-star class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Meilleur conducteur</p>
                            <p class="text-2xl font-bold text-green-600">{{ !empty($reportData['top_performers']) ? number_format($reportData['top_performers'][0]['performance_score'], 1) . '/100' : 'N/A' }}</p>
                            <p class="text-xs text-gray-500">Score le plus élevé</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-exclamation-triangle class="w-8 h-8 text-red-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Amélioration nécessaire</p>
                            <p class="text-2xl font-bold text-red-600">{{ count(array_filter($reportData['drivers'], fn($d) => $d['performance_score'] < 60)) }}</p>
                            <p class="text-xs text-gray-500">Conducteurs < 60/100</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top performers -->
            @if(!empty($reportData['top_performers']))
                <x-filament::section>
                    <x-slot name="heading">
                        🏆 Top 5 des meilleurs conducteurs
                    </x-slot>
                    
                    <div class="space-y-3">
                        @foreach($reportData['top_performers'] as $index => $performer)
                            <div class="flex items-center justify-between p-4 bg-green-50 border border-green-200 rounded-lg">
                                <div class="flex items-center space-x-4">
                                    <div class="bg-green-100 text-green-800 w-8 h-8 rounded-full flex items-center justify-center font-bold">
                                        {{ $index + 1 }}
                                    </div>
                                    <div>
                                        <h4 class="font-medium text-green-900">{{ $performer['driver']->full_name }}</h4>
                                        <p class="text-sm text-green-700">
                                            {{ $performer['total_trips'] }} trajets | 
                                            {{ number_format($performer['total_revenue'], 0) }} FCFA
                                        </p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-2xl font-bold text-green-600">
                                        {{ number_format($performer['performance_score'], 1) }}/100
                                    </div>
                                    <div class="text-sm text-green-600">Score global</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            <!-- Résumé des alertes -->
            @if($this->hasIncidentAlerts())
                <x-filament::section>
                    <x-slot name="heading">
                        📊 Résumé des alertes ({{ count($this->getIncidentAlertsData()) }} conducteurs avec alertes)
                    </x-slot>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Conducteur</th>
                                    <th class="px-4 py-2 text-left">Limite de vitesse</th>
                                    <th class="px-4 py-2 text-left">Zone de travail</th>
                                    <th class="px-4 py-2 text-left">Zone de stationnement</th>
                                    <th class="px-4 py-2 text-left">Activité après heures</th>
                                    <th class="px-4 py-2 text-left">Début en retard</th>
                                    <th class="px-4 py-2 text-left">Conducteur absent</th>
                                    <th class="px-4 py-2 text-left">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($this->getPaginatedAlertsData() as $driverName => $alerts)
                                    @php
                                        $totalAlerts = array_sum($alerts);
                                        $alertLevel = $totalAlerts > 10 ? 'high' : ($totalAlerts > 5 ? 'medium' : 'low');
                                    @endphp
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium">{{ $driverName }}</td>
                                        <td class="px-4 py-2">
                                            @if($alerts['speed_limit'] > 0)
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full">
                                                    {{ $alerts['speed_limit'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($alerts['working_zone'] > 0)
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-orange-100 text-orange-800 rounded-full">
                                                    {{ $alerts['working_zone'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($alerts['parking_zone'] > 0)
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">
                                                    {{ $alerts['parking_zone'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($alerts['after_hours'] > 0)
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-purple-100 text-purple-800 rounded-full">
                                                    {{ $alerts['after_hours'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($alerts['late_start'] > 0)
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                                    {{ $alerts['late_start'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($alerts['absent_driver'] > 0)
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">
                                                    {{ $alerts['absent_driver'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">0</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">
                                            @if($alertLevel === 'high')
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-red-100 text-red-800 rounded-full">
                                                    {{ $totalAlerts }}
                                                </span>
                                            @elseif($alertLevel === 'medium')
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-800 rounded-full">
                                                    {{ $totalAlerts }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">
                                                    {{ $totalAlerts }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination for alerts -->
                    @if($this->getAlertsTotalPages() > 1)
                        <div class="flex items-center justify-between mt-4 px-4 py-3 bg-gray-50 border-t border-gray-200">
                            <div class="flex items-center text-sm text-gray-700">
                                Affichage de {{ (($alertsCurrentPage - 1) * $alertsPerPage) + 1 }} à 
                                {{ min($alertsCurrentPage * $alertsPerPage, count($this->getIncidentAlertsData())) }} 
                                sur {{ count($this->getIncidentAlertsData()) }} conducteurs avec alertes
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <!-- Bouton Précédent -->
                                <button 
                                    wire:click="previousAlertsPage" 
                                    {{ $alertsCurrentPage <= 1 ? 'disabled' : '' }}
                                    class="px-3 py-1 text-sm border rounded {{ $alertsCurrentPage <= 1 ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                                    Précédent
                                </button>

                                <!-- Numéros de page -->
                                @for($i = 1; $i <= $this->getAlertsTotalPages(); $i++)
                                    @if($i == $alertsCurrentPage)
                                        <span class="px-3 py-1 text-sm bg-blue-600 text-white rounded">{{ $i }}</span>
                                    @elseif(abs($i - $alertsCurrentPage) <= 2 || $i == 1 || $i == $this->getAlertsTotalPages())
                                        <button 
                                            wire:click="goToAlertsPage({{ $i }})" 
                                            class="px-3 py-1 text-sm border rounded bg-white text-gray-700 hover:bg-gray-50">
                                            {{ $i }}
                                        </button>
                                    @elseif(abs($i - $alertsCurrentPage) == 3)
                                        <span class="px-2 py-1 text-sm text-gray-400">...</span>
                                    @endif
                                @endfor

                                <!-- Bouton Suivant -->
                                <button 
                                    wire:click="nextAlertsPage" 
                                    {{ $alertsCurrentPage >= $this->getAlertsTotalPages() ? 'disabled' : '' }}
                                    class="px-3 py-1 text-sm border rounded {{ $alertsCurrentPage >= $this->getAlertsTotalPages() ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                                    Suivant
                                </button>
                            </div>
                        </div>
                    @endif
                </x-filament::section>
            @endif

            <!-- Tableau détaillé des performances -->
            @if($this->hasDrivers())
                <x-filament::section>
                    <x-slot name="heading">
                        Performance détaillée par conducteur ({{ count($reportData['drivers']) }} conducteurs)
                    </x-slot>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Conducteur</th>
                                    <th class="px-4 py-2 text-left">Score Global</th>
                                    <th class="px-4 py-2 text-left">Sécurité</th>
                                    <th class="px-4 py-2 text-left">Productivité</th>
                                    <th class="px-4 py-2 text-left">Rendement énergétique</th>
                                    <th class="px-4 py-2 text-left">Trajets</th>
                                    <th class="px-4 py-2 text-left">Incidents</th>
                                    <th class="px-4 py-2 text-left">Revenu (FCFA)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($this->getPaginatedDrivers() as $driverData)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium">
                                            {{ $driverData['driver']->full_name }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-1 rounded-full text-xs font-medium
                                                @if($driverData['performance_score'] >= 80) bg-green-100 text-green-800
                                                @elseif($driverData['performance_score'] >= 60) bg-yellow-100 text-yellow-800
                                                @else bg-red-100 text-red-800
                                                @endif">
                                                {{ number_format($driverData['performance_score'], 1) }}/100
                                            </span>
                                        </td>
                                        <td class="px-4 py-2">{{ number_format($driverData['safety_score'], 1) }}/100</td>
                                        <td class="px-4 py-2">{{ number_format($driverData['productivity'], 1) }}/100</td>
                                        <td class="px-4 py-2">{{ number_format($driverData['rendement_energetique'], 1) }}%</td>
                                        <td class="px-4 py-2">{{ $driverData['total_trips'] }}</td>
                                        <td class="px-4 py-2">
                                            @if($driverData['incidents_count'] > 0)
                                                <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs">
                                                    {{ $driverData['incidents_count'] }}
                                                </span>
                                            @else
                                                <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">
                                                    0
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-2">{{ number_format($driverData['total_revenue'], 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if($this->getTotalPages() > 1)
                        <div class="flex items-center justify-between mt-4 px-4 py-3 bg-gray-50 border-t border-gray-200">
                            <div class="flex items-center text-sm text-gray-700">
                                Affichage de {{ (($currentPage - 1) * $perPage) + 1 }} à 
                                {{ min($currentPage * $perPage, count($reportData['drivers'])) }} 
                                sur {{ count($reportData['drivers']) }} conducteurs
                            </div>
                            
                            <div class="flex items-center space-x-2">
                                <!-- Bouton Précédent -->
                                <button 
                                    wire:click="previousPage" 
                                    {{ $currentPage <= 1 ? 'disabled' : '' }}
                                    class="px-3 py-1 text-sm border rounded {{ $currentPage <= 1 ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                                    Précédent
                                </button>

                                <!-- Numéros de page -->
                                @for($i = 1; $i <= $this->getTotalPages(); $i++)
                                    @if($i == $currentPage)
                                        <span class="px-3 py-1 text-sm bg-blue-600 text-white rounded">{{ $i }}</span>
                                    @elseif(abs($i - $currentPage) <= 2 || $i == 1 || $i == $this->getTotalPages())
                                        <button 
                                            wire:click="goToPage({{ $i }})" 
                                            class="px-3 py-1 text-sm border rounded bg-white text-gray-700 hover:bg-gray-50">
                                            {{ $i }}
                                        </button>
                                    @elseif(abs($i - $currentPage) == 3)
                                        <span class="px-2 py-1 text-sm text-gray-400">...</span>
                                    @endif
                                @endfor

                                <!-- Bouton Suivant -->
                                <button 
                                    wire:click="nextPage" 
                                    {{ $currentPage >= $this->getTotalPages() ? 'disabled' : '' }}
                                    class="px-3 py-1 text-sm border rounded {{ $currentPage >= $this->getTotalPages() ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                                    Suivant
                                </button>
                            </div>
                        </div>
                    @endif
                </x-filament::section>
            @endif

            <!-- Conducteurs nécessitant une attention -->
            @if(!empty($reportData['bottom_performers']))
                <x-filament::section>
                    <x-slot name="heading">
                        ⚠️ Conducteurs nécessitant une formation
                    </x-slot>
                    
                    <div class="space-y-3">
                        @foreach($reportData['bottom_performers'] as $performer)
                            @if($performer['performance_score'] < 60)
                                <div class="flex items-center justify-between p-4 bg-red-50 border border-red-200 rounded-lg">
                                    <div>
                                        <h4 class="font-medium text-red-900">{{ $performer['driver']->full_name }}</h4>
                                        <p class="text-sm text-red-700">
                                            @if($performer['safety_score'] < 60)
                                                • Score de sécurité faible ({{ number_format($performer['safety_score'], 1) }}/100)
                                            @endif
                                            @if($performer['productivity'] < 60)
                                                • Rentabilité insuffisante ({{ number_format($performer['productivity'], 1) }}/100)
                                            @endif
                                            @if($performer['rendement_energetique'] < 80)
                                                • Conformité à améliorer ({{ number_format($performer['rendement_energetique'], 1) }}%)
                                            @endif
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-xl font-bold text-red-600">
                                            {{ number_format($performer['performance_score'], 1) }}/100
                                        </div>
                                        <div class="text-sm text-red-600">Action requise</div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </x-filament::section>
            @endif

            <!-- Recommandations -->
            <x-filament::section>
                <x-slot name="heading">
                    Recommandations d'amélioration
                </x-slot>
                
                <div class="space-y-4">
                    @php
                        $lowPerformers = array_filter($reportData['drivers'], fn($d) => $d['performance_score'] < 60);
                        $highIncidents = array_filter($reportData['drivers'], fn($d) => $d['incidents_count'] > 2);
                        $lowCompliance = array_filter($reportData['drivers'], fn($d) => $d['rendement_energetique'] < 80);
                    @endphp

                    @if(count($lowPerformers) > 0)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Formation urgente requise</h4>
                                    <p class="text-red-700 text-sm">
                                        {{ count($lowPerformers) }} conducteur(s) ont un score inférieur à 60/100. 
                                        Planifiez des formations de remise à niveau.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(count($highIncidents) > 0)
                        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-shield-exclamation class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-yellow-800">Sensibilisation à la sécurité</h4>
                                    <p class="text-yellow-700 text-sm">
                                        {{ count($highIncidents) }} conducteur(s) ont plus de 2 incidents. 
                                        Renforcez la formation en sécurité routière.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <x-heroicon-o-light-bulb class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-blue-800">Programme de reconnaissance</h4>
                                <p class="text-blue-700 text-sm">
                                    Mettez en place un système de récompenses pour les conducteurs les plus performants 
                                    afin de maintenir la motivation et améliorer les standards.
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
                    <x-heroicon-o-users class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Évaluez la performance de vos conducteurs
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Générez un rapport détaillé pour identifier les top performers et les conducteurs nécessitant une formation.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
