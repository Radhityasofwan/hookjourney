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
                // Bagian Atas: Info Modul
                Forms\Components\Section::make('Module Info')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Judul Modul')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Contoh: Bab 1 - Pengenalan')
                                    ->columnSpan(2),
                                
                                Forms\Components\TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(1)
                                    ->label('Urutan')
                                    ->columnSpan(1),
                            ]),
                    ]),

                // Bagian Bawah: Lessons (Repeater)
                Forms\Components\Section::make('Materi Pelajaran (Lessons)')
                    ->description('Kelola video atau teks materi di dalam modul ini.')
                    ->schema([
                        Forms\Components\Repeater::make('lessons')
                            ->relationship('lessons')
                            ->label('') // Label kosong agar lebih bersih
                            ->orderColumn('sort_order')
                            ->defaultItems(0)
                            ->itemLabel(fn (array $state) => $state['title'] ?? 'Materi Baru')
                            ->collapsed(false)
                            ->cloneable()
                            ->schema([
                                // Menggunakan Grid 12 kolom untuk layout fleksibel yang luas
                                Forms\Components\Grid::make(12)
                                    ->schema([
                                        // Baris 1: Judul & Tipe (Side by Side)
                                        Forms\Components\TextInput::make('title')
                                            ->label('Judul Materi')
                                            ->required()
                                            ->placeholder('Judul video atau artikel')
                                            ->columnSpan(8), // Mengambil 8/12 lebar
                                        
                                        Forms\Components\Select::make('type')
                                            ->options([
                                                'video' => 'Video',
                                                'text' => 'Teks / Artikel',
                                            ])
                                            ->default('video')
                                            ->required()
                                            ->live() // Agar field di bawah berubah real-time
                                            ->columnSpan(4), // Mengambil 4/12 lebar

                                        // Baris 2: Video (Hanya jika tipe Video)
                                        Forms\Components\TextInput::make('video_url')
                                            ->label('Video URL')
                                            ->helperText('Support: Youtube, Vimeo, atau direct MP4 link.')
                                            ->visible(fn (Forms\Get $get) => $get('type') === 'video')
                                            ->url()
                                            ->prefixIcon('heroicon-o-video-camera')
                                            ->columnSpan(9),

                                        Forms\Components\TextInput::make('duration_seconds')
                                            ->label('Durasi (Detik)')
                                            ->numeric()
                                            ->visible(fn (Forms\Get $get) => $get('type') === 'video')
                                            ->columnSpan(3),

                                        // Baris 3: Rich Text (Hanya jika tipe Text) - Full Width
                                        Forms\Components\RichEditor::make('content_html')
                                            ->label('Konten Artikel')
                                            ->toolbarButtons([
                                                'bold', 'italic', 'strike', 'link', 'h2', 'h3', 
                                                'bulletList', 'orderedList', 'blockquote', 'codeBlock', 'undo', 'redo'
                                            ])
                                            ->visible(fn (Forms\Get $get) => $get('type') === 'text')
                                            ->columnSpan(12),

                                        // Baris 4: Settings (Toggle) - Dikelompokkan
                                        Forms\Components\Group::make()
                                            ->schema([
                                                Forms\Components\Toggle::make('is_published')
                                                    ->label('Published')
                                                    ->onColor('success')
                                                    ->default(true),
                                                
                                                Forms\Components\Toggle::make('is_preview')
                                                    ->label('Free Preview')
                                                    ->helperText('Bisa ditonton tanpa beli (teaser).')
                                                    ->default(false),
                                            ])
                                            ->columnSpan(12)
                                            ->columns(2)
                                            ->extraAttributes(['class' => 'bg-gray-50 p-4 rounded-lg border border-gray-200 mt-2']),
                                    ]),
                            ])
                            ->columnSpanFull(),
                    ])
                    ->collapsible(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->sortable()
                    ->width(50)
                    ->label('No'),
                
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->label('Modul'),
                
                Tables\Columns\TextColumn::make('lessons_count')
                    ->counts('lessons')
                    ->badge()
                    ->color('info')
                    ->label('Jumlah Materi'),
                
                Tables\Columns\TextColumn::make('created_at')
                    ->date()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Modul')
                    ->icon('heroicon-o-plus')
                    // [OPTIMASI UX] Modal Extra Besar
                    ->modalWidth('7xl') 
                    ->createAnother(false),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Edit')
                    // [OPTIMASI UX] Modal Extra Besar
                    ->modalWidth('7xl')
                    ->modalHeading('Edit Modul & Materi'),
                
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}