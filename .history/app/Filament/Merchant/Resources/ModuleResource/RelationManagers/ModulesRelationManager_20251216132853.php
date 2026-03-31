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

                        // --- MEDIA FIELDS (Video/Text) ---
                        Forms\Components\Group::make([
                            Forms\Components\TextInput::make('video_url')
                                ->label('URL Video')
                                ->url()
                                ->columnSpan(2),
                            
                            Forms\Components\TextInput::make('duration_seconds')
                                ->label('Durasi (Detik)')
                                ->numeric(),

                            Forms\Components\RichEditor::make('content_html')
                                ->label('Konten Teks')
                                ->columnSpanFull(),

                            Forms\Components\FileUpload::make('attachment_path')
                                ->label('File Lampiran (Download)')
                                ->disk('public')
                                ->directory('lesson-assets')
                                ->preserveFilenames()
                                ->downloadable()
                                ->maxSize(10240)
                                ->columnSpanFull(),
                        ])
                        ->visible(fn ($get) => in_array($get('type'), ['video', 'text'])),

                        // --- QUIZ BUILDER (Nested) ---
                        // Relasi: Lesson hasOne Quiz
                        Forms\Components\Section::make('Konfigurasi Kuis')
                            ->description('Kelola soal dan jawaban kuis di sini.')
                            ->icon('heroicon-o-pencil-square')
                            ->visible(fn ($get) => $get('type') === 'quiz')
                            ->relationship('quiz') 
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Judul Kuis')
                                    ->required()
                                    ->maxLength(255),

                                Forms\Components\TextInput::make('passing_score')
                                    ->label('Passing Score (%)')
                                    ->numeric()
                                    ->default(70)
                                    ->required()
                                    ->maxValue(100)
                                    ->minValue(0),

                                // Relasi: Quiz hasMany Questions
                                Forms\Components\Repeater::make('questions')
                                    ->relationship('questions') 
                                    ->label('Daftar Pertanyaan')
                                    ->orderColumn('sort_order') // Pastikan kolom sort_order ada di tabel quiz_questions
                                    ->schema([
                                        Forms\Components\Textarea::make('question')
                                            ->label('Pertanyaan')
                                            ->required()
                                            ->rows(2)
                                            ->columnSpanFull(),

                                        Forms\Components\Select::make('type')
                                            ->options([
                                                'single_choice' => 'Pilihan Ganda',
                                                'multiple_choice' => 'Pilihan Jamak',
                                                'boolean' => 'Benar/Salah',
                                            ])
                                            ->default('single_choice')
                                            ->reactive(),

                                        Forms\Components\TextInput::make('score_weight')
                                            ->label('Bobot Nilai')
                                            ->numeric()
                                            ->default(1),

                                        // Relasi: Question hasMany Options
                                        Forms\Components\Repeater::make('options')
                                            ->relationship('options')
                                            ->label('Pilihan Jawaban')
                                            ->visible(fn ($get) => in_array($get('type'), ['single_choice', 'multiple_choice']))
                                            ->schema([
                                                Forms\Components\TextInput::make('label')
                                                    ->label('Teks Jawaban')
                                                    ->required(),
                                                
                                                Forms\Components\Toggle::make('is_correct')
                                                    ->label('Benar')
                                                    ->inline(false),
                                            ])
                                            ->columns(2)
                                            ->grid(2)
                                            ->defaultItems(2)
                                            ->reorderable(false), // Disable reorder utk mencegah error SQL jika kolom sort hilang
                                    ])
                                    ->collapsed()
                                    ->itemLabel(fn ($state) => \Illuminate\Support\Str::limit($state['question'] ?? 'New Question', 50))
                                    ->columnSpanFull(),
                            ]),

                        // --- PENGATURAN PROGRESS ---
                        Forms\Components\Section::make('Syarat Kelulusan Materi')
                            ->schema([
                                Forms\Components\Toggle::make('require_watch_full')
                                    ->label('Wajib Tonton Full')
                                    ->visible(fn ($get) => $get('type') === 'video')
                                    ->default(true),

                                Forms\Components\Toggle::make('require_quiz_pass')
                                    ->label('Wajib Lulus Kuis')
                                    ->visible(fn ($get) => in_array($get('type'), ['quiz', 'video']))
                                    ->default(false),
                                
                                Forms\Components\Toggle::make('is_published')
                                    ->label('Published')
                                    ->default(true),
                            ])
                            ->columns(3)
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
                Tables\Columns\TextColumn::make('title')->label('Module')->weight('bold'),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Lessons'),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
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