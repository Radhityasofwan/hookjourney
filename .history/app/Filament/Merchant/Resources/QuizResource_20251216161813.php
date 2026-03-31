<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\QuizResource\Pages;
use App\Filament\Merchant\Resources\QuizResource\RelationManagers;
use App\Models\Lesson;
use App\Models\Merchant;
use App\Models\Quiz;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class QuizResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';
    protected static ?string $navigationLabel = 'Quizzes';
    protected static ?string $navigationGroup = 'Course';
    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        if (!$merchantId) return false;

        return Merchant::find($merchantId)?->featureEnabled('quiz') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pengaturan Kuis')
                    ->description('Atur judul dan standar kelulusan.')
                    ->schema([
                        // [UPDATE] Filter Lesson: Hanya tampilkan lesson yang belum punya quiz
                        Forms\Components\Select::make('lesson_id')
                            ->label('Lesson (Materi)')
                            ->options(function (?Quiz $record) {
                                $merchantId = MerchantContext::id();
                                return Lesson::query()
                                    ->where('merchant_id', $merchantId)
                                    ->where(function ($query) use ($record) {
                                        // Ambil lesson yang belum punya quiz...
                                        $query->whereDoesntHave('quiz');
                                        
                                        // ...ATAU lesson milik quiz yang sedang diedit ini
                                        if ($record) {
                                            $query->orWhere('id', $record->lesson_id);
                                        }
                                    })
                                    ->with('module') // Eager load module agar tidak N+1
                                    ->orderBy('created_at', 'desc')
                                    ->get()
                                    ->mapWithKeys(fn ($l) => [
                                        $l->id => "{$l->title} (Modul: " . ($l->module->title ?? '-') . ")"
                                    ]);
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Hanya lesson yang belum memiliki kuis yang muncul di sini.'),

                        Forms\Components\TextInput::make('title')
                            ->label('Judul Kuis')
                            ->required()
                            ->maxLength(150),

                        Forms\Components\TextInput::make('passing_score')
                            ->label('Passing Score (%)')
                            ->numeric()
                            ->default(70)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required()
                            ->helperText('Siswa dianggap lulus jika nilai >= angka ini.'),
                            
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold'),
                
                Tables\Columns\TextColumn::make('lesson.title')
                    ->label('Lesson')
                    ->limit(40)
                    ->color('gray')
                    ->description(fn (Quiz $record) => $record->lesson->module->title ?? ''),

                // Hitung jumlah soal
                Tables\Columns\TextColumn::make('questions_count')
                    ->counts('questions')
                    ->label('Soal')
                    ->badge(),

                // Hitung jumlah siswa yang sudah mencoba
                Tables\Columns\TextColumn::make('attempts_count')
                    ->counts('attempts')
                    ->label('Percobaan')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('passing_score')
                    ->label('KKM')
                    ->suffix('%'),
                    
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            // Manager Soal & Jawaban
            RelationManagers\QuestionsRelationManager::class,
            // Manager Riwayat Pengerjaan
            RelationManagers\AttemptsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuizzes::route('/'),
            'create' => Pages\CreateQuiz::route('/create'),
            'edit' => Pages\EditQuiz::route('/{record}/edit'),
        ];
    }
}