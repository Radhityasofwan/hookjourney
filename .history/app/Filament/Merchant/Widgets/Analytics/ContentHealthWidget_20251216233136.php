<?php

namespace App\Filament\Merchant\Widgets\Analytics;

use App\Support\MerchantContext;
use App\Models\Course;
use App\Models\Module;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\LandingPage;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ContentHealthWidget extends BaseWidget
{
    // ✅ Filament kamu: heading adalah NON-static, jadi override method ini
    public function getHeading(): ?string
    {
        return 'Kesehatan Konten';
    }

    protected function getStats(): array
    {
        $merchantId = MerchantContext::id() ?? auth()->user()?->merchant_id;

        if (! $merchantId) {
            return [
                Stat::make('Courses', '—'),
                Stat::make('Modules', '—'),
                Stat::make('Lessons', '—'),
                Stat::make('Published Lessons', '—'),
                Stat::make('Quizzes', '—'),
                Stat::make('Active Quizzes', '—'),
                Stat::make('Landing Pages', '—'),
            ];
        }

        $courses = Course::query()->where('merchant_id', $merchantId)->count();
        $modules = Module::query()->where('merchant_id', $merchantId)->count();
        $lessons = Lesson::query()->where('merchant_id', $merchantId)->count();
        $publishedLessons = Lesson::query()->where('merchant_id', $merchantId)->where('is_published', true)->count();

        $quizzes = Quiz::query()->where('merchant_id', $merchantId)->count();
        $activeQuizzes = Quiz::query()->where('merchant_id', $merchantId)->where('is_active', true)->count();

        $landingPages = LandingPage::query()->where('merchant_id', $merchantId)->count();

        return [
            Stat::make('Courses', (string) $courses),
            Stat::make('Modules', (string) $modules),
            Stat::make('Lessons', (string) $lessons),
            Stat::make('Published Lessons', (string) $publishedLessons),
            Stat::make('Quizzes', (string) $quizzes),
            Stat::make('Active Quizzes', (string) $activeQuizzes),
            Stat::make('Landing Pages', (string) $landingPages),
        ];
    }
}
