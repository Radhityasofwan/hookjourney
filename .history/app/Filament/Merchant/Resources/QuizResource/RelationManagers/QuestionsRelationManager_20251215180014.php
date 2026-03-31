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
    protected static ?string $title = 'Daftar Pertanyaan'; // Judul Tab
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

                // NESTED REPEATER: Bikin opsi jawaban langsung di sini
                Forms\Components\Section::make('Pilihan Jawaban')
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->relationship('options') // Relasi ke QuizOption
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Teks Jawaban')
                                    ->required(),
                                
                                Forms\Components\Toggle::make('is_correct')
                                    ->label('Jawaban Benar?')
                                    ->default(false)
                                    // Tips: Pastikan ada minimal 1 jawaban benar per soal
                                    ->inline(false),
                            ])
                            ->columns(2)
                            ->defaultItems(2)
                            ->grid(2)
                            ->itemLabel(fn (array $state) => $state['label'] ?? 'Opsi Baru'),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('No')
                    ->width(50)
                    ->sortable(),
                
                Tables\Columns\TextColumn::make('question')
                    ->limit(50)
                    ->searchable()
                    ->weight('bold'),
                
                Tables\Columns\TextColumn::make('options_count')
                    ->counts('options')
                    ->label('Jml Opsi')
                    ->badge(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Soal')
                    ->modalWidth('4xl'), // Modal lebar agar nyaman edit opsi
            ])
            ->actions([
                Tables\Actions\EditAction::make()->modalWidth('4xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}