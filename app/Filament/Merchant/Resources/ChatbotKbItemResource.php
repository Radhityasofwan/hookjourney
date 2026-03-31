<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\ChatbotKbItemResource\Pages;
use App\Models\ChatbotKbItem;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ChatbotKbItemResource extends Resource
{
    protected static ?string $model = ChatbotKbItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationGroup = 'AI Assistant';
    protected static ?string $navigationLabel = 'Knowledge Base';

    public static function isFeatureEnabled(): bool
    {
        $merchantId = MerchantContext::id();
        if (!$merchantId) return false;

        return Merchant::find($merchantId)?->featureEnabled('ai_assistant_admin') ?? false;
    }

    // ✅ Menu tetap muncul kalau merchant context ada (meski terkunci)
    public static function shouldRegisterNavigation(): bool
    {
        return (bool) MerchantContext::id();
    }

    public static function getNavigationLabel(): string
    {
        return static::isFeatureEnabled()
            ? 'Knowledge Base'
            : 'Knowledge Base 🔒';
    }

    public static function getNavigationBadge(): ?string
    {
        return static::isFeatureEnabled() ? null : 'Upgrade';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::isFeatureEnabled() ? null : 'warning';
    }

    // Filter hanya item milik merchant
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Knowledge Base')
                    ->description('Data ini digunakan Chatbot untuk menjawab pertanyaan siswa secara otomatis.')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->label('Pertanyaan Kunci/Topik'),

                        Forms\Components\Repeater::make('answer_variations')
                            ->label('Variasi Jawaban')
                            ->required()
                            ->schema([
                                Forms\Components\Textarea::make('answer')
                                    ->label('Versi Jawaban')
                                    ->required()
                                    ->rows(3),
                            ])
                            ->defaultItems(1)
                            ->columnSpanFull(),

                        Forms\Components\Hidden::make('merchant_id')
                            ->default(MerchantContext::id()),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->limit(40),

                Tables\Columns\TextColumn::make('answer_variations')
                    ->label('Jml Variasi')
                    ->getStateUsing(fn ($record) => is_array($record->answer_variations) ? count($record->answer_variations) : 0)
                    ->badge()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListChatbotKbItems::route('/'),
            'create' => Pages\CreateChatbotKbItem::route('/create'),
            'edit' => Pages\EditChatbotKbItem::route('/{record}/edit'),
        ];
    }
}
