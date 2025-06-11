<?php

namespace App\Filament\User\Widgets;

use App\Models\DriverPayment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;

class PaymentTrendsChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Paiements des 7 derniers jours';
    //protected static ?int $sort = 3; // Position after existing widgets
    
    // Refreshes the widget every 60 minutes (less frequent for performance)
    protected static ?string $pollingInterval = '60m';
    
    // Chart type
    protected static ?string $chartId = 'payment-trends';
    
    // Make the chart larger
    protected int|string|array $columnSpan = 'full';
    
    // Chart height
    protected function getHeight(): int
    {
        return 300; // Larger height (default is usually around 200)
    }
    
    // Days to display in chart
    protected int $daysToShow = 7;
    
    protected function getData(): array
    {
        $user = Auth::user();
        $data = $this->getPaymentTrendsData($user);
        
        return [
            'datasets' => [
                [
                    'label' => 'Total des paiements complétés (XOF)',
                    'data' => $data['values'],
                    'backgroundColor' => [
                        'rgba(59, 130, 246, 0.7)',  // Blue
                        'rgba(16, 185, 129, 0.7)',  // Green
                        'rgba(245, 158, 11, 0.7)',  // Yellow
                        'rgba(99, 102, 241, 0.7)',  // Indigo
                        'rgba(236, 72, 153, 0.7)',  // Pink
                        'rgba(139, 92, 246, 0.7)',  // Purple
                        'rgba(14, 165, 233, 0.7)',  // Sky
                    ],
                    'borderColor' => [
                        'rgb(59, 130, 246)',
                        'rgb(16, 185, 129)',
                        'rgb(245, 158, 11)',
                        'rgb(99, 102, 241)',
                        'rgb(236, 72, 153)',
                        'rgb(139, 92, 246)',
                        'rgb(14, 165, 233)',
                    ],
                    'borderWidth' => 1,
                ]
            ],
            'labels' => $data['labels'],
        ];
    }
    
    protected function getPaymentTrendsData($user)
    {
        $startDate = Carbon::now()->subDays($this->daysToShow - 1)->startOfDay();
        $endDate = Carbon::now()->endOfDay();
        
        $dateRange = [];
        $currentDate = clone $startDate;
        
        // Create array of all dates in range
        while ($currentDate <= $endDate) {
            $dateKey = $currentDate->format('Y-m-d');
            $dateRange[$dateKey] = [
                'label' => $currentDate->format('d/m'),
                'value' => 0
            ];
            $currentDate->addDay();
        }
        
        // Ensure user must have a company account to see data
        if (!$user || !$user->company_account_id) {
            // Return empty data if no company account
            return [
                'labels' => array_column($dateRange, 'label'),
                'values' => array_fill(0, count($dateRange), 0),
            ];
        }
        
        // Query completed payments by date, strictly filtered by company account
        $payments = DriverPayment::query()
            ->whereIn('status', ['complete', 'completed'])
            ->where('payment_date', '>=', $startDate)
            ->where('payment_date', '<=', $endDate)
            // Ensure company account filtering
            ->whereHas('driver', function (Builder $driverQuery) use ($user) {
                $driverQuery->where('company_account_id', $user->company_account_id);
            })
            ->selectRaw('DATE(payment_date) as payment_day, SUM(pay_amount) as total_amount')
            ->groupBy('payment_day')
            ->orderBy('payment_day')
            ->get();
        
        // Merge query results with date range
        foreach ($payments as $payment) {
            $dateKey = $payment->payment_day;
            if (isset($dateRange[$dateKey])) {
                $dateRange[$dateKey]['value'] = (float) $payment->total_amount;
            }
        }
        
        // Format data for chart
        $result = [
            'labels' => [],
            'values' => []
        ];
        
        foreach ($dateRange as $date) {
            $result['labels'][] = $date['label'];
            $result['values'][] = $date['value'];
        }
        
        return $result;
    }
    
    protected function getType(): string
    {
        return 'bar';
    }
    
    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'display' => true,
                        'drawBorder' => true,
                    ],
                    'ticks' => [
                        'callback' => '(value) => value.toLocaleString() + " XOF"',
                        'font' => [
                            'size' => 11,
                        ],
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Montant (XOF)',
                        'font' => [
                            'weight' => 'bold',
                        ],
                    ],
                ],
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'font' => [
                            'size' => 12, 
                            'weight' => 'bold',
                        ],
                    ],
                    'title' => [
                        'display' => true,
                        'text' => 'Date',
                        'font' => [
                            'weight' => 'bold',
                        ],
                    ],
                ],
            ],
            'plugins' => [
                'tooltip' => [
                    'backgroundColor' => 'rgba(0, 0, 0, 0.8)',
                    'padding' => 12,
                    'titleFont' => [
                        'size' => 14,
                    ],
                    'bodyFont' => [
                        'size' => 13,
                    ],
                    'callbacks' => [
                        'label' => '(context) => context.parsed.y.toLocaleString() + " XOF"',
                    ],
                ],
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                    'labels' => [
                        'font' => [
                            'size' => 12,
                        ],
                    ],
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
            'barPercentage' => 0.8,
            'categoryPercentage' => 0.8,
        ];
    }
}
