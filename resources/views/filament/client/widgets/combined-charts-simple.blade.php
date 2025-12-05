@php
    use Illuminate\Support\Js;
    $commentData = $this->getCommentDistributionData();
    $scoreData = $this->getScoreProgressData();
    $widgetId = $this->getId();
@endphp

<x-filament-widgets::widget>
    <x-filament::section>
        {{-- Filters --}}
        <div class="flex flex-wrap gap-4 mb-6">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    {{ __('Branch') }}
                </label>
                <select wire:model.live="filterBranch" 
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    @foreach($this->getBranchFilters() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    {{ __('Form') }}
                </label>
                <select wire:model.live="filterForm"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                    @foreach($this->getFormFilters() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Hidden trigger for filter updates (NOT in wire:ignore) --}}
        <div style="display: none;" 
             id="chartTrigger-{{ $widgetId }}" 
             data-comment='@json($commentData)' 
             data-score='@json($scoreData)'
             data-branch="{{ $filterBranch }}"
             data-form="{{ $filterForm }}">
        </div>

        {{-- Charts Grid (in wire:ignore to prevent chart destruction) --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" wire:ignore>
            {{-- Comment Distribution Chart --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <h3 class="text-base font-semibold mb-4 text-gray-900 dark:text-white">
                    {{ __('Comment Distribution Percentage by Month') }}
                </h3>
                <div class="relative" style="height: 300px;">
                    <canvas id="commentChart-{{ $widgetId }}"></canvas>
                </div>
            </div>

            {{-- Score Progress Chart --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                <h3 class="text-base font-semibold mb-4 text-gray-900 dark:text-white">
                    {{ __('Average Score Progress by Month') }}
                </h3>
                <div class="relative" style="height: 300px;">
                    <canvas id="scoreChart-{{ $widgetId }}"></canvas>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

@assets
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endassets

@script
<script>
    const widgetId = '{{ $widgetId }}';
    let commentData = {!! Js::from($commentData) !!};
    let scoreData = {!! Js::from($scoreData) !!};
    
    let commentChart = null;
    let scoreChart = null;
    
    // Listen for chart update events from Livewire
    $wire.on('chartsUpdated', () => {
        console.log('========== chartsUpdated event received! ==========');
        
        // Wait a bit for Livewire to update the DOM
        setTimeout(() => {
            console.log('Reading updated data from trigger element...');
            
            // Get new data from the trigger element
            const trigger = document.getElementById('chartTrigger-' + widgetId);
            console.log('Trigger element:', trigger);
            
            if (trigger) {
                const branchFilter = trigger.getAttribute('data-branch');
                const formFilter = trigger.getAttribute('data-form');
                console.log('Filter values from trigger - Branch:', branchFilter, 'Form:', formFilter);
                
                const commentAttr = trigger.getAttribute('data-comment');
                const scoreAttr = trigger.getAttribute('data-score');
                
                console.log('Data attributes length - Comment:', commentAttr?.length, 'Score:', scoreAttr?.length);
                
                const newCommentData = JSON.parse(commentAttr);
                const newScoreData = JSON.parse(scoreAttr);
                
                console.log('Parsed new comment data:', newCommentData);
                console.log('Parsed new score data:', newScoreData);
                
                commentData = newCommentData;
                scoreData = newScoreData;
                
                // Re-initialize charts with new data
                initCharts();
                console.log('========== Charts updated successfully ==========');
            } else {
                console.error('Trigger element not found!');
            }
        }, 300);
    });
    
    function initCharts() {
        console.log('Initializing charts for widget:', widgetId);
        console.log('Chart.js available?', typeof Chart !== 'undefined');
        
        const commentCanvas = document.getElementById('commentChart-' + widgetId);
        const scoreCanvas = document.getElementById('scoreChart-' + widgetId);
        
        console.log('Comment canvas found:', commentCanvas);
        console.log('Score canvas found:', scoreCanvas);
        console.log('Comment data:', commentData);
        console.log('Score data:', scoreData);
        
        if (commentCanvas && typeof Chart !== 'undefined') {
            if (commentChart) {
                commentChart.destroy();
            }
            commentChart = new Chart(commentCanvas, {
                type: 'line',
                data: commentData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) { return value + '%'; }
                            }
                        }
                    },
                    plugins: {
                        legend: { 
                            display: true, 
                            position: 'top' 
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + '%';
                                }
                            }
                        }
                    }
                }
            });
            console.log('Comment chart created:', commentChart);
        } else {
            console.error('Cannot create comment chart. Canvas:', commentCanvas, 'Chart available:', typeof Chart !== 'undefined');
        }
        
        if (scoreCanvas && typeof Chart !== 'undefined') {
            if (scoreChart) {
                scoreChart.destroy();
            }
            scoreChart = new Chart(scoreCanvas, {
                type: 'line',
                data: scoreData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: {
                                callback: function(value) { return value + '%'; }
                            }
                        }
                    },
                    plugins: {
                        legend: { display: true, position: 'top' }
                    }
                }
            });
            console.log('Score chart created:', scoreChart);
        } else {
            console.error('Cannot create score chart. Canvas:', scoreCanvas, 'Chart available:', typeof Chart !== 'undefined');
        }
    }
    
    // Wait for Chart.js AND DOM to be fully ready
    console.log('Checking if Chart.js is loaded...');
    
    function tryInit() {
        console.log('tryInit: Attempting to initialize...');
        const commentCanvas = document.getElementById('commentChart-' + widgetId);
        const scoreCanvas = document.getElementById('scoreChart-' + widgetId);
        console.log('tryInit: Canvas check - Comment:', commentCanvas, 'Score:', scoreCanvas);
        
        if (commentCanvas && scoreCanvas && typeof Chart !== 'undefined') {
            console.log('All requirements met, initializing charts!');
            initCharts();
        } else {
            console.log('Not ready yet, retrying in 100ms...');
            setTimeout(tryInit, 100);
        }
    }
    
    // Start trying after a short delay
    setTimeout(tryInit, 100);
</script>
@endscript
