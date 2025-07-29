<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Formulaire de configuration -->
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @if($reportData)
            <!-- Informations du véhicule -->
            <div class="bg-white border border-gray-200 rounded-lg p-6 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-xl font-semibold text-gray-900">
                            {{ $reportData['vehicle']->plate_number ?: $reportData['vehicle']->temporary_plate_number ?: 'N/A' }}
                        </h2>
                        <p class="text-sm text-gray-600">
                            {{ $reportData['vehicle']->brand }} {{ $reportData['vehicle']->model }} 
                            @if($reportData['vehicle']->year) ({{ $reportData['vehicle']->year }}) @endif
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm text-gray-600">Perspective</p>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800">
                            {{ ucfirst($reportData['perspective']) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statistiques globales -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-banknotes class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Revenus bruts</p>
                            <p class="text-2xl font-bold text-green-600">{{ number_format($reportData['gross_revenue'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Sur la période</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-chart-pie class="w-8 h-8 text-orange-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Charges totales</p>
                            <p class="text-2xl font-bold text-orange-600">{{ number_format($reportData['total_charges'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Coûts d'exploitation</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-arrow-trending-up class="w-8 h-8 {{ $reportData['net_result'] >= 0 ? 'text-green-600' : 'text-red-600' }} mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Résultat net</p>
                            <p class="text-2xl font-bold {{ $reportData['net_result'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($reportData['net_result'], 0) }} FCFA
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ $reportData['net_result'] >= 0 ? 'Bénéfice' : 'Perte' }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-truck class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Coût par km</p>
                            <p class="text-2xl font-bold text-blue-600">{{ number_format($reportData['cost_per_km'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Coût d'exploitation</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Top véhicules les plus rentables -->
                        <!-- Répartition des coûts -->
            <x-filament::section>
                <x-slot name="heading">
                    💰 Répartition des coûts par catégorie
                </x-slot>
                
                @php
                    $isLeasingContract = isset($reportData['contract_type']) && $reportData['contract_type']?->value === 'leasing';
                    $gridCols = $isLeasingContract ? 'md:grid-cols-3' : 'md:grid-cols-2';
                @endphp
                
                <div class="grid grid-cols-1 {{ $gridCols }} gap-4">
                    <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                        <h4 class="font-medium text-red-900 mb-2">🔧 Maintenance</h4>
                        <p class="text-2xl font-bold text-red-600">
                            {{ number_format($reportData['breakdown']['maintenance_cost'], 0) }} FCFA
                        </p>
                        <p class="text-sm text-red-600">
                            {{ $reportData['total_charges'] > 0 ? number_format(($reportData['breakdown']['maintenance_cost'] / $reportData['total_charges']) * 100, 1) : 0 }}% du total
                        </p>
                        <div class="mt-2 bg-red-200 rounded-full h-2">
                            <div class="bg-red-500 h-2 rounded-full" style="width: {{ $reportData['total_charges'] > 0 ? ($reportData['breakdown']['maintenance_cost'] / $reportData['total_charges']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                    
                    <div class="p-4 bg-orange-50 border border-orange-200 rounded-lg">
                        <h4 class="font-medium text-orange-900 mb-2">⛽ Carburant</h4>
                        <p class="text-2xl font-bold text-orange-600">
                            {{ number_format($reportData['breakdown']['fuel_cost'], 0) }} FCFA
                        </p>
                        <p class="text-sm text-orange-600">
                            {{ $reportData['total_charges'] > 0 ? number_format(($reportData['breakdown']['fuel_cost'] / $reportData['total_charges']) * 100, 1) : 0 }}% du total
                        </p>
                        <div class="mt-2 bg-orange-200 rounded-full h-2">
                            <div class="bg-orange-500 h-2 rounded-full" style="width: {{ $reportData['total_charges'] > 0 ? ($reportData['breakdown']['fuel_cost'] / $reportData['total_charges']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                    
                    @if($isLeasingContract)
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <h4 class="font-medium text-blue-900 mb-2">🏢 Leasing</h4>
                        <p class="text-2xl font-bold text-blue-600">
                            {{ number_format($reportData['breakdown']['leasing_cost'], 0) }} FCFA
                        </p>
                        <p class="text-sm text-blue-600">
                            {{ $reportData['total_charges'] > 0 ? number_format(($reportData['breakdown']['leasing_cost'] / $reportData['total_charges']) * 100, 1) : 0 }}% du total
                        </p>
                        <div class="mt-2 bg-blue-200 rounded-full h-2">
                            <div class="bg-blue-500 h-2 rounded-full" style="width: {{ $reportData['total_charges'] > 0 ? ($reportData['breakdown']['leasing_cost'] / $reportData['total_charges']) * 100 : 0 }}%"></div>
                        </div>
                    </div>
                    @endif
                </div>
                
                <!-- Synthèse financière -->
                <div class="mt-6 p-6 bg-gray-50 border border-gray-200 rounded-lg">
                    <h4 class="font-semibold text-gray-900 mb-4">Synthèse financière</h4>
                    <div class="space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-600">Revenus bruts:</span>
                            <span class="font-medium text-green-600">{{ number_format($reportData['gross_revenue'], 0) }} FCFA</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600">Total des charges:</span>
                            <span class="font-medium text-orange-600">{{ number_format($reportData['total_charges'], 0) }} FCFA</span>
                        </div>
                        <hr class="border-gray-300">
                        <div class="flex justify-between text-lg font-semibold">
                            <span class="text-gray-900">Résultat net:</span>
                            <span class="{{ $reportData['net_result'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($reportData['net_result'], 0) }} FCFA
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Marge nette:</span>
                            <span class="{{ $reportData['net_result'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $reportData['gross_revenue'] > 0 ? number_format(($reportData['net_result'] / $reportData['gross_revenue']) * 100, 1) : 0 }}%
                            </span>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            <!-- Véhicules en perte -->
            @if(!empty($reportData['loss_making_vehicles']))
                <x-filament::section>
                    <x-slot name="heading">
                        ⚠️ Véhicules en situation de perte
                    </x-slot>
                    
                    <div class="space-y-3">
                        @foreach($reportData['loss_making_vehicles'] as $vehicle)
                            <div class="p-4 border-l-4 border-red-500 bg-red-50 rounded-r-lg">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <h4 class="font-medium text-red-900">{{ $vehicle['vehicle']->license_plate }}</h4>
                                        <p class="text-sm text-red-700">
                                            {{ $vehicle['vehicle']->brand }} {{ $vehicle['vehicle']->model }}
                                        </p>
                                        <div class="mt-2 space-y-1">
                                            <p class="text-xs text-red-600">
                                                ROI: {{ number_format($vehicle['roi'], 1) }}% | 
                                                Marge: {{ number_format($vehicle['margin'], 1) }}%
                                            </p>
                                            @if($vehicle['maintenance_cost'] > $vehicle['revenue'] * 0.3)
                                                <p class="text-xs text-red-600 flex items-center">
                                                    <x-heroicon-o-wrench-screwdriver class="w-3 h-3 mr-1" />
                                                    Coûts de maintenance élevés
                                                </p>
                                            @endif
                                            @if($vehicle['utilization_rate'] < 70)
                                                <p class="text-xs text-red-600 flex items-center">
                                                    <x-heroicon-o-clock class="w-3 h-3 mr-1" />
                                                    Sous-utilisation ({{ number_format($vehicle['utilization_rate'], 1) }}%)
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-lg font-bold text-red-600">
                                            {{ number_format($vehicle['profit'], 0) }} FCFA
                                        </div>
                                        <div class="text-sm text-red-600">Perte mensuelle</div>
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
                    📋 Recommandations d'optimisation
                </x-slot>
                
                <div class="space-y-4">
                    @if($reportData['net_result'] < 0)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Véhicule déficitaire</h4>
                                    <p class="text-red-700 text-sm">
                                        Ce véhicule génère une perte de {{ number_format(abs($reportData['net_result']), 0) }} FCFA. 
                                        Évaluez une optimisation des coûts ou une révision des tarifs.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['breakdown']['maintenance_cost'] > $reportData['gross_revenue'] * 0.3)
                        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-wrench-screwdriver class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-yellow-800">Coûts de maintenance élevés</h4>
                                    <p class="text-yellow-700 text-sm">
                                        Les coûts de maintenance représentent 
                                        {{ $reportData['gross_revenue'] > 0 ? number_format(($reportData['breakdown']['maintenance_cost'] / $reportData['gross_revenue']) * 100, 1) : 0 }}% 
                                        des revenus. Considérez une maintenance préventive ou le remplacement du véhicule.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['breakdown']['leasing_cost'] == 0 && $reportData['breakdown']['fuel_cost'] > $reportData['gross_revenue'] * 0.4)
                        <div class="p-4 bg-orange-50 border border-orange-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-fire class="w-5 h-5 text-orange-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-orange-800">Consommation de carburant excessive</h4>
                                    <p class="text-orange-700 text-sm">
                                        Les coûts de carburant sont élevés ({{ number_format($reportData['cost_per_km'], 0) }} FCFA/km). 
                                        Vérifiez l'efficacité du véhicule et les habitudes de conduite.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <x-heroicon-o-light-bulb class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-blue-800">Optimisation continue</h4>
                                <ul class="text-blue-700 text-sm space-y-1 mt-1">
                                    <li>• Surveillez régulièrement les coûts d'exploitation</li>
                                    <li>• Optimisez les itinéraires pour réduire la consommation</li>
                                    <li>• Planifiez la maintenance préventive</li>
                                    <li>• Évaluez la performance financière mensuellement</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    @if($reportData['net_result'] > 0)
                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-arrow-trending-up class="w-5 h-5 text-green-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-green-800">Performance positive</h4>
                                    <p class="text-green-700 text-sm">
                                        Ce véhicule génère un bénéfice de {{ number_format($reportData['net_result'], 0) }} FCFA 
                                        avec une marge de {{ $reportData['gross_revenue'] > 0 ? number_format(($reportData['net_result'] / $reportData['gross_revenue']) * 100, 1) : 0 }}%.
                                        Maintenez cette performance !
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
                    <x-heroicon-o-chart-pie class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Analysez la rentabilité de votre flotte
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Identifiez les véhicules les plus rentables et optimisez votre portefeuille d'actifs.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
