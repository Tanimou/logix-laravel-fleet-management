<div class="space-y-4">
    @if(!empty($payment->attachments) && is_array($payment->attachments))
        <div class="grid grid-cols-1 gap-4">
            @foreach($payment->attachments as $index => $attachment)
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border">
                    <div class="flex items-center space-x-3">
                        @php
                            $extension = pathinfo($attachment, PATHINFO_EXTENSION);
                            $filename = basename($attachment);
                        @endphp
                        
                        @if(in_array($extension, ['jpg', 'jpeg', 'png', 'gif']))
                            <svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        @elseif($extension === 'pdf')
                            <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                            </svg>
                        @else
                            <svg class="w-8 h-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        @endif
                        
                        <div>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{ $filename }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ strtoupper($extension) }} • 
                                @if(Storage::disk('public')->exists($attachment))
                                    {{ number_format(Storage::disk('public')->size($attachment) / 1024, 1) }} KB
                                @else
                                    Taille inconnue
                                @endif
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-center space-x-2">
                        @if(Storage::disk('public')->exists($attachment))
                            @if(in_array($extension, ['jpg', 'jpeg', 'png', 'gif']))
                                <button 
                                    type="button"
                                    onclick="window.open('{{ Storage::disk('public')->url($attachment) }}', '_blank')"
                                    class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300"
                                >
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    Voir
                                </button>
                            @endif
                            
                            <a 
                                href="{{ Storage::disk('public')->url($attachment) }}" 
                                download="{{ $filename }}"
                                class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-green-600 dark:text-green-400 hover:text-green-800 dark:hover:text-green-300"
                            >
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Télécharger
                            </a>
                        @else
                            <span class="text-xs text-red-500 dark:text-red-400">
                                Fichier non trouvé
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        
        <div class="mt-6 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
            <div class="flex items-start space-x-3">
                <svg class="w-5 h-5 text-blue-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div>
                    <h4 class="text-sm font-medium text-blue-900 dark:text-blue-100">
                        Information
                    </h4>
                    <p class="text-sm text-blue-700 dark:text-blue-300 mt-1">
                        Ces documents ont été joints comme justificatifs pour le paiement 
                        du {{ $payment->due_date->format('d/m/Y') }} 
                        ({{ number_format($payment->amount_paid, 0, ',', ' ') }} CFA).
                    </p>
                </div>
            </div>
        </div>
    @else
        <div class="text-center py-8">
            <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            <p class="text-gray-500 dark:text-gray-400">
                Aucun justificatif joint à ce paiement
            </p>
        </div>
    @endif
</div>
