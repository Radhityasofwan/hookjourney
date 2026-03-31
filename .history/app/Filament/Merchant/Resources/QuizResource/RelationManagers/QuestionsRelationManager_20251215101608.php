<?php

namespace App\Filament\Merchant\Resources\QuizResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';
    protected static ?string $title = 'Daftar Pertanyaan';
    protected static ?string $icon = 'heroicon-o-question-mark-circle';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('question')
                    ->label('Pertanyaan')
                    ->required()
                    ->maxLength(500)
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(1),

                // Nested Repeater untuk Pilihan Jawaban
                Forms\Components\Section::make('Pilihan Jawaban')
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->relationship('options') // Relasi Question -> Options
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Teks Jawaban')
                                    ->required(),
                                
                                Forms\Components\Toggle::make('is_correct')
                                    ->label('Benar?')
                                    ->default(false)
                                    // Validasi manual di level logika aplikasi nanti
                                    ->inline(false),
                            ])
                            ->columns(2)
                            ->defaultItems(2)
                            ->grid(2)
                            ->itemLabel(fn (array $state) => $state['label'] ?? 'Opsi'),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('No')->width(50),
                Tables\Columns\TextColumn::make('question')->limit(50)->searchable(),
                Tables\Columns\TextColumn::make('options_count')->counts('options')->label('Opsi'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Soal')
                    ->modalWidth('4xl'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->modalWidth('4xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}