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
    protected static ?string $title = 'Materi Kursus (Modules & Lessons)';
    protected static ?string $icon = 'heroicon-o-list-bullet';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Module Info')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->label('Nama Modul'),
                        
                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->label('Urutan'),
                    ])->columns(2),

                // --- COURSE BUILDER (Lessons Repeater) ---
                Forms\Components\Repeater::make('lessons')
                    ->relationship()
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->label('Judul Pelajaran')
                            ->columnSpan(2),

                        Forms\Components\Select::make('type')
                            ->options([
                                'video' => 'Video',
                                'text' => 'Teks / Artikel',
                                'quiz' => 'Kuis',
                            ])
                            ->default('video')
                            ->required()
                            ->reactive(),

                        Forms\Components\TextInput::make('video_url')
                            ->label('URL Video')
                            ->url()
                            ->visible(fn ($get) => $get('type') === 'video')
                            ->columnSpan(2),
                        
                        Forms\Components\TextInput::make('duration_seconds')
                            ->label('Durasi (Detik)')
                            ->numeric()
                            ->visible(fn ($get) => $get('type') === 'video'),

                        Forms\Components\RichEditor::make('content_html')
                            ->label('Konten Teks')
                            ->visible(fn ($get) => in_array($get('type'), ['text', 'video']))
                            ->columnSpanFull(),

                        // --- ATTACHMENT / DOWNLOAD MATERI (NEW) ---
                        Forms\Components\FileUpload::make('attachment_path')
                            ->label('File Lampiran (Download)')
                            ->disk('public')
                            ->directory('lesson-assets')
                            ->preserveFilenames()
                            ->downloadable()
                            ->maxSize(10240) // 10MB
                            ->visible(fn ($get) => in_array($get('type'), ['text', 'video']))
                            ->helperText('Upload PDF, Slide, atau source code untuk di-download siswa.')
                            ->columnSpanFull(),

                        // --- PENGATURAN PROGRESS ---
                        Forms\Components\Section::make('Syarat Kelulusan Materi')
                            ->schema([
                                Forms\Components\Toggle::make('require_watch_full')
                                    ->label('Wajib Tonton Video Sampai Habis')
                                    ->visible(fn ($get) => $get('type') === 'video')
                                    ->default(true),

                                Forms\Components\Toggle::make('require_quiz_pass')
                                    ->label('Wajib Lulus Kuis (Jika Ada)')
                                    ->default(false),
                                
                                Forms\Components\Toggle::make('is_published')
                                    ->label('Published')
                                    ->default(true),
                            ])
                            ->columns(2)
                            ->compact(),
                    ])
                    ->orderColumn('sort_order')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->collapsed(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Module')
                    ->weight('bold'),
                
                Tables\Columns\TextColumn::make('lessons_count')
                    ->counts('lessons')
                    ->label('Jml Pelajaran'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Modul'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }
}