<div class="flex items-center gap-2">
    @php
        $latestTransaction = $getRecord()->driverAppTransactions->first();
    @endphp
    @if(in_array($getRecord()->status, ['pending', 'partially_completed']) && 
        $latestTransaction && 
        $latestTransaction->wave_launch_url)
        <a href="{{ $latestTransaction->wave_launch_url }}" 
           target="_blank"
           class="text-primary-600 hover:text-primary-900">
            <x-heroicon-o-eye class="w-5 h-5" />
        </a>
    @else
        <span class="text-gray-500">Aucun</span>
    @endif
</div>
