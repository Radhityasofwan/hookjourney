<?php

namespace App\Filament\Merchant\Resources\QuizResource\RelationManagers;

use App\Models\QuizAttempt;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';
    protected static ?string $title = 'Partisipan & Riwayat';
    protected static ?string $icon = 'heroicon-o-users';

    public function table(Table $table): Table
    {
        return $table
            // [LOGIC UTAMA] Grouping per Student
            // Kita hanya mengambil attempt TERAKHIR dari setiap user untuk ditampilkan di tabel utama
            ->modifyQueryUsing(function (Builder $query) {
                $quizId = $this->getOwnerRecord()->id;
                return $query->whereIn('id', function ($sub) use ($quizId) {
                    $sub->selectRaw('MAX(id)')
                        ->from('quiz_attempts')
                        ->where('quiz_id', $quizId)
                        ->groupBy('user_id');
                });
            })
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                // Hitung total percobaan user ini
                Tables\Columns\TextColumn::make('total_attempts')
                    ->label('Total Percobaan')
                    ->alignCenter()
                    ->state(function (QuizAttempt $record) {
                        return QuizAttempt::where('quiz_id', $record->quiz_id)
                            ->where('user_id', $record->user_id)
                            ->count();
                    })
                    ->badge(),

                // Ambil nilai TERTINGGI dari semua percobaan user ini
                Tables\Columns\TextColumn::make('best_score')
                    ->label('Nilai Terbaik')
                    ->alignCenter()
                    ->state(function (QuizAttempt $record) {
                        return QuizAttempt::where('quiz_id', $record->quiz_id)
                            ->where('user_id', $record->user_id)
                            ->max('score');
                    })
                    ->color(fn ($state) => $state >= ($this->getOwnerRecord()->passing_score ?? 70) ? 'success' : 'danger')
                    ->weight('bold'),

                // Status Lulus (Jika PERNAH lulus setidaknya sekali, dianggap lulus)
                Tables\Columns\IconColumn::make('has_passed_any')
                    ->label('Status Lulus')
                    ->boolean()
                    ->state(function (QuizAttempt $record) {
                        return QuizAttempt::where('quiz_id', $record->quiz_id)
                            ->where('user_id', $record->user_id)
                            ->where('is_passed', true)
                            ->exists();
                    })
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Terakhir Mengerjakan')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                // ACTION: Lihat Detail Riwayat
                Tables\Actions\Action::make('history')
                    ->label('Lihat Riwayat')
                    ->icon('heroicon-m-list-bullet')
                    ->modalHeading(fn ($record) => "Riwayat: {$record->user->name}")
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false) // Hide submit button (view only)
                    ->modalContent(function (QuizAttempt $record) {
                        // Ambil semua attempt user ini untuk kuis ini
                        $attempts = QuizAttempt::where('quiz_id', $record->quiz_id)
                            ->where('user_id', $record->user_id)
                            ->orderBy('created_at', 'desc')
                            ->get();

                        return view('filament.merchant.resources.quiz-resource.pages.user-attempts-modal', [
                            'attempts' => $attempts,
                            'passing_score' => $this->getOwnerRecord()->passing_score ?? 70
                        ]);
                    }),

                // ACTION: Hapus Partisipan (Hapus SEMUA riwayat user ini)
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus Partisipan')
                    ->modalDescription('Apakah Anda yakin? Ini akan menghapus SELURUH riwayat percobaan siswa ini untuk kuis ini.')
                    ->action(function (QuizAttempt $record) {
                        // Hapus semua attempt milik user ini di kuis ini
                        QuizAttempt::where('quiz_id', $record->quiz_id)
                            ->where('user_id', $record->user_id)
                            ->delete();
                        
                        Notification::make()->title('Data partisipan dihapus')->success()->send();
                    }),
            ]);
    }
}