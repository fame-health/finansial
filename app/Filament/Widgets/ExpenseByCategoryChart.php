<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use App\Models\Category;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class ExpenseByCategoryChart extends ChartWidget
{
    protected static ?string $heading = 'Pengeluaran per Kategori';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    public ?string $filter = 'this_month';

    protected function getData(): array
    {
        $userId = Auth::id();

        // Dapatkan periode berdasarkan filter
        [$startDate, $endDate] = $this->getDateRange();

        // Ambil data pengeluaran per kategori
        $expenseData = Transaction::forUser($userId)
            ->expense()
            ->byDateRange($startDate, $endDate)
            ->with('category')
            ->get()
            ->groupBy('category_id')
            ->map(function ($transactions, $categoryId) {
                $category = $transactions->first()->category;
                return [
                    'category' => $category ? $category->name : 'Tanpa Kategori',
                    'amount' => $transactions->sum('amount'),
                    'color' => $category ? $category->color : '#6b7280'
                ];
            })
            ->sortByDesc('amount')
            ->take(10)
            ->values();

        return [
            'datasets' => [
                [
                    'label' => 'Pengeluaran',
                    'data' => $expenseData->pluck('amount')->toArray(),
                    'backgroundColor' => $expenseData->pluck('color')->toArray(),
                ],
            ],
            'labels' => $expenseData->pluck('category')->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getFilters(): ?array
    {
        return [
            'this_month' => 'Bulan Ini',
            'last_month' => 'Bulan Lalu',
            'this_year' => 'Tahun Ini',
            'last_30_days' => '30 Hari Terakhir',
        ];
    }

    private function getDateRange(): array
    {
        return match ($this->filter) {
            'this_month' => [
                now()->startOfMonth(),
                now()->endOfMonth()
            ],
            'last_month' => [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ],
            'this_year' => [
                now()->startOfYear(),
                now()->endOfYear()
            ],
            'last_30_days' => [
                now()->subDays(30),
                now()
            ],
            default => [
                now()->startOfMonth(),
                now()->endOfMonth()
            ]
        };
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                ],
            ],
            'responsive' => true,
            'maintainAspectRatio' => false,
        ];
    }
}
