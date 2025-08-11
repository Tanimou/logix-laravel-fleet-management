<x-filament-panels::page>
    <div class="space-y-6" wire:poll.5s="checkExportStatus">
        <!-- Section d'introduction -->
        <x-filament::section>
            <div class="text-center py-8">
                <x-heroicon-o-chart-bar class="w-16 h-16 text-primary-500 mx-auto mb-4" />
                <h2 class="text-2xl font-bold text-gray-900 mb-2">
                    Bienvenue dans les Rapports Avancés Logix
                </h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Accédez à des analyses approfondies de votre flotte et optimisez vos opérations grâce à des données actionnables.
                </p>
            </div>
        </x-filament::section>

        <!-- Grille des rapports disponibles -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($this->getAvailableReports() as $report)
                @php
                    $colorMappings = [
                        'blue' => [
                            'bg' => 'style="background-color: #dbeafe;"', 
                            'text' => 'text-blue-600 dark:text-blue-400', 
                            'button' => 'style="background-color: #2563eb; color: white;"'
                        ],
                        'green' => [
                            'bg' => 'style="background-color: #dcfce7;"', 
                            'text' => 'text-green-600 dark:text-green-400', 
                            'button' => 'style="background-color: #16a34a; color: white;"'
                        ],
                        'indigo' => [
                            'bg' => 'style="background-color: #e0e7ff;"', 
                            'text' => 'text-indigo-600 dark:text-indigo-400', 
                            'button' => 'style="background-color: #4f46e5; color: white;"'
                        ],
                        'orange' => [
                            'bg' => 'style="background-color: #fed7aa;"', 
                            'text' => 'text-orange-600 dark:text-orange-400', 
                            'button' => 'style="background-color: #ea580c; color: white;"'
                        ],
                        'red' => [
                            'bg' => 'style="background-color: #fee2e2;"', 
                            'text' => 'text-red-600 dark:text-red-400', 
                            'button' => 'style="background-color: #dc2626; color: white;"'
                        ],
                        'yellow' => [
                            'bg' => 'style="background-color: #fef3c7;"', 
                            'text' => 'text-yellow-600 dark:text-yellow-400', 
                            'button' => 'style="background-color: #d97706; color: white;"'
                        ],
                        'purple' => [
                            'bg' => 'style="background-color: #f3e8ff;"', 
                            'text' => 'text-purple-600 dark:text-purple-400', 
                            'button' => 'style="background-color: #9333ea; color: white;"'
                        ],
                    ];
                    $colors = $colorMappings[$report['color']] ?? $colorMappings['blue'];
                @endphp
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6 hover:shadow-lg dark:hover:shadow-gray-900/20 transition-shadow duration-200">
                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-12 h-12 rounded-lg flex items-center justify-center" {!! $colors['bg'] !!}>
                                @if($report['icon'] === 'heroicon-o-chart-bar')
                                    <x-heroicon-o-chart-bar class="w-6 h-6 {{ $colors['text'] }}" />
                                @elseif($report['icon'] === 'heroicon-o-wrench-screwdriver')
                                    <x-heroicon-o-wrench-screwdriver class="w-6 h-6 {{ $colors['text'] }}" />
                                @elseif($report['icon'] === 'heroicon-o-users')
                                    <x-heroicon-o-users class="w-6 h-6 {{ $colors['text'] }}" />
                                @elseif($report['icon'] === 'heroicon-o-fire')
                                    <x-heroicon-o-fire class="w-6 h-6 {{ $colors['text'] }}" />
                                @elseif($report['icon'] === 'heroicon-o-shield-exclamation')
                                    <x-heroicon-o-shield-exclamation class="w-6 h-6 {{ $colors['text'] }}" />
                                @elseif($report['icon'] === 'heroicon-o-banknotes')
                                    <x-heroicon-o-banknotes class="w-6 h-6 {{ $colors['text'] }}" />
                                @elseif($report['icon'] === 'heroicon-o-chart-pie')
                                    <x-heroicon-o-chart-pie class="w-6 h-6 {{ $colors['text'] }}" />
                                @else
                                    <x-heroicon-o-document-text class="w-6 h-6 {{ $colors['text'] }}" />
                                @endif
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-2">
                                {{ $report['title'] }}
                            </h3>
                            <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
                                {{ $report['description'] }}
                            </p>
                            <div class="flex items-center justify-between">
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ $report['category'] }}
                                </span>
                                <a 
                                    href="{{ route('filament.user.resources.advanced-reports.' . $report['route']) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm font-medium rounded-md border border-transparent transition-all duration-200 hover:shadow-md hover:opacity-90"
                                    {!! $colors['button'] !!}
                                >
                                    Voir le rapport
                                    <x-heroicon-o-arrow-right class="w-4 h-4 ml-1" />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Section statistiques rapides -->
        <x-filament::section>
            <x-slot name="heading">
                📊 Aperçu rapide
            </x-slot>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-truck class="w-8 h-8 text-blue-600 dark:text-blue-400 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-blue-800 dark:text-blue-200">Véhicules actifs</p>
                            <p class="text-2xl font-bold text-blue-900 dark:text-blue-100">{{ \App\Models\Vehicle::where('status', 'active')->count() }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-document-text class="w-8 h-8 text-green-600 dark:text-green-400 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-green-800 dark:text-green-200">Contrats actifs</p>
                            <p class="text-2xl font-bold text-green-900 dark:text-green-100">{{ \App\Models\LeasingContract::whereDate('end_date', '>=', now())->count() }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-wrench-screwdriver class="w-8 h-8 text-yellow-600 dark:text-yellow-400 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-yellow-800 dark:text-yellow-200">Maintenances ce mois</p>
                            <p class="text-2xl font-bold text-yellow-900 dark:text-yellow-100">
                                @php
                                    try {
                                        $maintenanceCount = \App\Models\VehicleMaintenance::whereMonth('scheduled_date', now()->month)->count();
                                    } catch (\Exception $e) {
                                        $maintenanceCount = \App\Models\VehicleMaintenance::count();
                                    }
                                @endphp
                                {{ $maintenanceCount }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-exclamation-triangle class="w-8 h-8 text-red-600 dark:text-red-400 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-red-800 dark:text-red-200">Incidents total</p>
                            <p class="text-2xl font-bold text-red-900 dark:text-red-100">
                                {{ \App\Models\ClaimNotice::count() }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Section accès rapide -->
        <x-filament::section>
            <x-slot name="heading">
                🚀 Accès rapide
            </x-slot>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-3">
                    <h4 class="font-medium text-gray-900 dark:text-gray-100">Rapports les plus utilisés</h4>
                    <div class="space-y-2">
                        <a href="{{ route('filament.user.resources.advanced-reports.fleet-performance') }}" 
                           class="flex items-center p-3 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                            <x-heroicon-o-chart-bar class="w-5 h-5 text-blue-600 dark:text-blue-400 mr-3" />
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">Performance de la flotte</span>
                        </a>
                        <a href="{{ route('filament.user.resources.advanced-reports.maintenance') }}" 
                           class="flex items-center p-3 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                            <x-heroicon-o-wrench-screwdriver class="w-5 h-5 text-green-600 dark:text-green-400 mr-3" />
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">Rapport de maintenance</span>
                        </a>
                        <a href="{{ route('filament.user.resources.advanced-reports.financial-contract') }}" 
                           class="flex items-center p-3 bg-gray-50 dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                            <x-heroicon-o-banknotes class="w-5 h-5 text-yellow-600 dark:text-yellow-400 mr-3" />
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">Rapports financiers</span>
                        </a>
                    </div>
                </div>

                <div class="space-y-3">
                    <h4 class="font-medium text-gray-900 dark:text-gray-100">Actions rapides</h4>
                    <div class="space-y-2">
                        <button class="w-full flex items-center justify-between p-3 bg-blue-50 dark:bg-blue-900/20 hover:bg-blue-100 dark:hover:bg-blue-900/30 rounded-lg transition-colors text-left">
                            <div class="flex items-center">
                                <x-heroicon-o-document-arrow-down class="w-5 h-5 text-blue-600 dark:text-blue-400 mr-3" />
                                <span class="text-sm font-medium text-blue-800 dark:text-blue-200">Exporter tous les rapports</span>
                            </div>
                            <x-heroicon-o-chevron-right class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                        </button>
                        
                        <button class="w-full flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 hover:bg-green-100 dark:hover:bg-green-900/30 rounded-lg transition-colors text-left">
                            <div class="flex items-center">
                                <x-heroicon-o-calendar class="w-5 h-5 text-green-600 dark:text-green-400 mr-3" />
                                <span class="text-sm font-medium text-green-800 dark:text-green-200">Programmer des rapports</span>
                            </div>
                            <x-heroicon-o-chevron-right class="w-4 h-4 text-green-600 dark:text-green-400" />
                        </button>
                        
                        <button class="w-full flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 hover:bg-purple-100 dark:hover:bg-purple-900/30 rounded-lg transition-colors text-left">
                            <div class="flex items-center">
                                <x-heroicon-o-cog-6-tooth class="w-5 h-5 text-purple-600 dark:text-purple-400 mr-3" />
                                <span class="text-sm font-medium text-purple-800 dark:text-purple-200">Configurer les alertes</span>
                            </div>
                            <x-heroicon-o-chevron-right class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                        </button>
                    </div>
                </div>
            </div>
        </x-filament::section>

        <!-- Section aide -->
        <x-filament::section>
            <x-slot name="heading">
                💡 Aide et conseils
            </x-slot>
            
            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-6">
                <div class="flex items-start">
                    <x-heroicon-o-information-circle class="w-6 h-6 text-blue-600 dark:text-blue-400 mr-3 mt-0.5" />
                    <div>
                        <h4 class="font-medium text-blue-900 dark:text-blue-100 mb-2">Comment utiliser les rapports avancés ?</h4>
                        <ul class="text-sm text-blue-800 dark:text-blue-200 space-y-1">
                            <li>• Sélectionnez un rapport dans la grille ci-dessus</li>
                            <li>• Configurez les filtres selon vos besoins (période, véhicules, etc.)</li>
                            <li>• Analysez les métriques et recommandations fournies</li>
                            <li>• Exportez les données pour des analyses plus poussées</li>
                        </ul>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

@push('scripts')
<script>
    document.addEventListener('livewire:init', () => {
        // Listen for the downloadExport event from Livewire
        Livewire.on('downloadExport', (data) => {
            console.log('Starting automatic download:', data[0]);
            
            // Create and trigger download
            const link = document.createElement('a');
            link.href = data[0].url;
            link.download = data[0].filename;
            link.style.display = 'none';
            
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            console.log('Download triggered for:', data[0].filename);
        });
    });
</script>
@endpush
