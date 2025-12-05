<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid grid-cols-1 gap-6">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow rounded-lg">
                <div class="p-5">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <x-heroicon-o-document-text class="h-6 w-6 text-gray-400" />
                        </div>
                        <div class="ml-5 w-0 flex-1">
                            <dl>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400 truncate">
                                    {{ __('Analyses') }}
                                </dt>
                                <dd class="text-lg font-medium text-gray-900 dark:text-white">
                                    {{ \App\Models\Analysis::whereIn('branch_id', \App\Services\ManagerScopingService::getManagerBranchIds())->count() }}
                                </dd>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 shadow rounded-lg">
            <div class="px-4 py-5 sm:p-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white">
                    {{ __('Welcome to Client Portal') }}
                </h3>
                <div class="mt-2 max-w-xl text-sm text-gray-500 dark:text-gray-400">
                    <p>{{ __('This portal provides read-only access to your analyses.') }}</p>
                </div>
            </div>
        </div>

        {{-- Render Dashboard Widgets --}}
        @if (method_exists($this, 'getWidgets'))
            <x-filament-widgets::widgets
                :columns="$this->getColumns()"
                :data="
                    [
                        ...(property_exists($this, 'filters') ? ['filters' => $this->filters] : []),
                        ...$this->getWidgetData(),
                    ]
                "
                :widgets="$this->getVisibleWidgets()"
            />
        @endif
    </div>
</x-filament-panels::page>

