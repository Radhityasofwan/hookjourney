<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\CourseReviewResource\Pages;
use App\Models\CourseReview;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseReviewResource extends Resource
{
    protected static ?string $model = CourseReview::class;

    protected static ?string $navigationGroup = 'Course';
    protected static ?string $navigationLabel = 'Ulasan Siswa';
    protected static ?string $navigationIcon = 'heroicon-o-star';
    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        // Filter hanya review milik merchant yang sedang login
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\Placeholder::make('student')
                            ->label('Siswa')
                            ->content(fn (CourseReview $record) => $record->user->name . ' (' . $record->user->email . ')'),

                        Forms\Components\Placeholder::make('course')
                            ->label('Kursus')
                            ->content(fn (CourseReview $record) => $record->course->title),

                        Forms\Components\Placeholder::make('rating')
                            ->label('Rating')
                            ->content(fn (CourseReview $record) => str_repeat('⭐', $record->rating) . " ({$record->rating}/5)"),

                        Forms\Components\Textarea::make('review')
                            ->label('Isi Ulasan')
                            ->disabled(),

                        Forms\Components\Toggle::make('is_visible')
                            ->label('Tampilkan di Landing Page')
                            ->helperText('Jika dimatikan, ulasan ini akan disembunyikan dari publik.')
                            ->default(true),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable()
                    ->description(fn (CourseReview $record) => $record->created_at->diffForHumans()),

                Tables\Columns\TextColumn::make('course.title')
                    ->label('Kursus')
                    ->limit(30)
                    ->color('gray'),

                Tables\Columns\TextColumn::make('rating')
                    ->label('Rating')
                    ->sortable()
                    ->formatStateUsing(fn (int $state) => str_repeat('★', $state) . str_repeat('☆', 5 - $state))
                    ->color('warning'),

                Tables\Columns\TextColumn::make('review')
                    ->label('Ulasan')
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\ToggleColumn::make('is_visible')
                    ->label('Tampil'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('rating')
                    ->options([
                        5 => '5 Bintang',
                        4 => '4 Bintang',
                        3 => '3 Bintang',
                        2 => '2 Bintang',
                        1 => '1 Bintang',
                    ]),
                Tables\Filters\SelectFilter::make('course_id')
                    ->relationship('course', 'title')
                    ->label('Filter Kursus'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalHeading('Detail Ulasan')
                    ->modalWidth('lg'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourseReviews::route('/'),
        ];
    }
}