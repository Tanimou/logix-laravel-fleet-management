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
                            <p class="text-2xl font-bold text-blue-600">{{ number_format($reportData['expected_payments'], 0) }} FCFA</p>
                            <p class="text-xs text-gray-500">Sur la période</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white border border-gray-200 rounded-lg p-4">
                    <div class="flex items-center">
                        <x-heroicon-o-currency-dollar class="w-8 h-8 text-green-600 mr-3" />
                        <div>
                            <p class="text-sm font-medium text-gray-600">Loyers perçus</p>
                            <p class="text-2xl font-bold text-green-600">{{ number_format($reportData['total_payments'], 0) }} FCFA</p>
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
                                {{ $reportData['expected_payments'] > 0 ? number_format(($reportData['total_payments'] / $reportData['expected_payments']) * 100, 1) : 0 }}%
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
                            @forelse($reportData['rent_payments'] as $payment)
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

        @else
            <!-- Message d'invite -->
            <x-filament::section>
                <div class="text-center py-12">
                    <x-heroicon-o-banknotes class="w-16 h-16 text-gray-400 mx-auto mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Générez votre rapport financier de contrat de location
                    </h3>
                    <p class="text-gray-500 mb-6">
                        Sélectionnez un contrat et une période pour analyser les performances financières.
                    </p>
                    <p class="text-sm text-gray-400">
                        Disponible uniquement pour les contrats de location fixe
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
