<?php

namespace App\Filament\Merchant\Widgets\Analytics;

use App\Models\Course;
use App\Support\MerchantContext;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class TopCoursesByRatingTable extends BaseWidget
{
    protected static ?string $heading = 'Top Courses (Rating & Review)';
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getQuery())
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Course')
                    ->searchable()
                    ->limit(60),

                Tables\Columns\TextColumn::make('reviews_count')
                    ->label('Reviews')
                    ->badge()
                    ->alignCenter()
                    ->sortable(),

                Tables\Columns\TextColumn::make('avg_rating')
                    ->label('Avg Rating')
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 1) : '—')
                    ->badge()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->defaultSort('avg_rating', 'desc')
            ->paginated([10, 25]);
    }

    private function getQuery(): Builder
    {
        $merchantId = MerchantContext::id() ?? auth()->user()?->merchant_id;

        return Course::query()
            ->when($merchantId, fn ($q) => $q->where('merchant_id', $merchantId))
            ->withCount('reviews')
            ->withAvg('reviews', 'rating')
            ->select(['id', 'title', 'merchant_id']);
    }
}
