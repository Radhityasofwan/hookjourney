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
                // --- MODULE HEADER ---
                Forms\Components\Section::make('Informasi Modul')
                    ->schema([
                        Forms\Components\TextInput::make('title')->required()->maxLength(255)->label('Nama Modul')->columnSpan(3),
                        Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->label('Urutan')->columnSpan(1),
                    ])->columns(4)->compact(),

                // --- LESSONS REPEATER ---
                Forms\Components\Repeater::make('lessons')
                    ->relationship()->label('Daftar Pelajaran')->columnSpanFull()
                    ->schema([
                        Forms\Components\Group::make([
                            Forms\Components\TextInput::make('title')->required()->label('Judul Pelajaran')->columnSpan(3),
                            Forms\Components\Select::make('type')
                                ->options([
                                    'video' => 'Video Materi', 'text' => 'Artikel / Teks', 'quiz' => 'Kuis (Stand-Alone)',
                                ])
                                ->default('video')->required()->live()
                                ->afterStateUpdated(function (Get $get, Set $set, $state) {
                                    if ($state === 'quiz') { $set('require_quiz_pass', true); }
                                })->columnSpan(1),
                        ])->columns(4)->columnSpanFull(),

                        Forms\Components\Section::make('Konten Materi')
                            ->visible(fn (Get $get) => in_array($get('type'), ['video', 'text']))
                            ->compact()
                            ->schema([
                                Forms\Components\Grid::make(4)->schema([
                                    Forms\Components\TextInput::make('video_url')->label('URL Video')->url()->visible(fn (Get $get) => $get('type') === 'video')->columnSpan(3),
                                    Forms\Components\TextInput::make('duration_seconds')->label('Durasi (Detik)')->numeric()->visible(fn (Get $get) => $get('type') === 'video')->columnSpan(1),
                                ]),
                                Forms\Components\RichEditor::make('content_html')->toolbarButtons(['bold', 'italic', 'underline', 'link', 'bulletList', 'orderedList', 'h2', 'h3'])->columnSpanFull(),
                                Forms\Components\FileUpload::make('attachment_path')->label('File Lampiran (Download)')->disk('public')->directory('lesson-assets')->preserveFilenames()->downloadable()->maxSize(10240)->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Quiz Builder')
                            ->visible(fn (Get $get) => $get('type') === 'quiz' || $get('require_quiz_pass'))
                            ->description('Kelola soal dan kunci jawaban.')
                            ->icon('heroicon-m-academic-cap')
                            ->relationship('quiz') 
                            ->schema([
                                Forms\Components\Grid::make(4)->schema([
                                    Forms\Components\TextInput::make('title')->label('Judul Kuis')->required()->columnSpan(3),
                                    Forms\Components\TextInput::make('passing_score')->label('Passing Score')->numeric()->default(70)->suffix('%')->required()->maxValue(100)->minValue(0)->columnSpan(1),
                                ]),

                                Forms\Components\Repeater::make('questions')
                                    ->relationship('questions')->label('Daftar Pertanyaan')->orderColumn('sort_order')
                                    ->defaultItems(0)->collapsed()
                                    ->itemLabel(fn ($state) => Str::limit(strip_tags($state['question'] ?? 'Pertanyaan Baru'), 60))
                                    // [FIX] Restore Actions: Import, Template, Export PDF
                                    ->hintActions([
                                        Action::make('importQuestions')->label('Import Soal')->icon('heroicon-m-arrow-up-tray')
                                            ->form([
                                                Forms\Components\Select::make('source')->options(['file' => 'Upload File', 'text' => 'Input Teks'])->default('file')->required()->live(),
                                                Forms\Components\FileUpload::make('file')->visible(fn (Get $get) => $get('source') === 'file')->required(fn (Get $get) => $get('source') === 'file')->disk('local'),
                                                Forms\Components\Textarea::make('txt_content')->visible(fn (Get $get) => $get('source') === 'text')->required(fn (Get $get) => $get('source') === 'text'),
                                                
                                                // [FIX] Panduan Lengkap Semua Tipe Soal
                                                Forms\Components\Placeholder::make('txt_guide')
                                                    ->label('Panduan Format TXT')
                                                    ->content(new \Illuminate\Support\HtmlString('
                                                        <div class="text-xs text-gray-500 bg-gray-50 p-2 rounded border space-y-2">
                                                            <div><strong>1. Pilihan Ganda:</strong><br>1. Pertanyaan?<br>A. Opsi A<br>B. Opsi B<br>ANSWER: A</div>
                                                            <div><strong>2. Pilihan Jamak (Multi):</strong><br>2. Pertanyaan?<br>A. Opsi A<br>B. Opsi B<br>ANSWER: A, B</div>
                                                            <div><strong>3. Benar/Salah:</strong><br>3. Pertanyaan?<br>True<br>False<br>ANSWER: True</div>
                                                            <div><strong>4. Isian Singkat:</strong><br>4. Pertanyaan?<br>ANSWER: Jawaban Singkat</div>
                                                        </div>
                                                    ')),
                                            ])
                                            ->action(function (array $data, Set $set, Get $get) {
                                                $importer = new QuizImportService();
                                                try {
                                                    if ($data['source'] === 'text') {
                                                        $tmp = tempnam(sys_get_temp_dir(), 'qz'); file_put_contents($tmp, $data['txt_content']);
                                                        $new = $importer->parseTxt($tmp); unlink($tmp);
                                                    } else {
                                                        $path = Storage::disk('local')->path($data['file']);
                                                        $new = (pathinfo($path, PATHINFO_EXTENSION) == 'txt') ? $importer->parseTxt($path) : $importer->parseExcel($path);
                                                    }
                                                    $set('questions', array_merge($get('questions') ?? [], $new));
                                                    Notification::make()->title('Import berhasil')->success()->send();
                                                } catch (\Exception $e) { Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send(); }
                                            }),
                                        
                                        Action::make('downloadTemplate')->label('Template')->icon('heroicon-m-document-arrow-down')->color('gray')
                                            ->form([Forms\Components\Select::make('type')->options(['all' => 'Semua', 'single_choice' => 'Pilihan Ganda', 'boolean' => 'B/S', 'short_answer' => 'Isian'])->default('all')->required()])
                                            ->action(fn (array $data) => redirect()->route('merchant.quiz.template', ['type' => $data['type']])),
                                        
                                        // [FIX] Restore PDF Export Buttons
                                        Action::make('exportPdfQuestions')->label('Soal PDF')->icon('heroicon-m-printer')->color('success')
                                            // URL hanya digenerate jika record Quiz sudah ada di database (bukan draft baru)
                                            ->url(fn ($record) => $record && $record->exists ? route('merchant.quiz.export.questions', $record) : null)
                                            ->openUrlInNewTab()
                                            ->visible(fn ($record) => $record && $record->exists),
                                            
                                        Action::make('exportPdfAnswers')->label('Kunci PDF')->icon('heroicon-m-key')->color('warning')
                                            ->url(fn ($record) => $record && $record->exists ? route('merchant.quiz.export.answers', $record) : null)
                                            ->openUrlInNewTab()
                                            ->visible(fn ($record) => $record && $record->exists),
                                    ])
                                    ->schema([
                                        Forms\Components\Grid::make(12)->schema([
                                            Forms\Components\Textarea::make('question')->label('Pertanyaan')->required()->rows(2)->columnSpan(10),
                                            Forms\Components\TextInput::make('score_weight')->label('Bobot')->numeric()->default(1)->columnSpan(2),
                                        ]),
                                        Forms\Components\Select::make('type')
                                            ->options(['single_choice' => 'Pilihan Ganda', 'multiple_choice' => 'Pilihan Jamak', 'boolean' => 'Benar / Salah', 'short_answer' => 'Isian Singkat'])
                                            ->default('single_choice')->label('Tipe Jawaban')->reactive(),

                                        Forms\Components\Repeater::make('options')
                                            ->relationship('options')
                                            ->label(fn (Get $get) => $get('type') === 'short_answer' ? 'Kunci Jawaban (Variasi Benar)' : 'Opsi Jawaban')
                                            ->visible(fn (Get $get) => in_array($get('type'), ['single_choice', 'multiple_choice', 'short_answer', 'boolean'])) 
                                            ->schema([
                                                Forms\Components\TextInput::make('label')->hiddenLabel()->placeholder('Teks Jawaban')->required()->columnSpan(fn (Get $get) => $get('../../type') === 'short_answer' ? 4 : 3),
                                                Forms\Components\Toggle::make('is_correct')->label('Benar')->inline(false)->default(fn (Get $get) => $get('../../type') === 'short_answer')->visible(fn (Get $get) => $get('../../type') !== 'short_answer')->columnSpan(1),
                                            ])
                                            ->columns(4)->grid(2)
                                            ->defaultItems(fn (Get $get) => $get('type') === 'short_answer' ? 1 : 2)
                                            ->reorderable(false),
                                    ]),
                            ]),

                        Forms\Components\Section::make('Pengaturan Tambahan')->compact()->schema([
                            Forms\Components\Grid::make(3)->schema([
                                Forms\Components\Toggle::make('is_published')->label('Published')->default(true),
                                Forms\Components\Toggle::make('require_watch_full')->label('Wajib Tonton')->visible(fn (Get $get) => $get('type') === 'video')->default(true),
                                Forms\Components\Toggle::make('require_quiz_pass')->label('Wajib Kuis')->default(false)->live(),
                            ]),
                        ]),
                    ])
                    ->orderColumn('sort_order')->collapsible()->collapsed()
                    ->itemLabel(fn (array $state): ?string => ($state['sort_order'] ?? '') . '. ' . ($state['title'] ?? 'Pelajaran Baru')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table->recordTitleAttribute('title')->columns([
            Tables\Columns\TextColumn::make('title')->label('Module')->weight('bold')->searchable(),
            Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label('Total Lessons')->badge()->color('gray'),
            Tables\Columns\TextColumn::make('sort_order')->label('Urutan')->sortable()->alignCenter(),
        ])
        ->headerActions([Tables\Actions\CreateAction::make()->label('Tambah Modul')->modalWidth('7xl')])
        ->actions([Tables\Actions\EditAction::make()->modalWidth('7xl'), Tables\Actions\DeleteAction::make()])
        ->bulkActions([Tables\Actions\DeleteBulkAction::make()])
        ->defaultSort('sort_order', 'asc')->reorderable('sort_order');
    }
}