<?php

namespace App\Filament\Merchant\Widgets\Analytics;

use App\Models\QuizAttempt;
use App\Support\MerchantContext;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentQuizAttemptsTable extends BaseWidget
{
    protected static ?string $heading = 'Quiz Attempts Terbaru';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getQuery())
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->placeholder('-')
                    ->searchable(),

                Tables\Columns\TextColumn::make('lesson.title')
                    ->label('Lesson')
                    ->placeholder('-')
                    ->limit(40),

                Tables\Columns\TextColumn::make('quiz.id')
                    ->label('Quiz')
                    ->formatStateUsing(fn ($state) => $state ? '#'.$state : '-')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('score')
                    ->label('Score')
                    ->alignCenter()
                    ->badge(),

                Tables\Columns\IconColumn::make('is_passed')
                    ->label('Passed')
                    ->boolean()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25]);
    }

    private function getQuery()
    {
        $merchantId = MerchantContext::id() ?? auth()->user()?->merchant_id;

        return QuizAttempt::query()
            ->with(['user:id,name', 'lesson:id,title', 'quiz:id'])
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId));
    }
}
