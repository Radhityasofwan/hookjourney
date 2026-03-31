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
use Filament\Forms\Components\Actions\Action as FormAction;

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
                // ACTION: KELOLA BALASAN (Edit, Delete, Reply, Pin)
                Tables\Actions\EditAction::make('manage')
                    ->label('Kelola Balasan')
                    ->icon('heroicon-m-chat-bubble-left-ellipsis')
                    ->modalHeading('Diskusi & Balasan')
                    ->modalWidth('4xl')
                    ->form([
                        // Tampilkan Pertanyaan Siswa (Read-only)
                        Forms\Components\Placeholder::make('student_question')
                            ->label('Pertanyaan Siswa')
                            ->content(fn ($record) => $record->body)
                            ->columnSpanFull()
                            ->extraAttributes(['class' => 'bg-gray-50 p-4 rounded-lg border border-gray-200']),
                        
                        // Repeater untuk Balasan (Reply Thread)
                        Forms\Components\Repeater::make('replies')
                            ->relationship('replies')
                            ->label('Percakapan')
                            ->reorderable(false) // Disable reorder karena chat harus kronologis
                            ->schema([
                                // Tampilan Body
                                Forms\Components\Textarea::make('body')
                                    ->label(fn ($record) => $record && !$record->is_merchant_reply ? 'Balasan Siswa' : 'Balasan Anda')
                                    ->rows(2)
                                    ->required()
                                    // Disable edit jika ini komentar siswa
                                    ->disabled(fn ($record) => $record && !$record->is_merchant_reply)
                                    ->columnSpan(3),
                                
                                Forms\Components\Group::make([
                                    // Toggle Pin hanya untuk balasan merchant
                                    Forms\Components\Toggle::make('is_pinned')
                                        ->label('Pin')
                                        ->visible(fn ($record) => !$record || $record->is_merchant_reply),
                                    
                                    // Info Pengirim jika siswa
                                    Forms\Components\Placeholder::make('sender_info')
                                        ->label('Oleh')
                                        ->content(fn ($record) => $record->user->name ?? 'Siswa')
                                        ->visible(fn ($record) => $record && !$record->is_merchant_reply),
                                ])->columnSpan(1),
                            ])
                            ->columns(4)
                            ->addActionLabel('Balas Pertanyaan')
                            // Nonaktifkan tombol hapus untuk komentar siswa (history chat aman)
                            ->deleteAction(
                                fn (FormAction $action) => $action->visible(fn ($record) => !$record || $record->is_merchant_reply)
                            )
                            // [FIX PENTING] Mutate Data untuk mencegah error "property on string"
                            ->mutateRelationshipDataBeforeCreateUsing(function (array $data, $livewire) {
                                // Ambil record Parent
                                $parentComment = $livewire->mountedTableActionRecord;
                                
                                // Jika yang didapat adalah ID (string/int), cari Model aslinya
                                if (! $parentComment instanceof LessonComment) {
                                    $parentComment = LessonComment::find($parentComment);
                                }
                                
                                if ($parentComment) {
                                    $data['merchant_id'] = $parentComment->merchant_id;
                                    $data['lesson_id'] = $parentComment->lesson_id;
                                    $data['is_merchant_reply'] = true; // Tandai ini balasan merchant
                                    $data['user_id'] = null; // Null artinya Merchant
                                }
                                
                                return $data;
                            }),
                    ]),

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