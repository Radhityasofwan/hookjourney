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
                        Forms\Components\Select::make('lesson_id')
                            ->label('Lesson (Materi)')
                            ->options(fn () => Lesson::query()
                                ->where('merchant_id', MerchantContext::id())
                                ->orderBy('id', 'desc')
                                ->limit(200)
                                ->get()
                                ->mapWithKeys(fn ($l) => [$l->id => "{$l->title} (Modul: {$l->module_id})"])
                                ->toArray()
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->helperText('Kuis ini akan muncul pada lesson tersebut. Pastikan Lesson bertipe "Quiz" atau "Video".'),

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
                    ->color('gray'),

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
            // Manager untuk Soal (Questions)
            RelationManagers\QuestionsRelationManager::class,
            // Manager untuk Riwayat (Attempts) - Sudah dibuat sebelumnya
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