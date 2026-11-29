<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        $period = Period::fromKey((string) $request->query('period'));

        $tab = $request->query('tab');
        $tab = in_array($tab, ['cashflow', 'category', 'account', 'trend'], true) ? $tab : 'cashflow';

        $summary = $this->reports->summary($request->user(), $period);

        return view('pages.reports.index', [
            'period' => $period,
            'tab' => $tab,
            'summary' => $summary,
            'chartConfig' => $this->chartConfig($tab, $summary),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function chartConfig(string $tab, array $summary): array
    {
        $palette = ['#24406B', '#4A6DA6', '#9DB8DC', '#64748B', '#0F766E', '#B45309', '#94A3B8'];

        return match ($tab) {
            'category' => [
                'type' => 'doughnut',
                'data' => [
                    'labels' => $summary['byCategory']->pluck('name')->all(),
                    'datasets' => [[
                        'data' => $summary['byCategory']->pluck('amount')->all(),
                        'backgroundColor' => array_slice($palette, 0, max(1, $summary['byCategory']->count())),
                        'borderWidth' => 0,
                    ]],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'plugins' => ['legend' => ['position' => 'bottom']],
                ],
            ],
            'account' => [
                'type' => 'bar',
                'data' => [
                    'labels' => $summary['byAccount']->pluck('account.name')->all(),
                    'datasets' => [
                        [
                            'label' => 'Pemasukan',
                            'data' => $summary['byAccount']->pluck('income')->all(),
                            'backgroundColor' => '#15803D',
                        ],
                        [
                            'label' => 'Pengeluaran',
                            'data' => $summary['byAccount']->pluck('expense')->all(),
                            'backgroundColor' => '#B91C1C',
                        ],
                    ],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'scales' => ['y' => ['beginAtZero' => true]],
                ],
            ],
            default => [
                'type' => 'line',
                'data' => [
                    'labels' => $summary['trend']['labels'],
                    'datasets' => [
                        [
                            'label' => 'Pemasukan',
                            'data' => $summary['trend']['income'],
                            'borderColor' => '#15803D',
                            'backgroundColor' => 'rgba(21, 128, 61, 0.10)',
                            'fill' => true,
                            'tension' => 0.3,
                        ],
                        [
                            'label' => 'Pengeluaran',
                            'data' => $summary['trend']['expense'],
                            'borderColor' => '#B91C1C',
                            'backgroundColor' => 'rgba(185, 28, 28, 0.10)',
                            'fill' => true,
                            'tension' => 0.3,
                        ],
                    ],
                ],
                'options' => [
                    'responsive' => true,
                    'maintainAspectRatio' => false,
                    'scales' => ['y' => ['beginAtZero' => true]],
                ],
            ],
        };
    }
}
