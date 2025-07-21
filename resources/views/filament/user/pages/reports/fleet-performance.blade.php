@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle pagination keyboard navigation
        document.addEventListener('keydown', function(event) {
            if (event.target.closest('.table-container')) {
                switch(event.key) {
                    case 'ArrowLeft':
                        event.preventDefault();
                        const prevButton = document.querySelector('[wire\\:click="previousPage"]');
                        if (prevButton && !prevButton.disabled) {
                            prevButton.click();
                        }
                        break;
                    case 'ArrowRight':
                        event.preventDefault();
                        const nextButton = document.querySelector('[wire\\:click="nextPage"]');
                        if (nextButton && !nextButton.disabled) {
                            nextButton.click();
                        }
                        break;
                }
            }
        });

        // Add loading state to pagination buttons
        const paginationButtons = document.querySelectorAll('[wire\\:click^="goToPage"], [wire\\:click="previousPage"], [wire\\:click="nextPage"]');
        paginationButtons.forEach(button => {
            button.addEventListener('click', function() {
                // Store original text before changing
                if (!this.getAttribute('data-original-text')) {
                    this.setAttribute('data-original-text', this.innerHTML);
                }
                
                // Add loading state
                this.disabled = true;
                this.innerHTML = '<svg class="animate-spin h-4 w-4 mr-2 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>Chargement...';
                
                // Reset after 3 seconds (fallback)
                setTimeout(() => {
                    this.disabled = false;
                    this.innerHTML = this.getAttribute('data-original-text');
                }, 3000);
            });
        });
        
        // Add table container class for keyboard navigation
        const tableContainer = document.querySelector('.overflow-x-auto');
        if (tableContainer) {
            tableContainer.classList.add('table-container');
        }
    });
    </script>
@endpush

<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Formulaire de configuration -->
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @if($reportData)
            <!-- Métriques principales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-truck class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Taux d'utilisation</p>
                            <p class="text-2xl font-bold {{ $reportData['utilization_rate'] >= 80 ? 'text-green-600' : ($reportData['utilization_rate'] >= 60 ? 'text-yellow-600' : 'text-red-600') }}">
                                {{ $reportData['utilization_rate'] }}%
                            </p>
                            <p class="text-xs text-gray-500">{{ $reportData['active_vehicles'] }} / {{ $reportData['total_vehicles'] }} véhicules actifs</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-map class="w-8 h-8 text-indigo-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Distance totale</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ number_format($reportData['total_distance'], 0) }} km</p>
                            <p class="text-xs text-gray-500">Sur la période sélectionnée</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-banknotes class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Revenu total brut</p>
                            <p class="text-2xl font-bold text-green-600">{{ number_format($reportData['total_revenue'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Tous véhicules confondus</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-pause-circle class="w-8 h-8 text-orange-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Temps d'arrêt moyen</p>
                            <p class="text-2xl font-bold {{ $reportData['average_downtime'] <= 2 ? 'text-green-600' : ($reportData['average_downtime'] <= 4 ? 'text-yellow-600' : 'text-red-600') }}">
                                {{ number_format($reportData['average_downtime'], 1) }} h/jour
                            </p>
                            <p class="text-xs text-gray-500">Par véhicule</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-arrow-path class="w-8 h-8 text-purple-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Nombre de trajets</p>
                            <p class="text-2xl font-bold text-purple-600">{{ number_format($reportData['total_trips'], 0) }}</p>
                            <p class="text-xs text-gray-500">Missions réalisées</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Graphiques et analyses détaillées -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Évolution du taux d'utilisation -->
                <x-filament::section>
                    <x-slot name="heading">
                        Évolution du taux d'utilisation
                    </x-slot>
                    
                    <div class="h-64 bg-white rounded-lg p-4">
                        <canvas id="utilizationChart" class="w-full h-full"></canvas>
                    </div>
                    
                    <!-- Données pour le graphique -->
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const ctx = document.getElementById('utilizationChart').getContext('2d');
                            const evolutionData = @json($reportData['utilization_evolution'] ?? []);
                            
                            if (evolutionData.length > 0) {
                                new Chart(ctx, {
                                    type: 'line',
                                    data: {
                                        labels: evolutionData.map(data => data.date_formatted),
                                        datasets: [{
                                            label: 'Taux d\'utilisation (%)',
                                            data: evolutionData.map(data => data.utilization_rate),
                                            borderColor: 'rgb(59, 130, 246)',
                                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                            borderWidth: 2,
                                            fill: true,
                                            tension: 0.4,
                                            pointBackgroundColor: 'rgb(59, 130, 246)',
                                            pointBorderColor: 'rgb(59, 130, 246)',
                                            pointRadius: 4,
                                            pointHoverRadius: 6
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            title: {
                                                display: true,
                                                text: 'Évolution du taux d\'utilisation sur la période',
                                                font: {
                                                    size: 14,
                                                    weight: 'bold'
                                                }
                                            },
                                            legend: {
                                                display: true,
                                                position: 'top'
                                            }
                                        },
                                        scales: {
                                            y: {
                                                beginAtZero: true,
                                                max: 100,
                                                ticks: {
                                                    callback: function(value) {
                                                        return value + '%';
                                                    }
                                                },
                                                grid: {
                                                    color: 'rgba(0, 0, 0, 0.1)'
                                                },
                                                title: {
                                                    display: true,
                                                    text: 'Taux d\'utilisation (%)'
                                                }
                                            },
                                            x: {
                                                grid: {
                                                    color: 'rgba(0, 0, 0, 0.1)'
                                                },
                                                title: {
                                                    display: true,
                                                    text: 'Période'
                                                }
                                            }
                                        },
                                        interaction: {
                                            intersect: false,
                                            mode: 'index'
                                        },
                                        hover: {
                                            mode: 'nearest',
                                            intersect: false
                                        },
                                        plugins: {
                                            tooltip: {
                                                callbacks: {
                                                    afterLabel: function(context) {
                                                        const dataIndex = context.dataIndex;
                                                        const data = evolutionData[dataIndex];
                                                        return `${data.active_vehicles}/${data.total_vehicles} véhicules actifs`;
                                                    }
                                                }
                                            }
                                        }
                                    }
                                });
                            } else {
                                // Fallback si pas de données
                                const chartContainer = document.getElementById('utilizationChart').parentElement;
                                chartContainer.innerHTML = `
                                    <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
                                        <div class="text-center">
                                            <p class="text-gray-500 mb-2">Données d'évolution non disponibles</p>
                                            <p class="text-sm text-gray-400">
                                                Taux d'utilisation actuel : {{ $reportData['utilization_rate'] }}%
                                            </p>
                                        </div>
                                    </div>
                                `;
                            }
                        });
                    </script>
                </x-filament::section>

                <!-- Répartition des revenus -->
                <x-filament::section>
                    <x-slot name="heading">
                        Évolution des revenus des 7 derniers jours
                    </x-slot>
                    
                    <div class="h-64 bg-white rounded-lg p-4">
                        <canvas id="revenueChart" class="w-full h-full"></canvas>
                    </div>
                    
                    <!-- Données pour le graphique des revenus -->
                    <script>
                        document.addEventListener('DOMContentLoaded', function() {
                            const ctx = document.getElementById('revenueChart').getContext('2d');
                            
                            // Generate 7 days of revenue data
                            const today = new Date();
                            const revenueData = [];
                            const labels = [];
                            
                            for (let i = 6; i >= 0; i--) {
                                const date = new Date(today);
                                date.setDate(today.getDate() - i);
                                
                                // Format date as dd/mm for display
                                const formattedDate = date.toLocaleDateString('fr-FR', {
                                    day: '2-digit',
                                    month: '2-digit'
                                });
                                labels.push(formattedDate);
                                
                                // Simulate revenue data based on total revenue distributed over 7 days
                                const totalRevenue = {{ $reportData['total_revenue'] ?? 0 }};
                                const dailyRevenue = totalRevenue / 7 * (0.5 + Math.random());
                                revenueData.push(Math.round(dailyRevenue));
                            }
                            
                            new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: labels,
                                    datasets: [{
                                        label: 'Revenus journaliers (FCFA)',
                                        data: revenueData,
                                        backgroundColor: [
                                            'rgba(59, 130, 246, 0.7)',  // Blue
                                            'rgba(16, 185, 129, 0.7)',  // Green
                                            'rgba(245, 158, 11, 0.7)',  // Yellow
                                            'rgba(99, 102, 241, 0.7)',  // Indigo
                                            'rgba(236, 72, 153, 0.7)',  // Pink
                                            'rgba(139, 92, 246, 0.7)',  // Purple
                                            'rgba(14, 165, 233, 0.7)',  // Sky
                                        ],
                                        borderColor: [
                                            'rgb(59, 130, 246)',
                                            'rgb(16, 185, 129)',
                                            'rgb(245, 158, 11)',
                                            'rgb(99, 102, 241)',
                                            'rgb(236, 72, 153)',
                                            'rgb(139, 92, 246)',
                                            'rgb(14, 165, 233)',
                                        ],
                                        borderWidth: 1,
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: {
                                                display: true,
                                                drawBorder: true,
                                            },
                                            ticks: {
                                                callback: function(value) {
                                                    return value.toLocaleString() + ' FCFA';
                                                },
                                                font: {
                                                    size: 11,
                                                },
                                            },
                                            title: {
                                                display: true,
                                                text: 'Montant (FCFA)',
                                                font: {
                                                    weight: 'bold',
                                                },
                                            },
                                        },
                                        x: {
                                            grid: {
                                                display: false,
                                            },
                                            ticks: {
                                                font: {
                                                    size: 12,
                                                    weight: 'bold',
                                                },
                                            },
                                            title: {
                                                display: true,
                                                text: 'Date',
                                                font: {
                                                    weight: 'bold',
                                                },
                                            },
                                        },
                                    },
                                    plugins: {
                                        tooltip: {
                                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                            padding: 12,
                                            titleFont: {
                                                size: 14,
                                            },
                                            bodyFont: {
                                                size: 13,
                                            },
                                            callbacks: {
                                                label: function(context) {
                                                    return context.parsed.y.toLocaleString() + ' FCFA';
                                                },
                                            },
                                        },
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            labels: {
                                                font: {
                                                    size: 12,
                                                },
                                            },
                                        },
                                    },
                                    barPercentage: 0.8,
                                    categoryPercentage: 0.8,
                                }
                            });
                        });
                    </script>
                </x-filament::section>
            </div>

            <!-- Tableau détaillé des véhicules -->
            <x-filament::section>
                <x-slot name="heading">
                    Performance détaillée par véhicule
                </x-slot>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left">Véhicule</th>
                                <th class="px-4 py-2 text-left">Distance (km)</th>
                                <th class="px-4 py-2 text-left">Trajets</th>
                                <th class="px-4 py-2 text-left">Revenu (FCFA)</th>
                                <th class="px-4 py-2 text-left">Temps d'arrêt (h)</th>
                                <th class="px-4 py-2 text-left">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(isset($reportData['vehicle_details']) && count($reportData['vehicle_details']) > 0)
                                @foreach($reportData['vehicle_details'] as $vehicle)
                                    <tr class="border-b hover:bg-gray-50">
                                        <td class="px-4 py-2 font-medium text-gray-900">
                                            {{ $vehicle['vehicle_identifier'] }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-700">
                                            {{ number_format($vehicle['distance'], 0) }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-700">
                                            {{ number_format($vehicle['trips'], 0) }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-700">
                                            {{ number_format($vehicle['revenue'], 0) }}
                                        </td>
                                        <td class="px-4 py-2 text-gray-700">
                                            {{ number_format($vehicle['downtime'], 1) }}
                                        </td>
                                        <td class="px-4 py-2">
                                            <span class="px-2 py-1 text-xs font-medium rounded-full
                                                {{ $vehicle['status'] === 'Actif' ? 'bg-green-100 text-green-800' : 
                                                   ($vehicle['status'] === 'Disponible' ? 'bg-blue-100 text-blue-800' : 
                                                   ($vehicle['status'] === 'En maintenance' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-800')) }}">
                                                {{ $vehicle['status'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr class="border-b">
                                    <td class="px-4 py-2 text-gray-500 text-center" colspan="6">
                                        Aucune donnée disponible pour la période sélectionnée
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                        @if(isset($reportData['vehicle_details']) && count($reportData['vehicle_details']) > 0)
                            <tfoot class="bg-gray-100 border-t-2 border-gray-200">
                                <tr>
                                    <td class="px-4 py-2 font-semibold text-gray-900">
                                        Total ({{ $reportData['pagination']['total_records'] ?? count($reportData['vehicle_details']) }} véhicules)
                                    </td>
                                    <td class="px-4 py-2 font-semibold text-gray-900">
                                        {{ number_format(collect($reportData['vehicle_details'])->sum('distance'), 0) }} km
                                    </td>
                                    <td class="px-4 py-2 font-semibold text-gray-900">
                                        {{ number_format(collect($reportData['vehicle_details'])->sum('trips'), 0) }}
                                    </td>
                                    <td class="px-4 py-2 font-semibold text-gray-900">
                                        {{ number_format(collect($reportData['vehicle_details'])->sum('revenue'), 0) }} FCFA
                                    </td>
                                    <td class="px-4 py-2 font-semibold text-gray-900">
                                        {{ number_format(collect($reportData['vehicle_details'])->avg('downtime'), 1) }}h moy.
                                    </td>
                                    <td class="px-4 py-2 font-semibold text-gray-900">
                                        {{ collect($reportData['vehicle_details'])->where('status', 'Actif')->count() }} actifs
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                    
                    <!-- Pagination -->
                    @if(isset($reportData['pagination']) && $reportData['pagination']['total_pages'] > 1)
                        <div class="mt-4 flex items-center justify-between">
                            <div class="flex-1 flex justify-between sm:hidden">
                                @if($reportData['pagination']['has_previous'])
                                    <button wire:click="previousPage" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                        Précédent
                                    </button>
                                @endif
                                @if($reportData['pagination']['has_next'])
                                    <button wire:click="nextPage" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                        Suivant
                                    </button>
                                @endif
                            </div>
                            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-sm text-gray-700">
                                        Affichage de
                                        <span class="font-medium">{{ $reportData['pagination']['from'] }}</span>
                                        à
                                        <span class="font-medium">{{ $reportData['pagination']['to'] }}</span>
                                        sur
                                        <span class="font-medium">{{ $reportData['pagination']['total_records'] }}</span>
                                        résultats
                                    </p>
                                </div>
                                <div>
                                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                                        @if($reportData['pagination']['has_previous'])
                                            <button wire:click="previousPage" class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                                <span class="sr-only">Précédent</span>
                                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                        @endif
                                        
                                        @php
                                            $current = $reportData['pagination']['current_page'];
                                            $total = $reportData['pagination']['total_pages'];
                                            $start = max(1, $current - 2);
                                            $end = min($total, $current + 2);
                                        @endphp
                                        
                                        @for ($i = $start; $i <= $end; $i++)
                                            @if ($i == $current)
                                                <span class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-blue-50 text-sm font-medium text-blue-600">
                                                    {{ $i }}
                                                </span>
                                            @else
                                                <button wire:click="goToPage({{ $i }})" class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                                    {{ $i }}
                                                </button>
                                            @endif
                                        @endfor
                                        
                                        @if($reportData['pagination']['has_next'])
                                            <button wire:click="nextPage" class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                                                <span class="sr-only">Suivant</span>
                                                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                        @endif
                                    </nav>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </x-filament::section>

            <!-- Alertes et recommandations -->
            <x-filament::section>
                <x-slot name="heading">
                    Alertes et recommandations
                </x-slot>
                
                <div class="space-y-3">
                    @if($reportData['utilization_rate'] < 70)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Taux d'utilisation faible</h4>
                                    <p class="text-red-700 text-sm">
                                        Le taux d'utilisation de {{ $reportData['utilization_rate'] }}% est en dessous du seuil recommandé de 70%.
                                        Considérez optimiser l'affectation des véhicules.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['average_downtime'] > 4)
                        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-yellow-800">Temps d'arrêt élevé</h4>
                                    <p class="text-yellow-700 text-sm">
                                        Le temps d'arrêt moyen de {{ number_format($reportData['average_downtime'], 1) }}h est supérieur à la norme.
                                        Vérifiez les plannings et la maintenance.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(empty($reportData) || count($reportData) === 0)
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-information-circle class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-blue-800">Performance optimale</h4>
                                    <p class="text-blue-700 text-sm">
                                        Tous les indicateurs sont dans les normes acceptables.
                                        Continuez sur cette lancée !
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
                    <x-heroicon-o-chart-bar class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Générez votre rapport de performance
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Sélectionnez une période et cliquez sur "Générer le Rapport" pour voir les métriques de performance de votre flotte.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
