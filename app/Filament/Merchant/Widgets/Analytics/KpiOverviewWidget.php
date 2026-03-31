<?php

namespace App\Filament\Merchant\Widgets\Analytics;

use App\Support\MerchantContext;
use App\Models\Membership;
use App\Models\MemberInvite;
use App\Models\QuizAttempt;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class KpiOverviewWidget extends BaseWidget
{
    // ✅ Filament kamu: heading NON-static
    public function getHeading(): ?string
    {
        return 'KPI Utama';
    }

    protected function getStats(): array
    {
        $merchantId = MerchantContext::id() ?? auth()->user()?->merchant_id;

        if (! $merchantId) {
            return [
                Stat::make('Active Members', '—'),
                Stat::make('Total Members', '—'),
                Stat::make('Pending Invites', '—'),
                Stat::make('Quiz Attempts (7d)', '—'),
                Stat::make('Pass Rate (30d)', '—'),
                Stat::make('Chat Logs (7d)', '—'),
                Stat::make('KB Items', '—'),
            ];
        }

        $totalMembers = Membership::query()
            ->where('merchant_id', $merchantId)
            ->count();

        $activeMembers = Membership::query()
            ->where('merchant_id', $merchantId)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('started_at')->orWhere('started_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
            })
            ->count();

        $pendingInvites = MemberInvite::query()
            ->where('merchant_id', $merchantId)
            ->whereIn('status', ['issued', 'requested', 'pending'])
            ->count();

        $attempts7d = QuizAttempt::query()
            ->where('merchant_id', $merchantId)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $attempts30dQuery = QuizAttempt::query()
            ->where('merchant_id', $merchantId)
            ->where('created_at', '>=', now()->subDays(30));

        $total30 = (clone $attempts30dQuery)->count();
        $passed30 = (clone $attempts30dQuery)->where('is_passed', true)->count();
        $passRate30 = $total30 > 0 ? round(($passed30 / $total30) * 100) . '%' : '—';

        $chatLogs7d = $this->safeCount('chatbot_logs', [
            ['merchant_id', '=', $merchantId],
            ['created_at', '>=', now()->subDays(7)],
        ]);

        $kbItems = $this->safeCount('chatbot_kb_items', [
            ['merchant_id', '=', $merchantId],
        ]);

        return [
            Stat::make('Active Members', (string) $activeMembers),
            Stat::make('Total Members', (string) $totalMembers),
            Stat::make('Pending Invites', (string) $pendingInvites),
            Stat::make('Quiz Attempts (7d)', (string) $attempts7d),
            Stat::make('Pass Rate (30d)', $passRate30),
            Stat::make('Chat Logs (7d)', $chatLogs7d),
            Stat::make('KB Items', $kbItems),
        ];
    }

    private function safeCount(string $table, array $wheres): string
    {
        if (!Schema::hasTable($table)) return '—';

        try {
            $q = DB::table($table);
            foreach ($wheres as $w) {
                $q->where($w[0], $w[1], $w[2]);
            }
            return (string) $q->count();
        } catch (\Throwable) {
            return '—';
        }
    }
}
