<?php

namespace App\Filament\Merchant\Widgets\Analytics;

use App\Support\MerchantContext;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class GrowthTrendsChart extends ChartWidget
{
    protected static ?string $heading = 'Tren 14 Hari Terakhir';

    protected function getData(): array
    {
        $merchantId = MerchantContext::id() ?? auth()->user()?->merchant_id;

        $labels = [];
        $members = [];
        $attempts = [];
        $comments = [];

        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->startOfDay();
            $labels[] = $d->format('d M');

            $members[] = $this->countByDate('memberships', $merchantId, $d);
            $attempts[] = $this->countByDate('quiz_attempts', $merchantId, $d);
            $comments[] = $this->countByDate('lesson_comments', $merchantId, $d);
        }

        return [
            'datasets' => [
                ['label' => 'New Members', 'data' => $members],
                ['label' => 'Quiz Attempts', 'data' => $attempts],
                ['label' => 'Diskusi', 'data' => $comments],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    private function countByDate(string $table, ?int $merchantId, $date): int
    {
        if (! $merchantId) return 0;

        try {
            return DB::table($table)
                ->where('merchant_id', $merchantId)
                ->whereBetween('created_at', [$date, (clone $date)->endOfDay()])
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
