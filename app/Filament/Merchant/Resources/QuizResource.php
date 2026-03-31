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
                        // [FIX LOGIC] Lesson Select
                        Forms\Components\Select::make('lesson_id')
                            ->label('Lesson (Materi)')
                            ->options(function (?Quiz $record) {
                                $merchantId = MerchantContext::id();
                                
                                return Lesson::query()
                                    ->where('merchant_id', $merchantId)
                                    ->where(function ($query) use ($record) {
                                        // 1. Ambil lesson yang benar-benar belum punya kuis
                                        $query->whereDoesntHave('quiz');
                                        
                                        // 2. ATAU lesson yang TERHUBUNG dengan quiz ini (saat mode Edit)
                                        if ($record) {
                                            $query->orWhere('id', $record->lesson_id);
                                        }
                                    })
                                    ->with('module') 
                                    ->orderBy('created_at', 'desc')
                                    ->get()
                                    ->mapWithKeys(function ($l) {
                                        $moduleName = $l->module->title ?? 'Tanpa Modul';
                                        return [$l->id => "{$l->title} ({$moduleName})"];
                                    });
                            })
                            ->searchable()
                            ->preload()
                            ->required()
                            // Helper text yang lebih jelas
                            ->helperText('Jika Lesson tidak muncul, berarti Lesson tersebut SUDAH memiliki kuis (cek daftar).'),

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
                            ->label('Status Aktif')
                            ->default(true)
                            ->onColor('success')
                            ->offColor('danger'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->label('Judul Kuis'),
                
                Tables\Columns\TextColumn::make('lesson.title')
                    ->label('Lesson')
                    ->limit(30)
                    ->color('gray')
                    ->description(fn (Quiz $record) => $record->lesson->module->title ?? '-'),

                Tables\Columns\TextColumn::make('questions_count')
                    ->counts('questions')
                    ->label('Jml Soal')
                    ->badge()
                    ->alignCenter(),

                // [FIX] Menghitung Partisipan Unik (Student), bukan total percobaan
                Tables\Columns\TextColumn::make('participants_count')
                    ->label('Partisipan')
                    ->getStateUsing(fn (Quiz $record) => $record->attempts()->distinct('user_id')->count('user_id'))
                    ->badge()
                    ->color('info')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('passing_score')
                    ->label('KKM')
                    ->suffix('%')
                    ->alignCenter(),
                    
                // [FIX] Toggle Column untuk is_active
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->onColor('success')
                    ->offColor('danger')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\QuestionsRelationManager::class,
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