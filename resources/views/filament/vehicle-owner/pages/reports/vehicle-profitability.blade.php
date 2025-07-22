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
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-purple-100 text-purple-800">
                            {{ ucfirst($reportData['perspective']) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Statistiques globales pour propriétaire -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-banknotes class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Revenus de l'actif</p>
                            <p class="text-2xl font-bold text-blue-600">{{ number_format($reportData['asset_revenue'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Loyers perçus</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-wrench-screwdriver class="w-8 h-8 text-orange-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Charges connues</p>
                            <p class="text-2xl font-bold text-orange-600">{{ number_format($reportData['known_charges'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Maintenance principalement</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-arrow-trending-up class="w-8 h-8 {{ $reportData['net_profitability'] >= 0 ? 'text-green-600' : 'text-red-600' }} mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Rentabilité nette</p>
                            <p class="text-2xl font-bold {{ $reportData['net_profitability'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ number_format($reportData['net_profitability'], 0) }} FCFA
                            </p>
                            <p class="text-xs text-gray-500">
                                {{ $reportData['net_profitability'] >= 0 ? 'Bénéfice propriétaire' : 'Perte' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Analyse financière détaillée pour propriétaire -->
            <x-filament::section>
                <x-slot name="heading">
                    📊 Analyse financière détaillée
                </x-slot>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Revenus -->
                    <div class="p-6 bg-blue-50 border border-blue-200 rounded-lg">
                        <h4 class="font-semibold text-blue-900 mb-4 flex items-center">
                            <x-heroicon-o-banknotes class="w-5 h-5 mr-2" />
                            Revenus de l'actif
                        </h4>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-blue-700">Total reçu:</span>
                                <span class="font-medium text-blue-900">{{ number_format($reportData['asset_revenue'], 0) }} FCFA</span>
                            </div>
                            @if($reportData['vehicle']->leasingContract)
                                <div class="text-sm text-blue-600">
                                    💼 Contrat de leasing actif
                                </div>
                            @else
                                <div class="text-sm text-blue-600">
                                    🤝 Contrat de mise en gestion (85% des revenus)
                                </div>
                            @endif
                        </div>
                    </div>
                    
                    <!-- Charges -->
                    <div class="p-6 bg-orange-50 border border-orange-200 rounded-lg">
                        <h4 class="font-semibold text-orange-900 mb-4 flex items-center">
                            <x-heroicon-o-wrench-screwdriver class="w-5 h-5 mr-2" />
                            Charges connues
                        </h4>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-orange-700">Maintenance:</span>
                                <span class="font-medium text-orange-900">{{ number_format($reportData['known_charges'], 0) }} FCFA</span>
                            </div>
                            <div class="text-sm text-orange-600">
                                ℹ️ Autres charges gérées par l'exploitant
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Résultat final -->
                <div class="mt-6 p-6 {{ $reportData['net_profitability'] >= 0 ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' }} border rounded-lg">
                    <h4 class="font-semibold {{ $reportData['net_profitability'] >= 0 ? 'text-green-900' : 'text-red-900' }} mb-4 flex items-center">
                        <x-heroicon-o-calculator class="w-5 h-5 mr-2" />
                        Rentabilité nette du propriétaire
                    </h4>
                    <div class="space-y-2">
                        <div class="flex justify-between text-lg">
                            <span class="{{ $reportData['net_profitability'] >= 0 ? 'text-green-700' : 'text-red-700' }}">Résultat net:</span>
                            <span class="font-bold {{ $reportData['net_profitability'] >= 0 ? 'text-green-900' : 'text-red-900' }}">
                                {{ number_format($reportData['net_profitability'], 0) }} FCFA
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="{{ $reportData['net_profitability'] >= 0 ? 'text-green-600' : 'text-red-600' }}">Rendement:</span>
                            <span class="{{ $reportData['net_profitability'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                {{ $reportData['asset_revenue'] > 0 ? number_format(($reportData['net_profitability'] / $reportData['asset_revenue']) * 100, 1) : 0 }}%
                            </span>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            <!-- Recommandations pour propriétaire -->
            <x-filament::section>
                <x-slot name="heading">
                    📋 Recommandations pour le propriétaire
                </x-slot>
                
                <div class="space-y-4">
                    @if($reportData['net_profitability'] < 0)
                        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-red-800">Rentabilité négative</h4>
                                    <p class="text-red-700 text-sm">
                                        Votre véhicule génère une perte de {{ number_format(abs($reportData['net_profitability']), 0) }} FCFA. 
                                        Discutez avec l'exploitant pour optimiser l'utilisation ou réviser les termes du contrat.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['known_charges'] > $reportData['asset_revenue'] * 0.5)
                        <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-wrench-screwdriver class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-yellow-800">Coûts de maintenance élevés</h4>
                                    <p class="text-yellow-700 text-sm">
                                        Les coûts de maintenance représentent 
                                        {{ $reportData['asset_revenue'] > 0 ? number_format(($reportData['known_charges'] / $reportData['asset_revenue']) * 100, 1) : 0 }}% 
                                        de vos revenus. Évaluez l'état du véhicule et considérez un remplacement.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                        <div class="flex items-start">
                            <x-heroicon-o-light-bulb class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-blue-800">Gestion d'actif</h4>
                                <ul class="text-blue-700 text-sm space-y-1 mt-1">
                                    <li>• Suivez régulièrement les revenus de location</li>
                                    <li>• Planifiez la maintenance préventive avec l'exploitant</li>
                                    <li>• Évaluez la performance de l'exploitant</li>
                                    <li>• Considérez le renouvellement selon l'âge du véhicule</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    @if($reportData['net_profitability'] > 0)
                        <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-arrow-trending-up class="w-5 h-5 text-green-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-green-800">Actif rentable</h4>
                                    <p class="text-green-700 text-sm">
                                        Votre véhicule génère {{ number_format($reportData['net_profitability'], 0) }} FCFA de bénéfice 
                                        avec un rendement de {{ $reportData['asset_revenue'] > 0 ? number_format(($reportData['net_profitability'] / $reportData['asset_revenue']) * 100, 1) : 0 }}%.
                                        Continuez cette collaboration !
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($reportData['vehicle']->leasingContract)
                        <div class="p-4 bg-purple-50 border border-purple-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-document-text class="w-5 h-5 text-purple-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-purple-800">Contrat de leasing</h4>
                                    <p class="text-purple-700 text-sm">
                                        Votre véhicule est sous contrat de leasing. Les revenus sont garantis selon les termes du contrat.
                                        Surveillez le respect des échéances de paiement.
                                    </p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-4 bg-indigo-50 border border-indigo-200 rounded-lg">
                            <div class="flex items-start">
                                <x-heroicon-o-user-group class="w-5 h-5 text-indigo-500 mr-2 mt-0.5" />
                                <div>
                                    <h4 class="font-medium text-indigo-800">Contrat de gestion</h4>
                                    <p class="text-indigo-700 text-sm">
                                        Votre véhicule est en gestion (85% des revenus). 
                                        Les performances dépendent de l'utilisation effective du véhicule par l'exploitant.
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
