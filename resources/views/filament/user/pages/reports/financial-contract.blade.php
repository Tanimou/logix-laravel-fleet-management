<x-filament-panels::page>
    <div class="space-y-6">
        <!-- Formulaire de configuration -->
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @if($reportData)
            <!-- Informations sur le contrat -->
            <x-filament::section>
                <x-slot name="heading">
                    📋 Informations du contrat de location
                </x-slot>
                
                <div class="bg-white border border-gray-200 rounded-lg p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <h4 class="font-medium text-gray-900">Contrat</h4>
                            <p class="text-gray-600">{{ $reportData['contract']->title }}</p>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900">Type</h4>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                Location Fixe
                            </span>
                        </div>
                        <div>
                            <h4 class="font-medium text-gray-900">Statut</h4>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium
                                @if($reportData['contract']->status === 'active') bg-green-100 text-green-800
                                @else bg-gray-100 text-gray-800
                                @endif">
                                {{ ucfirst($reportData['contract']->status) }}
                            </span>
                        </div>
                    </div>
                </div>
            </x-filament::section>

            <!-- Métriques financières du contrat de location -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-banknotes class="w-8 h-8 text-blue-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Loyers dus</p>
                            <p class="text-2xl font-bold text-blue-600">{{ number_format($reportData['total_rent_due'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Sur la période</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-currency-dollar class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Loyers perçus</p>
                            <p class="text-2xl font-bold text-green-600">{{ number_format($reportData['total_rent_received'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Encaissements</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-scale class="w-8 h-8 {{ $reportData['balance'] >= 0 ? 'text-red-600' : 'text-green-600' }} mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Solde</p>
                            <p class="text-2xl font-bold {{ $reportData['balance'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ number_format(abs($reportData['balance']), 0) }} FCFA
                            </p>
                            <p class="text-xs text-gray-500">{{ $reportData['balance'] >= 0 ? 'À recevoir' : 'Avance' }}</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-chart-bar class="w-8 h-8 text-yellow-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Taux de recouvrement</p>
                            <p class="text-2xl font-bold text-yellow-600">
                                {{ $reportData['total_rent_due'] > 0 ? number_format(($reportData['total_rent_received'] / $reportData['total_rent_due']) * 100, 1) : 0 }}%
                            </p>
                            <p class="text-xs text-gray-500">Performance</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Historique des paiements -->
            <x-filament::section>
                <x-slot name="heading">
                    💰 Historique des paiements
                </x-slot>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-left">Date d'échéance</th>
                                <th class="px-4 py-2 text-left">Montant dû</th>
                                <th class="px-4 py-2 text-left">Montant payé</th>
                                <th class="px-4 py-2 text-left">Solde</th>
                                <th class="px-4 py-2 text-left">Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($reportData['payment_history'] as $payment)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="px-4 py-2 font-medium">{{ \Carbon\Carbon::parse($payment->due_date)->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2">{{ number_format($payment->amount_due, 0) }} FCFA</td>
                                    <td class="px-4 py-2">{{ number_format($payment->amount_paid, 0) }} FCFA</td>
                                    <td class="px-4 py-2 {{ ($payment->amount_due - $payment->amount_paid) > 0 ? 'text-red-600' : 'text-green-600' }}">
                                        {{ number_format($payment->amount_due - $payment->amount_paid, 0) }} FCFA
                                    </td>
                                    <td class="px-4 py-2">
                                        @if($payment->amount_paid >= $payment->amount_due)
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Payé
                                            </span>
                                        @elseif($payment->amount_paid > 0)
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                                Partiel
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                Impayé
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                        Aucun paiement trouvé pour cette période
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::section>

            <!-- Recommandations -->
            <x-filament::section>
                <x-slot name="heading">
                    💡 Recommandations
                </x-slot>
                
                <div class="space-y-4">
                    @if($reportData['contract_type'] === 'leasing')
                        @if($reportData['balance'] > 50000)
                            <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
                                <div class="flex items-start">
                                    <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-red-500 mr-2 mt-0.5" />
                                    <div>
                                        <h4 class="font-medium text-red-800">Retard de paiement important</h4>
                                        <p class="text-red-700 text-sm">
                                            Un solde de {{ number_format($reportData['balance'], 0) }} FCFA est en attente. 
                                            Relancez le locataire ou envisagez des mesures de recouvrement.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                        
                        @if(($reportData['total_rent_received'] / max(1, $reportData['total_rent_due'])) < 0.8)
                            <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-lg">
                                <div class="flex items-start">
                                    <x-heroicon-o-exclamation-circle class="w-5 h-5 text-yellow-500 mr-2 mt-0.5" />
                                    <div>
                                        <h4 class="font-medium text-yellow-800">Taux de recouvrement faible</h4>
                                        <p class="text-yellow-700 text-sm">
                                            Le taux de recouvrement est de {{ number_format(($reportData['total_rent_received'] / max(1, $reportData['total_rent_due'])) * 100, 1) }}%. 
                                            Renforcez le suivi des paiements.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @else
                        @if($reportData['remaining_to_pay'] > 100000)
                            <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
                                <div class="flex items-start">
                                    <x-heroicon-o-information-circle class="w-5 h-5 text-blue-500 mr-2 mt-0.5" />
                                    <div>
                                        <h4 class="font-medium text-blue-800">Paiement en attente</h4>
                                        <p class="text-blue-700 text-sm">
                                            {{ number_format($reportData['remaining_to_pay'], 0) }} FCFA sont dus au propriétaire. 
                                            Programmez le virement sous 48h.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif

                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg">
                        <div class="flex items-start">
                            <x-heroicon-o-light-bulb class="w-5 h-5 text-green-500 mr-2 mt-0.5" />
                            <div>
                                <h4 class="font-medium text-green-800">Optimisation financière</h4>
                                <ul class="text-green-700 text-sm space-y-1 mt-1">
                                    <li>• Mettez en place des rappels automatiques pour les échéances</li>
                                    <li>• Négociez des paiements par prélèvement automatique</li>
                                    <li>• Analysez régulièrement la rentabilité par contrat</li>
                                    <li>• Documentez tous les frais et charges pour la transparence</li>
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
                    <x-heroicon-o-currency-dollar class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Analysez la performance financière par contrat
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Obtenez une transparence totale sur les revenus, charges et rentabilité de chaque contrat.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
