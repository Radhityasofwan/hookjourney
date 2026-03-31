<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MemberInviteResource\Pages;
use App\Models\MemberInvite;
use App\Models\Merchant;
use App\Models\Package;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class MemberInviteResource extends Resource
{
    protected static ?string $model = MemberInvite::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationGroup = 'Members';
    protected static ?string $navigationLabel = 'Invites';
    protected static ?int $navigationSort = 10;

    public static function canViewAny(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canCreate(): bool
    {
        return auth()->check() && (int) (MerchantContext::id() ?? 0) > 0;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->check()
            && (int) ($record->merchant_id ?? 0) === (int) (MerchantContext::id() ?? 0);
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->check()
            && (int) ($record->merchant_id ?? 0) === (int) (MerchantContext::id() ?? 0);
    }

    public static function getEloquentQuery(): Builder
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        // NOTE:
        // Jangan eager load "package" supaya tidak 500 jika model MemberInvite belum punya relation package()
        // Kita join packages untuk tampil nama paket di table.
        $q = parent::getEloquentQuery()
            ->where('member_invites.merchant_id', $merchantId)
            ->leftJoin('packages', 'packages.id', '=', 'member_invites.package_id')
            ->select([
                'member_invites.*',
                'packages.name as package_name',
            ]);

        // Kalau packages punya merchant_id, amankan scoping (biar gak kebaca paket merchant lain)
        if (Schema::hasColumn('packages', 'merchant_id')) {
            $q->where(function ($w) use ($merchantId) {
                $w->whereNull('member_invites.package_id')
                  ->orWhere('packages.merchant_id', $merchantId);
            });
        }

        return $q;
    }

    public static function form(Form $form): Form
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        return $form->schema([
            Forms\Components\Hidden::make('merchant_id')
                ->default($merchantId)
                ->required()
                ->dehydrated(true),

            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->unique(
                    table: MemberInvite::class,
                    column: 'email',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule) => $rule->where('merchant_id', $merchantId),
                )
                ->disabledOn('edit'),

            Forms\Components\Select::make('package_id')
                ->label('Paket')
                ->required()
                ->searchable()
                ->preload()
                ->options(fn () => self::packageOptionsForMerchant($merchantId))
                ->helperText('Paket menentukan fitur member saat aktivasi.'),

            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Berlaku sampai')
                ->seconds(false)
                ->native(false)
                ->default(now()->addDays(7))
                ->required(),

            Forms\Components\Textarea::make('note')
                ->label('Catatan (opsional)')
                ->maxLength(255)
                ->rows(3),

            // forced fields (server-side lock)
            Forms\Components\Hidden::make('role')
                ->default('student')
                ->required()
                ->dehydrated(true),

            Forms\Components\Hidden::make('status')
                ->default('issued')
                ->required()
                ->dehydrated(true),

            Forms\Components\Hidden::make('token')
                ->default(fn () => Str::random(48))
                ->required()
                ->dehydrated(true),

            Forms\Components\Hidden::make('requested_at')
                ->default(fn () => now())
                ->dehydrated(true),

            Forms\Components\Hidden::make('created_by_user_id')
                ->default(fn () => auth()->id())
                ->dehydrated(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);

        return $table
            ->defaultSort('member_invites.created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Copied')
                    ->copyMessageDuration(1500),

                // gunakan alias hasil join, bukan relation
                Tables\Columns\TextColumn::make('package_name')
                    ->label('Paket')
                    ->sortable(query: function (Builder $query, string $direction) {
                        $query->orderBy('package_name', $direction);
                    })
                    ->searchable(query: function (Builder $query, string $search) {
                        $query->where('packages.name', 'like', "%{$search}%");
                    })
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->label('Status')
                    ->sortable(),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('approved_at')
                    ->label('Approved')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('accepted_at')
                    ->label('Accepted')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending_request' => 'pending_request',
                        'issued' => 'issued',
                        'accepted' => 'accepted',
                        'rejected' => 'rejected',
                        'revoked' => 'revoked',
                    ]),

                Tables\Filters\SelectFilter::make('package_id')
                    ->label('Paket')
                    ->options(fn () => self::packageOptionsForMerchant($merchantId)),
            ])
            ->actions([
                Tables\Actions\Action::make('approve_send')
                    ->label('Approve & Send')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (MemberInvite $record) => ($record->status ?? null) === 'pending_request')
                    ->requiresConfirmation()
                    ->modalHeading('Approve request & send invite?')
                    ->modalDescription('Status akan jadi issued, token di-rotate, lalu email invite dikirim.')
                    ->action(function (MemberInvite $record) {
                        if (empty($record->package_id)) {
                            Notification::make()
                                ->title('Paket belum dipilih')
                                ->body('Pilih paket dulu di Edit, agar fitur member bisa di-assign otomatis saat aktivasi.')
                                ->warning()
                                ->send();
                            return;
                        }

                        self::issueInviteAndSendEmail($record, rotateToken: true, allowReinvite: false);
                    }),

                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (MemberInvite $record) => ($record->status ?? null) === 'pending_request')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        if ((int) $record->merchant_id !== (int) (MerchantContext::id() ?? 0)) {
                            Notification::make()->title('Invalid merchant context')->danger()->send();
                            return;
                        }

                        $record->forceFill([
                            'status' => 'rejected',
                            'approved_at' => null,
                            'approved_by_user_id' => null,
                        ])->save();

                        Notification::make()->title('Request rejected')->success()->send();
                    }),

                Tables\Actions\Action::make('resend_email')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (MemberInvite $record) => in_array(($record->status ?? ''), ['issued', 'accepted'], true))
                    ->requiresConfirmation()
                    ->modalHeading(fn (MemberInvite $record) => ($record->status ?? null) === 'accepted'
                        ? 'Re-invite member?'
                        : 'Resend invite email?')
                    ->modalDescription(fn (MemberInvite $record) => ($record->status ?? null) === 'accepted'
                        ? 'Invite sudah pernah digunakan. Ini akan membuat token baru supaya link bisa dipakai lagi.'
                        : 'Email invite akan dikirim ulang dengan token baru.')
                    ->action(function (MemberInvite $record) {
                        if (empty($record->package_id)) {
                            Notification::make()
                                ->title('Paket belum dipilih')
                                ->body('Pilih paket dulu di Edit, agar fitur member bisa di-assign otomatis saat aktivasi.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $allowReinvite = (($record->status ?? null) === 'accepted');
                        self::issueInviteAndSendEmail($record, rotateToken: true, allowReinvite: $allowReinvite);
                    }),

                Tables\Actions\Action::make('copy_link')
                    ->label('Copy Invite Link')
                    ->icon('heroicon-o-link')
                    ->visible(fn (MemberInvite $record) => in_array(($record->status ?? ''), ['issued', 'accepted'], true) && !empty($record->token))
                    ->action(fn () => null)
                    ->extraAttributes(fn (MemberInvite $record) => [
                        'x-on:click' => 'navigator.clipboard.writeText('
                            . json_encode(self::inviteUrl($record))
                            . '); $tooltip("Copied!")',
                    ]),

                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make()->requiresConfirmation(),
            ]);
    }

    protected static function packageOptionsForMerchant(int $merchantId): array
    {
        $q = Package::query()->orderBy('name');

        if (Schema::hasColumn('packages', 'merchant_id')) {
            $q->where('merchant_id', $merchantId);
        }

        if (Schema::hasColumn('packages', 'status')) {
            $q->where('status', 'active');
        }

        // fallback kalau name belum ada: pakai id
        if (! Schema::hasColumn('packages', 'name')) {
            return $q->pluck('id', 'id')->all();
        }

        return $q->pluck('name', 'id')->all();
    }

    protected static function inviteUrl(MemberInvite $record): string
    {
        $slug = $record->merchant?->slug;

        if (! $slug) {
            $slug = Merchant::query()->whereKey($record->merchant_id)->value('slug') ?: 'merchant';
        }

        return url("/{$slug}/invite/{$record->token}");
    }

    protected static function issueInviteAndSendEmail(MemberInvite $record, bool $rotateToken = true, bool $allowReinvite = false): void
    {
        if ((int) $record->merchant_id !== (int) (MerchantContext::id() ?? 0)) {
            Notification::make()->title('Invalid merchant context')->danger()->send();
            return;
        }

        if (in_array(($record->status ?? ''), ['rejected', 'revoked'], true)) {
            Notification::make()->title('Invite not available')->danger()->send();
            return;
        }

        $now = now();

        if ($allowReinvite) {
            $record->accepted_at = null;
        }

        $record->forceFill([
            'status' => 'issued',
            'approved_at' => $now,
            'approved_by_user_id' => auth()->id(),
            'expires_at' => $record->expires_at ?? $now->copy()->addDays(7),
            'role' => 'student',
        ]);

        if ($rotateToken) {
            $record->token = Str::random(48);
        }

        $record->save();

        $merchantName = $record->merchant?->name
            ?? Merchant::query()->whereKey($record->merchant_id)->value('name')
            ?? 'Merchant';

        $inviteLink = self::inviteUrl($record);
        $expiresText = optional($record->expires_at)
            ->timezone(config('app.timezone'))
            ->format('d M Y H:i');

        try {
            Mail::raw(
                "Halo,\n\nKamu mendapat undangan untuk bergabung di {$merchantName}.\n\nLink Invite:\n{$inviteLink}\n\nLink ini berlaku sampai: {$expiresText}\n\nTerima kasih.",
                function ($m) use ($record, $merchantName) {
                    $m->to($record->email)->subject("Undangan Bergabung - {$merchantName}");
                }
            );

            Notification::make()
                ->title('Invite email sent')
                ->body("Sent to {$record->email}")
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->title('Failed to send email')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMemberInvites::route('/'),
            'create' => Pages\CreateMemberInvite::route('/create'),
            'edit' => Pages\EditMemberInvite::route('/{record}/edit'),
        ];
    }
}
