<x-filament-panels::page>
    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6">
            <div class="border-l-4 border-blue-400 bg-blue-50 dark:bg-blue-900 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-blue-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800 dark:text-blue-200">
                            Configuration des alertes de contrats de leasing
                        </h3>
                        <div class="mt-2 text-sm text-blue-700 dark:text-blue-300">
                            <p>
                                Configurez ici la fréquence à laquelle vous souhaitez être averti des échéances de vos contrats de leasing. 
                                Ces notifications vous aideront à anticiper les renouvellements et échéances importantes.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <form wire:submit="save">
                {{ $this->form }}
            </form>
        </div>
    </div>
</x-filament-panels::page>
