<?php

namespace App\Filament\Merchant\Resources\CourseResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';
    protected static ?string $title = 'Materi Kursus (Modules & Lessons)';
    protected static ?string $icon = 'heroicon-o-list-bullet';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // --- MODULE HEADER ---
                Forms\Components\Section::make('Informasi Modul')
                    ->schema([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\TextInput::make('title')
                                ->required()
                                ->maxLength(255)
                                ->label('Nama Modul')
                                ->columnSpan(2),
                            
                            Forms\Components\TextInput::make('sort_order')
                                ->numeric()
                                ->default(0)
                                ->label('Urutan')
                                ->columnSpan(1),
                        ]),
                    ])
                    ->compact(),

                // --- LESSONS REPEATER (COURSE BUILDER) ---
                Forms\Components\Repeater::make('lessons')
                    ->relationship()
                    ->label('Daftar Pelajaran')
                    // [FIX] Agar repeater mengambil lebar penuh (tanpa grid kolom)
                    ->columnSpanFull() 
                    ->schema([
                        // ROW 1: BASIC INFO
                        Forms\Components\Group::make([
                            Forms\Components\TextInput::make('title')
                                ->required()
                                ->label('Judul Pelajaran')
                                ->placeholder('Contoh: Pengenalan Dasar')
                                ->columnSpan(3),

                            Forms\Components\Select::make('type')
                                ->options([
                                    'video' => 'Video Materi',
                                    'text' => 'Artikel / Teks',
                                    'quiz' => 'Kuis (Stand-Alone)',
                                ])
                                ->default('video')
                                ->required()
                                ->live() // Reactive untuk trigger field lain
                                ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                    // Jika tipe diganti ke Quiz, otomatis set require_quiz_pass = true
                                    if ($state === 'quiz') {
                                        $set('require_quiz_pass', true);
                                    }
                                })
                                ->columnSpan(1),
                        ])->columns(4)->columnSpanFull(),

                        // ROW 2: CONTENT (VIDEO / TEXT)
                        Forms\Components\Section::make('Konten Materi')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\TextInput::make('video_url')
                                        ->label('URL Video')
                                        ->url()
                                        ->placeholder('https://youtube.com/...')
                                        ->visible(fn (Get $get) => $get('type') === 'video')
                                        ->columnSpan(2),
                                    
                                    Forms\Components\TextInput::make('duration_seconds')
                                        ->label('Durasi (Detik)')
                                        ->numeric()
                                        ->placeholder('Contoh: 300')
                                        ->visible(fn (Get $get) => $get('type') === 'video')
                                        ->columnSpan(1),
                                ]),

                                Forms\Components\RichEditor::make('content_html')
                                    ->label(fn (Get $get) => $get('type') === 'video' ? 'Catatan Tambahan / Ringkasan' : 'Isi Artikel')
                                    ->toolbarButtons([
                                        'bold', 'italic', 'underline', 'strike', 'link', 'orderedList', 'unorderedList', 'h2', 'h3', 'blockquote',
                                    ])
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
                            ->visible(fn (Get $get) => in_array($get('type'), ['video', 'text']))
                            ->compact()
                            ->collapsible(),

                        // ROW 3: SETTINGS & REQUIREMENTS
                        Forms\Components\Section::make('Pengaturan & Syarat')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Toggle::make('is_published')
                                        ->label('Terbitkan (Published)')
                                        ->default(true)
                                        ->inline(false),

                                    Forms\Components\Toggle::make('require_watch_full')
                                        ->label('Wajib Tonton Full')
                                        ->visible(fn (Get $get) => $get('type') === 'video')
                                        ->default(true)
                                        ->inline(false),

                                    Forms\Components\Toggle::make('require_quiz_pass')
                                        ->label('Wajib Kuis')
                                        ->helperText('Aktifkan untuk menampilkan form pembuatan soal.')
                                        ->default(false)
                                        ->live() // KUNCI: Reactive agar form quiz muncul instan
                                        ->inline(false),
                                ]),
                            ])
                            ->compact(),

                        // ROW 4: QUIZ BUILDER (NESTED RELATION)
                        // Muncul jika Type=Quiz ATAU Checkbox 'require_quiz_pass' dicentang
                        Forms\Components\Section::make('Quiz Builder')
                            ->description('Buat soal dan kunci jawaban untuk materi ini.')
                            ->icon('heroicon-m-academic-cap')
                            ->headerActions([
                                // Optional action button hints
                            ])
                            ->visible(fn (Get $get) => $get('type') === 'quiz' || $get('require_quiz_pass'))
                            ->relationship('quiz') // Relasi hasOne ke tabel quizzes
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('title')
                                        ->label('Judul Kuis')
                                        ->required()
                                        ->maxLength(255)
                                        ->placeholder('Contoh: Evaluasi Bab 1'),

                                    Forms\Components\TextInput::make('passing_score')
                                        ->label('Passing Score (0-100)')
                                        ->numeric()
                                        ->default(70)
                                        ->suffix('%')
                                        ->required()
                                        ->maxValue(100)
                                        ->minValue(0),
                                ]),

                                // NESTED REPEATER: QUESTIONS
                                Forms\Components\Repeater::make('questions')
                                    ->relationship('questions') 
                                    ->label('Daftar Pertanyaan')
                                    ->orderColumn('sort_order')
                                    ->defaultItems(1)
                                    ->schema([
                                        Forms\Components\Grid::make(12)->schema([
                                            Forms\Components\Textarea::make('question')
                                                ->label('Pertanyaan')
                                                ->required()
                                                ->rows(2)
                                                ->columnSpan(9),

                                            Forms\Components\TextInput::make('score_weight')
                                                ->label('Bobot')
                                                ->numeric()
                                                ->default(1)
                                                ->columnSpan(3),
                                        ]),

                                        Forms\Components\Select::make('type')
                                            ->options([
                                                'single_choice' => 'Pilihan Ganda (1 Jawaban)',
                                                'multiple_choice' => 'Pilihan Jamak (>1 Jawaban)',
                                                'boolean' => 'Benar / Salah',
                                            ])
                                            ->default('single_choice')
                                            ->label('Tipe Jawaban')
                                            ->reactive(),

                                        // NESTED REPEATER: OPTIONS
                                        Forms\Components\Repeater::make('options')
                                            ->relationship('options')
                                            ->label('Opsi Jawaban')
                                            ->visible(fn (Get $get) => in_array($get('type'), ['single_choice', 'multiple_choice']))
                                            ->schema([
                                                Forms\Components\TextInput::make('label')
                                                    ->hiddenLabel()
                                                    ->placeholder('Tulis jawaban...')
                                                    ->required()
                                                    ->columnSpan(8), // Proporsional
                                                
                                                Forms\Components\Toggle::make('is_correct')
                                                    ->label('Benar')
                                                    ->inline(false)
                                                    ->columnSpan(2),
                                            ])
                                            ->columns(10)
                                            ->grid(2) // Tampilan Grid 2 kolom untuk opsi
                                            ->defaultItems(2)
                                            ->reorderable(false),
                                    ])
                                    ->collapsed()
                                    ->itemLabel(fn ($state) => Str::limit(strip_tags($state['question'] ?? 'Pertanyaan Baru'), 60))
                                    ->columnSpanFull(),
                            ])
                            ->collapsible(), // Bisa di-collapse agar tidak memenuhi layar
                    ])
                    ->orderColumn('sort_order')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => ($state['sort_order'] ?? '') . '. ' . ($state['title'] ?? 'Pelajaran Baru'))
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
                    ->weight('bold')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('lessons_count')
                    ->counts('lessons')
                    ->label('Total Lessons')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable()
                    ->alignCenter(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Modul')
                    ->modalWidth('7xl'), // Menggunakan modal lebar (Fit to screen)
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalWidth('7xl'), // Menggunakan modal lebar (Fit to screen)
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}