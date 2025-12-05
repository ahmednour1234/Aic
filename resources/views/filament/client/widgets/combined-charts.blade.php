@php
    $commentData = $this->getCommentDistributionData();
    $scoreData = $this->getScoreProgressData();
@endphp

<script>
    function combinedCharts() {
        return {
            commentChart: null,
            scoreChart: null,
            commentData: @json($commentData),
            scoreData: @json($scoreData),
            
            async init() {
                console.log('Alpine: CombinedCharts init() called');
                console.log('Comment Data:', this.commentData);
                console.log('Score Data:', this.scoreData);
                
                await this.loadChartJS();
                await this.$nextTick();
                this.renderCharts();
            },
            
            loadChartJS() {
                return new Promise((resolve) => {
                    if (typeof Chart !== 'undefined') {
                        console.log('Chart.js already available');
                        resolve();
                    } else {
                        console.log('Loading Chart.js from CDN...');
                        const script = document.createElement('script');
                        script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
                        script.onload = () => {
                            console.log('Chart.js loaded successfully');
                            resolve();
                        };
                        script.onerror = () => {
                            console.error('Failed to load Chart.js');
                            resolve();
                        };
                        document.head.appendChild(script);
                    }
                });
            },
            
            renderCharts() {
                console.log('renderCharts: Starting...');
                console.log('Comment canvas ref:', this.$refs.commentCanvas);
                console.log('Score canvas ref:', this.$refs.scoreCanvas);
                
                if (typeof Chart === 'undefined') {
                    console.error('Chart is still undefined!');
                    return;
                }
            
                // Comment Distribution Chart
                if (this.$refs.commentCanvas) {
                    if (this.commentChart) {
                        this.commentChart.destroy();
                    }
                    
                    console.log('Creating comment chart...');
                    this.commentChart = new Chart(this.$refs.commentCanvas, {
                        type: 'line',
                        data: this.commentData,
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 100,
                                    ticks: {
                                        callback: function(value) { return value + '%'; }
                                    },
                                    title: {
                                        display: true,
                                        text: 'Percentage (%)'
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Months'
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top',
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return context.dataset.label + ': ' + context.parsed.y + '%';
                                        }
                                    }
                                }
                            },
                            elements: {
                                line: {
                                    tension: 0.4,
                                },
                                point: {
                                    radius: 6,
                                    hoverRadius: 8,
                                }
                            }
                        }
                    });
                    console.log('Comment chart created successfully:', this.commentChart);
                } else {
                    console.error('Comment canvas ref not found!');
                }

                // Score Progress Chart
                if (this.$refs.scoreCanvas) {
                    if (this.scoreChart) {
                        this.scoreChart.destroy();
                    }
                    
                    console.log('Creating score chart...');
                    this.scoreChart = new Chart(this.$refs.scoreCanvas, {
                        type: 'line',
                        data: this.scoreData,
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    max: 100,
                                    ticks: {
                                        callback: function(value) { return value + '%'; }
                                    },
                                    title: {
                                        display: true,
                                        text: 'Average Score (%)'
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Months'
                                    }
                                }
                            },
                            plugins: {
                                legend: {
                                    display: true,
                                    position: 'top',
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return context.dataset.label + ': ' + context.parsed.y + '%';
                                        }
                                    }
                                }
                            },
                            elements: {
                                line: {
                                    tension: 0.4,
                                },
                                point: {
                                    radius: 6,
                                    hoverRadius: 8,
                                }
                            }
                        }
                    });
                    console.log('Score chart created successfully:', this.scoreChart);
                } else {
                    console.error('Score canvas ref not found!');
                }
            }
        };
    }
</script>

<x-filament-widgets::widget>
    <x-filament::section>
        {{-- Filters --}}
        <div class="flex flex-wrap gap-4 mb-6" wire:key="filters-{{ $this->getId() }}">
            <div class="flex-1 min-w-[200px]">
                <x-filament::input.wrapper>
                    <x-filament::input.select 
                        wire:model.live="filterBranch"
                        x-on:change="$dispatch('filter-updated')">
                        @foreach($this->getBranchFilters() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div class="flex-1 min-w-[200px]">
                <x-filament::input.wrapper>
                    <x-filament::input.select 
                        wire:model.live="filterForm"
                        x-on:change="$dispatch('filter-updated')">
                        @foreach($this->getFormFilters() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>

        {{-- Charts Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6" 
             x-data="combinedCharts()" 
             x-init="init()"
             @filter-updated.window="init()"
             wire:ignore>
            {{-- Comment Distribution Chart --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4">
                <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">
                    {{ __('Comment Distribution Percentage by Month') }}
                </h3>
                <div style="position: relative; height: 300px;">
                    <canvas x-ref="commentCanvas"></canvas>
                </div>
            </div>

            {{-- Score Progress Chart --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg p-4">
                <h3 class="text-lg font-semibold mb-4 text-gray-900 dark:text-white">
                    {{ __('Average Score Progress by Month') }}
                </h3>
                <div style="position: relative; height: 300px;">
                    <canvas x-ref="scoreCanvas"></canvas>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
