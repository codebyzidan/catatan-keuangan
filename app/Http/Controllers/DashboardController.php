<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\BudgetService;
use App\Services\ReportService;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly BudgetService $budgets,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = Period::current();
        $summary = $this->reports->summary($user, $period);
        $trend = $summary['trend'];

        return view('dashboard', [
            'period' => $period,
            'netWorth' => $summary['netWorth'],
            'cashFlow' => $summary['cashFlow'],
            'topCategories' => $summary['byCategory']->take(5),
            'budgetSummaries' => $this->budgets->summariesFor($user, $period)->take(5),
            'notifications' => $user->notifications()->unread()->latest()->limit(5)->get(),
            'recentTransactions' => $user->transactions()
                ->with(['account', 'category'])
                ->where(function ($query) {
                    $query->where('type', '!=', Transaction::TYPE_TRANSFER)
                        ->orWhere('direction', Transaction::DIRECTION_OUT);
                })
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'chartConfig' => [
                'type' => 'line',
                'data' => [
                    'labels' => $trend['labels'],
                    'datasets' => [
                        [
                            'label' => 'Pemasukan',
                            'data' => $trend['income'],
                            'borderColor' => '#15803D',
                            'backgroundColor' => 'rgba(21, 128, 61, 0.10)',
                            'fill' => true,
                            'tension' => 0.3,
                        ],
                        [
                            'label' => 'Pengeluaran',
                            'data' => $trend['expense'],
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
        ]);
    }
}
