<?php

namespace App\Filament\Merchant\Resources\CourseResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';
    protected static ?string $title = 'Kurikulum';
    protected static ?string $icon = 'heroicon-o-list-bullet';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Module Info')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Judul Modul')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(2),
                                Forms\Components\TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(1)
                                    ->label('Urutan')
                                    ->columnSpan(1),
                            ]),
                    ]),

                Forms\Components\Section::make('Materi Pelajaran')
                    ->schema([
                        Forms\Components\Repeater::make('lessons')
                            ->relationship('lessons')
                            ->orderColumn('sort_order')
                            ->defaultItems(0)
                            ->collapsed(true)
                            ->itemLabel(fn (array $state) => $state['title'] ?? 'Materi Baru')
                            ->schema([
                                Forms\Components\Grid::make(12)
                                    ->schema([
                                        Forms\Components\TextInput::make('title')
                                            ->label('Judul Materi')
                                            ->required()
                                            ->columnSpan(6),
                                        
                                        Forms\Components\Select::make('type')
                                            ->options([
                                                'video' => 'Video',
                                                'text' => 'Teks / Artikel',
                                            ])
                                            ->default('video')
                                            ->required()
                                            ->live()
                                            ->columnSpan(3),

                                        // [UPDATE] Input Level
                                        Forms\Components\Select::make('level')
                                            ->label('Akses Level')
                                            ->options([
                                                'basic' => 'Basic',
                                                'intermediate' => 'Intermediate',
                                                'pro' => 'Pro (Premium)',
                                            ])
                                            ->default('basic')
                                            ->required()
                                            ->columnSpan(3),

                                        Forms\Components\TextInput::make('video_url')
                                            ->label('Video URL')
                                            ->visible(fn (Forms\Get $get) => $get('type') === 'video')
                                            ->url()
                                            ->columnSpan(9),

                                        Forms\Components\TextInput::make('duration_seconds')
                                            ->label('Durasi (Detik)')
                                            ->numeric()
                                            ->visible(fn (Forms\Get $get) => $get('type') === 'video')
                                            ->columnSpan(3),

                                        Forms\Components\RichEditor::make('content_html')
                                            ->label('Konten Artikel')
                                            ->visible(fn (Forms\Get $get) => $get('type') === 'text')
                                            ->columnSpan(12),

                                        Forms\Components\Group::make()
                                            ->schema([
                                                Forms\Components\Toggle::make('is_published')
                                                    ->label('Published')
                                                    ->default(true),
                                                Forms\Components\Toggle::make('is_preview')
                                                    ->label('Free Preview')
                                                    ->helperText('Bisa ditonton oleh guest/tanpa login.')
                                                    ->default(false),
                                            ])
                                            ->columnSpan(12)
                                            ->columns(2)
                                            ->extraAttributes(['class' => 'bg-gray-50 p-4 rounded-lg border border-gray-200 mt-2']),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->width(50),
                Tables\Columns\TextColumn::make('title')->weight('bold'),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Lessons'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Modul')->modalWidth('7xl')->createAnother(false),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->modalWidth('7xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}