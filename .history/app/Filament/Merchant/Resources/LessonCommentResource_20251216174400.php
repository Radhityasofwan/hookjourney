<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\LessonCommentResource\Pages;
use App\Models\LessonComment;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Notifications\Notification;

class LessonCommentResource extends Resource
{
    protected static ?string $model = LessonComment::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'Diskusi & Q&A';
    protected static ?string $navigationGroup = 'Course';
    protected static ?int $navigationSort = 4;

    /**
     * Logic Sidebar: Tampilkan menu walaupun fitur mati (biar terlihat ada fitur ini).
     */
    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    /**
     * Ubah Ikon jadi GEMBOK jika fitur mati.
     */
    public static function getNavigationIcon(): string
    {
        $m = Merchant::find(MerchantContext::id());
        
        // Cek Feature Key 'lesson_comments'
        if ($m && ! $m->featureEnabled('lesson_comments')) {
            return 'heroicon-o-lock-closed';
        }

        return 'heroicon-o-chat-bubble-left-right';
    }

    /**
     * Ubah Label jadi "(Locked)" jika fitur mati.
     */
    public static function getNavigationLabel(): string
    {
        $m = Merchant::find(MerchantContext::id());
        $label = 'Diskusi & Q&A';

        if ($m && ! $m->featureEnabled('lesson_comments')) {
            return $label . ' (Locked)';
        }

        return $label;
    }

    public static function getEloquentQuery(): Builder
    {
        // Hanya tampilkan komentar dari siswa (parent), bukan balasan merchant sendiri
        return parent::getEloquentQuery()
            ->whereNull('parent_id')
            ->with(['user', 'lesson', 'replies']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]); // Kita hanya pakai Table Actions
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Siswa')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (LessonComment $record) => $record->created_at->diffForHumans()),

                Tables\Columns\TextColumn::make('lesson.title')
                    ->label('Materi')
                    ->limit(30)
                    ->color('gray'),

                Tables\Columns\TextColumn::make('body')
                    ->label('Pertanyaan')
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\TextColumn::make('replies_count')
                    ->counts('replies')
                    ->label('Balasan')
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'success' : 'danger'),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                // ACTION: REPLY (Balas Pertanyaan)
                Tables\Actions\Action::make('reply')
                    ->label('Balas')
                    ->icon('heroicon-m-arrow-uturn-left')
                    ->modalHeading('Balas Pertanyaan Siswa')
                    ->form([
                        Forms\Components\Placeholder::make('question')
                            ->label('Pertanyaan Siswa')
                            ->content(fn ($record) => $record->body),
                        
                        Forms\Components\Textarea::make('reply_body')
                            ->label('Jawaban Anda')
                            ->required()
                            ->rows(3),
                        
                        Forms\Components\Toggle::make('pin_reply')
                            ->label('Pin Jawaban Ini?')
                            ->helperText('Jawaban akan muncul paling atas dengan highlight.')
                    ])
                    ->action(function (LessonComment $record, array $data) {
                        // Simpan Balasan
                        LessonComment::create([
                            'merchant_id' => $record->merchant_id,
                            'lesson_id' => $record->lesson_id,
                            'parent_id' => $record->id,
                            'user_id' => null, // Null = Merchant
                            'body' => $data['reply_body'],
                            'is_merchant_reply' => true,
                            'is_pinned' => $data['pin_reply'],
                        ]);

                        Notification::make()->title('Balasan terkirim')->success()->send();
                    }),

                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessonComments::route('/'),
        ];
    }
}