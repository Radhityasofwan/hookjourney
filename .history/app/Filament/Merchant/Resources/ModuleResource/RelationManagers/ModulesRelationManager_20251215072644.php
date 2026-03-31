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
    protected static ?string $title = 'Kurikulum (Modules & Lessons)';
    protected static ?string $icon = 'heroicon-o-list-bullet';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Module Info')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul Modul')
                            ->required()
                            ->maxLength(255),
                        
                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(1)
                            ->label('Urutan Modul'),
                    ])->columns(2),

                // NESTED BUILDER: Lessons inside Module
                // Menggunakan Repeater Relationship untuk membuat Lesson langsung di sini
                Forms\Components\Repeater::make('lessons')
                    ->relationship('lessons') // Relasi Module -> Lessons
                    ->label('Materi Pelajaran (Lessons)')
                    ->orderColumn('sort_order')
                    ->defaultItems(0)
                    ->schema([
                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->required()
                                    ->label('Judul Materi')
                                    ->columnSpan(1),
                                
                                Forms\Components\Select::make('type')
                                    ->options([
                                        'video' => 'Video',
                                        'text' => 'Teks / Artikel',
                                    ])
                                    ->default('video')
                                    ->required()
                                    ->columnSpan(1),
                            ]),

                        // Konten Video
                        Forms\Components\TextInput::make('video_url')
                            ->label('Video URL (Youtube/Vimeo/MP4)')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'video')
                            ->url()
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('duration_seconds')
                            ->label('Durasi (detik)')
                            ->numeric()
                            ->visible(fn (Forms\Get $get) => $get('type') === 'video'),

                        // Konten Teks
                        Forms\Components\RichEditor::make('content_html')
                            ->label('Isi Materi')
                            ->visible(fn (Forms\Get $get) => $get('type') === 'text')
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('is_published')
                            ->label('Published')
                            ->default(true),
                        
                        Forms\Components\Toggle::make('is_preview')
                            ->label('Free Preview')
                            ->default(false),
                    ])
                    ->collapsible()
                    ->itemLabel(fn (array $state) => $state['title'] ?? 'New Lesson'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->sortable()->width(50),
                Tables\Columns\TextColumn::make('title')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('lessons_count')
                    ->counts('lessons')
                    ->label('Total Lessons'),
                Tables\Columns\TextColumn::make('created_at')->date(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Modul')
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