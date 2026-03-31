<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\QuizResource\Pages;
use App\Models\Lesson;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuizResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'Quizzes';
    protected static ?string $navigationGroup = 'Course';
    protected static ?int $navigationSort = 3;

    /**
     * LOGIC GATING (Hard Cap)
     * Menu ini hanya muncul jika Merchant punya fitur 'quiz' yang active.
     */
    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        if (!$merchantId) return false;

        return Merchant::find($merchantId)?->featureEnabled('quiz') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Quiz Details')
                ->schema([
                    Forms\Components\Select::make('lesson_id')
                        ->label('Lesson')
                        // Optimasi query: Ambil lesson terbaru saja agar tidak berat
                        ->options(fn () => Lesson::query()
                            ->where('merchant_id', MerchantContext::id()) // Scope ke merchant
                            ->orderBy('id', 'desc')
                            ->limit(200)
                            ->get()
                            ->mapWithKeys(fn ($l) => [$l->id => "{$l->title} (Modul: {$l->module_id})"])
                            ->toArray()
                        )
                        ->searchable()
                        ->preload()
                        ->required(),

                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(120),

                    Forms\Components\TextInput::make('passing_score')
                        ->label('Passing Score (%)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->default(70)
                        ->required(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('lesson.title')
                    ->label('Lesson')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('passing_score')
                    ->label('Pass %')
                    ->alignCenter()
                    ->badge()
                    ->color(fn ($state) => $state > 80 ? 'success' : 'warning'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuizzes::route('/'),
            'create' => Pages\CreateQuiz::route('/create'),
            'edit' => Pages\EditQuiz::route('/{record}/edit'),
        ];
    }
}