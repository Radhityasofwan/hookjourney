<?php

namespace App\Filament\Merchant\Resources\QuizResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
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
                Forms\Components\Grid::make(1)
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label('Tipe Soal')
                            ->options([
                                'single_choice' => 'Pilihan Ganda (Satu Jawaban)',
                                'multiple_choice' => 'Pilihan Ganda (Banyak Jawaban)',
                                'boolean' => 'Benar / Salah',
                                'short_answer' => 'Isian Singkat (Kata Kunci)',
                            ])
                            ->default('single_choice')
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('options', [])),

                        Forms\Components\Textarea::make('question')
                            ->label('Pertanyaan')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),

                        Forms\Components\TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->default(1),
                    ]),

                // SECTION: Opsi Jawaban (Untuk Pilihan Ganda & Benar/Salah)
                Forms\Components\Section::make('Pilihan Jawaban')
                    ->visible(fn (Get $get) => in_array($get('type'), ['single_choice', 'multiple_choice', 'boolean']))
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->relationship('options')
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Teks Opsi')
                                    ->required()
                                    ->columnSpan(3),
                                
                                Forms\Components\Toggle::make('is_correct')
                                    ->label('Benar?')
                                    ->default(false)
                                    ->columnSpan(1)
                                    ->inline(false),
                            ])
                            ->columns(4)
                            ->defaultItems(fn (Get $get) => $get('type') === 'boolean' ? 2 : 2)
                            ->grid(1)
                            ->itemLabel(fn (array $state) => $state['label'] ?? 'Opsi')
                            ->addActionLabel('Tambah Opsi'),
                    ]),

                // SECTION: Kunci Jawaban (Khusus Isian Singkat)
                Forms\Components\Section::make('Kunci Jawaban')
                    ->description('Masukkan jawaban yang benar. Sistem akan mencocokkan teks (case-insensitive).')
                    ->visible(fn (Get $get) => $get('type') === 'short_answer')
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->relationship('options')
                            ->schema([
                                Forms\Components\TextInput::make('label')
                                    ->label('Jawaban Benar')
                                    ->placeholder('Contoh: Jakarta')
                                    ->required(),
                                
                                // Hidden field, always true for short answer key
                                Forms\Components\Hidden::make('is_correct')
                                    ->default(true),
                            ])
                            ->minItems(1)
                            ->maxItems(5) // Bisa beberapa variasi jawaban benar
                            ->label('Variasi Jawaban Benar')
                            ->addActionLabel('Tambah Variasi Jawaban'),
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
                
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'single_choice' => 'Pilihan Ganda',
                        'multiple_choice' => 'Banyak Jawaban',
                        'boolean' => 'Benar/Salah',
                        'short_answer' => 'Isian',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'single_choice' => 'info',
                        'multiple_choice' => 'warning',
                        'boolean' => 'gray',
                        'short_answer' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('question')
                    ->limit(50)
                    ->searchable()
                    ->weight('bold'),
                
                Tables\Columns\TextColumn::make('options_count')
                    ->counts('options')
                    ->label('Opsi')
                    ->badge(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Soal')
                    ->modalWidth('4xl')
                    ->mutateFormDataUsing(function (array $data) {
                        // Helper: Jika boolean, pastikan opsi Benar/Salah terisi jika user malas
                        if ($data['type'] === 'boolean' && empty($data['options'])) {
                            // Logic ini ditangani repeater defaultItems, tapi bisa di-force di sini jika perlu
                        }
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->modalWidth('4xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}