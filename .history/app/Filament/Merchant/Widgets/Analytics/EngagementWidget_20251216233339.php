<?php

namespace App\Filament\Merchant\Widgets\Analytics;

use App\Support\MerchantContext;
use App\Models\LessonComment;
use App\Models\CourseReview;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EngagementWidget extends BaseWidget
{
    // ✅ Filament kamu: heading NON-static
    public function getHeading(): ?string
    {
        return 'Engagement & Feedback';
    }

    protected function getStats(): array
    {
        $merchantId = MerchantContext::id() ?? auth()->user()?->merchant_id;

        if (! $merchantId) {
            return [
                Stat::make('Diskusi (7d)', '—'),
                Stat::make('Pertanyaan Siswa (7d)', '—'),
                Stat::make('Reply Merchant (7d)', '—'),
                Stat::make('Reviews (30d)', '—'),
                Stat::make('Avg Rating (30d)', '—'),
            ];
        }

        $comments7d = LessonComment::query()
            ->where('merchant_id', $merchantId)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        // parent_id null = pertanyaan/topik utama siswa
        $studentQuestions7d = LessonComment::query()
            ->where('merchant_id', $merchantId)
            ->whereNull('parent_id')
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $merchantReplies7d = LessonComment::query()
            ->where('merchant_id', $merchantId)
            ->where('is_merchant_reply', true)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        $reviews30dQuery = CourseReview::query()
            ->where('merchant_id', $merchantId)
            ->where('created_at', '>=', now()->subDays(30));

        $reviews30d = (clone $reviews30dQuery)->count();
        $avgRating = (clone $reviews30dQuery)->avg('rating');
        $avgRatingText = $reviews30d > 0 ? number_format((float) $avgRating, 1) . '/5' : '—';

        return [
            Stat::make('Diskusi (7d)', (string) $comments7d),
            Stat::make('Pertanyaan Siswa (7d)', (string) $studentQuestions7d),
            Stat::make('Reply Merchant (7d)', (string) $merchantReplies7d),
            Stat::make('Reviews (30d)', (string) $reviews30d),
            Stat::make('Avg Rating (30d)', $avgRatingText),
        ];
    }
}
