<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class MonthlyIncomeChart extends ChartWidget
{
    protected static ?string $heading = 'Tren Pendapatan & Pengeluaran';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public ?string $filter = '6_months';

    protected function getData(): array
    {
        $userId = Auth::id();
        $months = $this->getMonthsCount();

        $data = [];
        $labels = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $month = $date->month;
            $year = $date->year;

            $income = Transaction::forUser($userId)
                ->income()
                ->byMonth($month, $year)
                ->sum('amount');

            $expense = Transaction::forUser($userId)
                ->expense()
                ->byMonth($month, $year)
                ->sum('amount');

            $data['income'][] = floatval($income);
            $data['expense'][] = floatval($expense);
            $labels[] = $date->format('M Y');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Pendapatan',
                    'data' => $data['income'],
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true,
                ],
                [
                    'label' => 'Pengeluaran',
                    'data' => $data['expense'],
                    'borderColor' => '#ef4444',
                    'backgroundColor' => 'rgba(239, 68, 68, 0.1)',
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getFilters(): ?array
    {
        return [
            '3_months' => '3 Bulan',
            '6_months' => '6 Bulan',
            '12_months' => '12 Bulan',
        ];
    }

    private function getMonthsCount(): int
    {
        return match ($this->filter) {
            '3_months' => 3,
            '6_months' => 6,
            '12_months' => 12,
            default => 6
        };
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'callback' => "function(value) {
                            return 'Rp ' + value.toLocaleString('id-ID');
                        }",
                    ],
                ],
            ],
            'interaction' => [
                'intersect' => false,
                'mode' => 'index',
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }
}
