<?php

namespace App\Filament\Merchant\Resources\QuizResource\RelationManagers;

use App\Services\QuizImportService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';
    protected static ?string $title = 'Daftar Pertanyaan';
    protected static ?string $icon = 'heroicon-o-question-mark-circle';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(1)->schema([
                    Forms\Components\Select::make('type')
                        ->label('Tipe Soal')
                        ->options(['single_choice' => 'Pilihan Ganda', 'multiple_choice' => 'Pilihan Jamak', 'boolean' => 'Benar / Salah', 'short_answer' => 'Isian Singkat'])
                        ->default('single_choice')->required()->live()->afterStateUpdated(fn (Forms\Set $set) => $set('options', [])),
                    Forms\Components\Textarea::make('question')->label('Pertanyaan')->required()->rows(3)->maxLength(1000),
                    Forms\Components\TextInput::make('sort_order')->label('Urutan')->numeric()->default(1),
                    Forms\Components\TextInput::make('score_weight')->label('Bobot')->numeric()->default(1),
                ]),

                Forms\Components\Section::make('Opsi Jawaban')
                    ->visible(fn (Get $get) => in_array($get('type'), ['single_choice', 'multiple_choice', 'boolean', 'short_answer']))
                    ->schema([
                        Forms\Components\Repeater::make('options')
                            ->relationship('options')
                            ->label(fn (Get $get) => $get('type') === 'short_answer' ? 'Kunci Jawaban' : 'Opsi')
                            ->schema([
                                Forms\Components\TextInput::make('label')->label('Teks')->required()->columnSpan(3),
                                Forms\Components\Toggle::make('is_correct')->label('Benar')->default(false)->columnSpan(1)->inline(false)
                                    ->visible(fn (Get $get) => $get('../../type') !== 'short_answer')
                                    ->default(fn (Get $get) => $get('../../type') === 'short_answer'),
                            ])
                            ->columns(4)->defaultItems(2)->grid(1)->addActionLabel('Tambah Opsi'),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('question')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('No')->width(50)->sortable(),
                Tables\Columns\TextColumn::make('type')->label('Tipe')->badge(),
                Tables\Columns\TextColumn::make('question')->limit(50)->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('options_count')->counts('options')->label('Opsi')->badge(),
            ])
            ->headerActions([
                // 1. IMPORT ACTION (Sama dengan Module)
                Action::make('importQuestions')->label('Import Soal')->icon('heroicon-m-arrow-up-tray')
                    ->form([
                        Forms\Components\Select::make('source')->options(['file' => 'Upload File', 'text' => 'Input Teks'])->default('file')->required()->live(),
                        Forms\Components\FileUpload::make('file')->visible(fn (Get $get) => $get('source') === 'file')->required(fn (Get $get) => $get('source') === 'file')->disk('local'),
                        Forms\Components\Textarea::make('txt_content')->visible(fn (Get $get) => $get('source') === 'text')->required(fn (Get $get) => $get('source') === 'text'),
                        Forms\Components\Placeholder::make('txt_guide')->content(new \Illuminate\Support\HtmlString('<div class="text-xs text-gray-500 bg-gray-50 p-2 border">Format:<br>1. Tanya?<br>A. Jawab<br>ANSWER: A</div>')),
                    ])
                    ->action(function (array $data, RelationManager $livewire) {
                        $importer = new QuizImportService();
                        try {
                            if ($data['source'] === 'text') {
                                $tmp = tempnam(sys_get_temp_dir(), 'qz'); file_put_contents($tmp, $data['txt_content']);
                                $new = $importer->parseTxt($tmp); unlink($tmp);
                            } else {
                                $path = Storage::disk('local')->path($data['file']);
                                $new = (pathinfo($path, PATHINFO_EXTENSION) == 'txt') ? $importer->parseTxt($path) : $importer->parseExcel($path);
                            }
                            
                            // Insert to DB directly (Karena ini Table Action, bukan Form Repeater)
                            $quizId = $livewire->getOwnerRecord()->id;
                            foreach ($new as $qData) {
                                $q = $livewire->getOwnerRecord()->questions()->create([
                                    'question' => $qData['question'],
                                    'type' => $qData['type'],
                                    'score_weight' => $qData['score_weight'] ?? 1,
                                ]);
                                foreach ($qData['options'] as $opt) {
                                    $q->options()->create($opt);
                                }
                            }
                            Notification::make()->title('Import berhasil')->success()->send();
                        } catch (\Exception $e) { Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send(); }
                    }),

                // 2. EXPORT ACTIONS
                Action::make('downloadTemplate')->label('Template')->icon('heroicon-m-document-arrow-down')->color('gray')->url(route('merchant.quiz.template')),
                
                Action::make('exportPdfQuestions')->label('Soal PDF')->icon('heroicon-m-printer')->color('success')
                    ->url(fn (RelationManager $livewire) => route('merchant.quiz.export.questions', $livewire->getOwnerRecord()))
                    ->openUrlInNewTab(),

                Action::make('exportPdfAnswers')->label('Kunci PDF')->icon('heroicon-m-key')->color('warning')
                    ->url(fn (RelationManager $livewire) => route('merchant.quiz.export.answers', $livewire->getOwnerRecord()))
                    ->openUrlInNewTab(),

                Tables\Actions\CreateAction::make()->label('Tambah Manual'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->modalWidth('4xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }
}