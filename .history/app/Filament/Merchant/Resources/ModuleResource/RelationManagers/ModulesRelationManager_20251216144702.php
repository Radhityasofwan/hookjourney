<?php

namespace App\Filament\Merchant\Resources\CourseResource\RelationManagers;

use App\Services\QuizImportService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Filament\Forms\Components\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';
    protected static ?string $title = 'Materi Kursus (Modules & Lessons)';
    protected static ?string $icon = 'heroicon-o-list-bullet';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                // --- MODULE HEADER (Simplified Grid) ---
                Forms\Components\Section::make('Informasi Modul')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->label('Nama Modul')
                            ->columnSpan(3),
                        
                        Forms\Components\TextInput::make('sort_order')
                            ->numeric()
                            ->default(0)
                            ->label('Urutan')
                            ->columnSpan(1),
                    ])
                    ->columns(4)
                    ->compact(),

                // --- LESSONS REPEATER (COURSE BUILDER) ---
                Forms\Components\Repeater::make('lessons')
                    ->relationship()
                    ->label('Daftar Pelajaran')
                    ->columnSpanFull()
                    ->schema([
                        // ROW 1: BASIC INFO & TYPE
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
                                ->live() // Tetap live agar reaktif terhadap perubahan layout
                                ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                    if ($state === 'quiz') {
                                        $set('require_quiz_pass', true);
                                    }
                                })
                                ->columnSpan(1),
                        ])->columns(4)->columnSpanFull(),

                        // ROW 2: MEDIA CONTENT (VIDEO / TEXT)
                        Forms\Components\Section::make('Konten Materi')
                            ->visible(fn (Get $get) => in_array($get('type'), ['video', 'text']))
                            ->compact()
                            ->schema([
                                Forms\Components\Grid::make(4)->schema([
                                    Forms\Components\TextInput::make('video_url')
                                        ->label('URL Video')
                                        ->url()
                                        ->placeholder('https://youtube.com/...')
                                        ->visible(fn (Get $get) => $get('type') === 'video')
                                        ->columnSpan(3),
                                    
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
                                        'bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'h2', 'h3',
                                    ]) // Toolbar disederhanakan agar lebih ringan dirender
                                    ->columnSpanFull(),

                                Forms\Components\FileUpload::make('attachment_path')
                                    ->label('File Lampiran (Download)')
                                    ->disk('public')
                                    ->directory('lesson-assets')
                                    ->preserveFilenames()
                                    ->downloadable()
                                    ->maxSize(10240)
                                    ->columnSpanFull(),
                            ]),

                        // ROW 3: QUIZ BUILDER (NESTED RELATION - OPTIMIZED)
                        Forms\Components\Section::make('Quiz Builder')
                            ->visible(fn (Get $get) => $get('type') === 'quiz' || $get('require_quiz_pass'))
                            ->description('Kelola soal dan kunci jawaban.')
                            ->icon('heroicon-m-academic-cap')
                            ->relationship('quiz') 
                            ->schema([
                                Forms\Components\Grid::make(4)->schema([
                                    Forms\Components\TextInput::make('title')
                                        ->label('Judul Kuis')
                                        ->required()
                                        ->maxLength(255)
                                        ->columnSpan(3),

                                    Forms\Components\TextInput::make('passing_score')
                                        ->label('Passing Score')
                                        ->numeric()
                                        ->default(70)
                                        ->suffix('%')
                                        ->required()
                                        ->maxValue(100)
                                        ->minValue(0)
                                        ->columnSpan(1),
                                ]),

                                // WRAPPER SECTION FOR QUESTIONS IMPORT ACTIONS
                                Forms\Components\Section::make('Daftar Pertanyaan')
                                    ->compact()
                                    ->headerActions([
                                        // 1. IMPORT ACTION (UPDATED WITH TEXT INPUT)
                                        Action::make('importQuestions')
                                            ->label('Import Soal')
                                            ->icon('heroicon-m-arrow-up-tray')
                                            ->form([
                                                Forms\Components\Select::make('source')
                                                    ->label('Metode Import')
                                                    ->options([
                                                        'file' => 'Upload File (Excel / TXT)',
                                                        'text' => 'Input Teks Langsung (Format TXT)',
                                                    ])
                                                    ->default('file')
                                                    ->selectablePlaceholder(false)
                                                    ->live()
                                                    ->required(),

                                                Forms\Components\FileUpload::make('file')
                                                    ->label('Upload File')
                                                    ->helperText('Format: .xlsx, .csv, atau .txt')
                                                    ->disk('local')
                                                    ->visible(fn (Get $get) => $get('source') === 'file')
                                                    ->required(fn (Get $get) => $get('source') === 'file'),

                                                Forms\Components\Textarea::make('txt_content')
                                                    ->label('Area Teks Soal')
                                                    ->rows(10)
                                                    ->placeholder("1. Ibukota Indonesia?\nA. Jakarta\nB. Bandung\nANSWER: A")
                                                    ->visible(fn (Get $get) => $get('source') === 'text')
                                                    ->required(fn (Get $get) => $get('source') === 'text')
                                                    ->helperText('Paste soal Anda di sini. Gunakan format standar.'),

                                                Forms\Components\Placeholder::make('txt_guide')
                                                    ->label('Panduan Format')
                                                    ->content(new \Illuminate\Support\HtmlString('
                                                        <div class="text-xs text-gray-500 bg-gray-50 p-2 rounded border">
                                                            <p class="font-bold mb-1">Pilihan Ganda:</p>
                                                            <pre class="font-mono bg-white p-1 mb-2 border rounded">1. Ibukota Indonesia adalah?<br>A. Bandung<br>B. Jakarta<br>C. Surabaya<br>ANSWER: B</pre>
                                                            <p class="font-bold mb-1">Benar/Salah:</p>
                                                            <pre class="font-mono bg-white p-1 border rounded">2. Matahari terbit dari barat?<br>True<br>False<br>ANSWER: False</pre>
                                                        </div>
                                                    ')),
                                            ])
                                            ->action(function (array $data, Set $set, Get $get) {
                                                $importer = new QuizImportService();
                                                $newQuestions = [];

                                                try {
                                                    if ($data['source'] === 'file') {
                                                        // Import via File
                                                        $filePath = Storage::disk('local')->path($data['file']);
                                                        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
                                                        
                                                        $newQuestions = match(strtolower($extension)) {
                                                            'txt' => $importer->parseTxt($filePath),
                                                            'xlsx', 'csv' => $importer->parseExcel($filePath),
                                                            default => throw new \Exception('Format file tidak didukung.'),
                                                        };
                                                    } else {
                                                        // Import via Text Input (Simpan ke temp file agar reuse logic service)
                                                        $tempPath = tempnam(sys_get_temp_dir(), 'quiz_import_') . '.txt';
                                                        file_put_contents($tempPath, $data['txt_content']);
                                                        
                                                        try {
                                                            $newQuestions = $importer->parseTxt($tempPath);
                                                        } finally {
                                                            if (file_exists($tempPath)) {
                                                                unlink($tempPath);
                                                            }
                                                        }
                                                    }

                                                    if (empty($newQuestions)) {
                                                        throw new \Exception('Tidak ada soal yang berhasil dibaca. Cek format Anda.');
                                                    }

                                                    // Merge existing questions
                                                    $currentQuestions = $get('questions') ?? [];
                                                    $set('questions', array_merge($currentQuestions, $newQuestions));
                                                    
                                                    Notification::make()->title('Berhasil import ' . count($newQuestions) . ' soal.')->success()->send();
                                                } catch (\Exception $e) {
                                                    Notification::make()->title('Gagal Import')->body($e->getMessage())->danger()->send();
                                                }
                                            }),

                                        // 2. EXPORT TEMPLATE
                                        Action::make('downloadTemplate')
                                            ->label('Template')
                                            ->icon('heroicon-m-document-arrow-down')
                                            ->color('gray')
                                            ->form([
                                                Forms\Components\Select::make('type')
                                                    ->label('Tipe Soal')
                                                    ->options([
                                                        'all' => 'Semua Tipe',
                                                        'single_choice' => 'Pilihan Ganda',
                                                        'boolean' => 'Benar / Salah',
                                                        'short_answer' => 'Isian Singkat',
                                                    ])
                                                    ->default('all')
                                                    ->required(),
                                            ])
                                            ->action(fn (array $data) => redirect()->route('merchant.quiz.template', ['type' => $data['type']])),

                                        // 3. EXPORT PDF SOAL (FIX: Added back)
                                        Action::make('exportPdfQuestions')
                                            ->label('Export Soal (PDF)')
                                            ->icon('heroicon-m-printer')
                                            ->color('success')
                                            ->url(fn ($record) => $record ? route('merchant.quiz.export.questions', $record) : null)
                                            ->openUrlInNewTab()
                                            // Tombol ini hanya muncul jika Kuis sudah tersimpan (ada ID)
                                            ->visible(fn ($record) => $record && $record->exists),

                                        // 4. EXPORT PDF KUNCI JAWABAN (FIX: Added back)
                                        Action::make('exportPdfAnswers')
                                            ->label('Export Kunci (PDF)')
                                            ->icon('heroicon-m-key')
                                            ->color('warning')
                                            ->url(fn ($record) => $record ? route('merchant.quiz.export.answers', $record) : null)
                                            ->openUrlInNewTab()
                                            // Tombol ini hanya muncul jika Kuis sudah tersimpan (ada ID)
                                            ->visible(fn ($record) => $record && $record->exists),
                                    ])
                                    ->schema([
                                        // NESTED REPEATER: QUESTIONS
                                        Forms\Components\Repeater::make('questions')
                                            ->relationship('questions') 
                                            ->hiddenLabel()
                                            ->orderColumn('sort_order')
                                            ->defaultItems(0) // Default 0 untuk mempercepat load awal
                                            ->collapsed() // Default collapsed agar tidak berat render
                                            ->itemLabel(fn ($state) => Str::limit(strip_tags($state['question'] ?? 'Pertanyaan Baru'), 60))
                                            ->schema([
                                                // Pertanyaan & Bobot (Grid 12 agar presisi)
                                                Forms\Components\Grid::make(12)->schema([
                                                    Forms\Components\Textarea::make('question')
                                                        ->label('Pertanyaan')
                                                        ->required()
                                                        ->rows(2)
                                                        ->columnSpan(10), // Lebih lebar untuk teks

                                                    Forms\Components\TextInput::make('score_weight')
                                                        ->label('Bobot')
                                                        ->numeric()
                                                        ->default(1)
                                                        ->columnSpan(2),
                                                ]),

                                                Forms\Components\Select::make('type')
                                                    ->options([
                                                        'single_choice' => 'Pilihan Ganda',
                                                        'multiple_choice' => 'Pilihan Jamak',
                                                        'boolean' => 'Benar / Salah',
                                                    ])
                                                    ->default('single_choice')
                                                    ->label('Tipe Jawaban')
                                                    ->reactive(),

                                                // NESTED REPEATER: OPTIONS (Optimized Grid)
                                                Forms\Components\Repeater::make('options')
                                                    ->relationship('options')
                                                    ->label('Opsi Jawaban')
                                                    ->visible(fn (Get $get) => in_array($get('type'), ['single_choice', 'multiple_choice']))
                                                    ->schema([
                                                        Forms\Components\TextInput::make('label')
                                                            ->hiddenLabel()
                                                            ->placeholder('Teks Jawaban')
                                                            ->required()
                                                            ->columnSpan(3), // 75% lebar
                                                        
                                                        Forms\Components\Toggle::make('is_correct')
                                                            ->label('Benar')
                                                            ->inline(false)
                                                            ->columnSpan(1), // 25% lebar
                                                    ])
                                                    ->columns(4) // Grid 4 kolom (3 untuk teks, 1 untuk toggle)
                                                    ->grid(2) // Tampilkan 2 opsi per baris
                                                    ->defaultItems(2)
                                                    ->reorderable(false),
                                            ]),
                                    ]),
                            ]),

                        // ROW 4: SETTINGS (Footer)
                        Forms\Components\Section::make('Pengaturan Tambahan')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Forms\Components\Toggle::make('is_published')
                                        ->label('Published')
                                        ->default(true),

                                    Forms\Components\Toggle::make('require_watch_full')
                                        ->label('Wajib Tonton')
                                        ->visible(fn (Get $get) => $get('type') === 'video')
                                        ->default(true),

                                    Forms\Components\Toggle::make('require_quiz_pass')
                                        ->label('Wajib Kuis')
                                        ->default(false)
                                        ->live(),
                                ]),
                            ])
                            ->compact(),
                    ])
                    ->orderColumn('sort_order')
                    ->collapsible()
                    ->collapsed() // Collapse lessons by default for performance
                    ->itemLabel(fn (array $state): ?string => ($state['sort_order'] ?? '') . '. ' . ($state['title'] ?? 'Pelajaran Baru')),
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
                    ->modalWidth('7xl'), // Menggunakan modal lebar
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->modalWidth('7xl'), // Menggunakan modal lebar
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}