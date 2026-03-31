<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\QuizResource\Pages;
use App\Models\Lesson;
use App\Models\Quiz;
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

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Quiz')
                ->schema([
                    Forms\Components\Select::make('lesson_id')
                        ->label('Lesson')
                        ->options(fn () => Lesson::query()
                            ->orderBy('id','desc')
                            ->limit(200)
                            ->get()
                            ->mapWithKeys(fn ($l) => [$l->id => "{$l->id} — {$l->title}"])
                            ->toArray()
                        )
                        ->searchable()
                        ->required(),

                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(120),

                    Forms\Components\TextInput::make('passing_score')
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
                Tables\Columns\TextColumn::make('lesson.title')->label('Lesson')->searchable(),
                Tables\Columns\TextColumn::make('title')->searchable(),
                Tables\Columns\TextColumn::make('passing_score')->label('Pass %'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
