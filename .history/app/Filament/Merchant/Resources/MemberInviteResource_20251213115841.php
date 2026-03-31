<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MemberInviteResource\Pages;
use App\Models\MemberInvite;
use App\Models\Merchant;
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

    /**
     * IMPORTANT:
     * Filter data per-merchant.
     * Jika merchant context belum ada, kembalikan query kosong (biar navigation tidak hilang).
     */
    public static function getEloquentQuery(): Builder
    {
        $merchantId = MerchantContext::id();

        return parent::getEloquentQuery()
            ->when(
                $merchantId,
                fn (Builder $q) => $q->where('merchant_id', $merchantId),
                fn (Builder $q) => $q->whereRaw('1=0')
            );
    }

    /**
     * JANGAN bergantung MerchantContext di canViewAny/canCreate,
     * karena saat sidebar build navigation, context kadang belum siap -> menu bisa hilang.
     */
    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canCreate(): bool
    {
        return auth()->check();
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->check()
            && (int) $record->merchant_id === (int) MerchantContext::id();
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->check()
            && (int) $record->merchant_id === (int) MerchantContext::id();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            /**
             * FIX STUCK CREATE:
             * merchant_id wajib terisi, tapi kalau required error di hidden field sering bikin UI "stuck".
             * Jadi kita pastikan state selalu diset saat hydrate + default.
             */
            Forms\Components\Hidden::make('merchant_id')
                ->default(fn () => MerchantContext::id())
                ->afterStateHydrated(function (Forms\Components\Hidden $component, $state): void {
                    if (blank($state)) {
                        $component->state(MerchantContext::id());
                    }
                })
                ->dehydrated(true),

            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                // unique email per merchant (AMAN: tidak pakai closure Builder type-hint)
                ->unique(
                    table: MemberInvite::class,
                    column: 'email',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule) => $rule->where('merchant_id', MerchantContext::id())
                )
                ->disabledOn('edit'),

            Forms\Components\Select::make('role')
                ->label('Role')
                ->options([
                    'student' => 'Student',
                    'admin' => 'Admin',
                    'instructor' => 'Instructor',
                ])
                ->default('student')
                ->required(),

            Forms\Components\Select::make('status')
                ->options([
                    'pending_request' => 'Pending Request',
                    'issued' => 'Issued',
                    'accepted' => 'Accepted',
                    'revoked' => 'Revoked',
                ])
                ->default('issued')
                ->required(),

            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expires At')
                ->seconds(false)
                ->native(false)
                ->default(now()->addDays(7))
                ->required(),

            Forms\Components\Textarea::make('note')
                ->maxLength(255)
                ->rows(3),

            Forms\Components\Hidden::make('token')
                ->default(fn () => Str::random(48))
                ->dehydrated(true),

            Forms\Components\Hidden::make('requested_at')
                ->default(fn () => now())
                ->dehydrated(true),

            Forms\Components\Hidden::make('created_by_user_id')
                ->default(fn () => auth()->id())
                ->dehydrated(true),
        ])
        ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('role')->badge(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('requested_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('approved_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                /**
                 * Approve request -> issued + rotate token + send email
                 */
                Tables\Actions\Action::make('approve_send')
                    ->label('Approve & Send Email')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (MemberInvite $record) => $record->status === 'pending_request')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        self::issueInviteAndSendEmail($record, rotateToken: true, allowReinvite: false);
                    }),

                /**
                 * Resend email:
                 * - issued: rotate token (link fresh)
                 * - accepted: re-invite => reset accepted/used + rotate token
                 */
                Tables\Actions\Action::make('resend_email')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (MemberInvite $record) => in_array($record->status, ['issued', 'accepted'], true))
                    ->requiresConfirmation()
                    ->modalHeading(fn (MemberInvite $record) => $record->status === 'accepted'
                        ? 'Re-invite member?'
                        : 'Resend invite email?')
                    ->modalDescription(fn (MemberInvite $record) => $record->status === 'accepted'
                        ? 'Invite ini sudah pernah digunakan. Sistem akan buat token baru dan reset status penggunaan agar link bisa dipakai lagi.'
                        : 'Email invite akan dikirim ulang dengan token baru.')
                    ->action(function (MemberInvite $record) {
                        $allowReinvite = ($record->status === 'accepted');
                        self::issueInviteAndSendEmail($record, rotateToken: true, allowReinvite: $allowReinvite);
                    }),

                /**
                 * Copy link
                 */
                Tables\Actions\Action::make('copy_link')
                    ->label('Copy Invite Link')
                    ->icon('heroicon-o-link')
                    ->visible(fn (MemberInvite $record) => in_array($record->status, ['issued', 'accepted'], true))
                    ->action(fn () => null)
                    ->extraAttributes(fn (MemberInvite $record) => [
                        'x-on:click' => 'navigator.clipboard.writeText('
                            . json_encode(self::inviteUrl($record))
                            . '); $tooltip("Copied!")',
                    ]),

                Tables\Actions\EditAction::make(),

                /**
                 * Tombol Hapus (row action)
                 */
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Build invite URL (pastikan slug benar walau relation tidak diload).
     */
    protected static function inviteUrl(MemberInvite $record): string
    {
        $merchant = $record->merchant;

        if (! $merchant) {
            $merchant = Merchant::query()->select(['id', 'slug', 'name'])->find($record->merchant_id);
        }

        $slug = $merchant?->slug ?? 'merchant';

        return url("/{$slug}/invite/{$record->token}");
    }

    /**
     * Issue + send email
     *
     * rotateToken:
     * - true => token selalu diganti (resend konsisten, link selalu fresh)
     *
     * allowReinvite:
     * - jika status accepted dan true => reset accepted/used, status jadi issued, link valid lagi
     */
    protected static function issueInviteAndSendEmail(MemberInvite $record, bool $rotateToken = true, bool $allowReinvite = false): void
    {
        $merchantId = MerchantContext::id();

        if (! $merchantId) {
            Notification::make()->title('Merchant context not found')->danger()->send();
            return;
        }

        if ((int) $record->merchant_id !== (int) $merchantId) {
            Notification::make()->title('Invalid merchant context')->danger()->send();
            return;
        }

        if ($record->status === 'revoked') {
            Notification::make()->title('Invite revoked')->danger()->send();
            return;
        }

        if ($record->status === 'accepted' && ! $allowReinvite) {
            Notification::make()->title('Invite already accepted')->warning()->send();
            return;
        }

        $now = now();

        // Re-invite accepted: reset agar endpoint /invite/{token} tidak 410 lagi
        if ($allowReinvite) {
            $record->accepted_at = null;

            if (Schema::hasColumn('member_invites', 'used_at')) {
                $record->used_at = null;
            }

            // kalau ada kolom status accepted sebelumnya, kita buat issued lagi
            $record->status = 'issued';
        }

        $record->forceFill([
            'status' => 'issued',
            'approved_at' => $now,
            'approved_by_user_id' => auth()->id(),
            'expires_at' => $record->expires_at ?: $now->copy()->addDays(7),
        ]);

        if ($rotateToken) {
            $record->token = Str::random(48);
        }

        $record->save();

        $merchant = $record->merchant;
        if (! $merchant) {
            $merchant = Merchant::query()->select(['id', 'slug', 'name'])->find($record->merchant_id);
        }

        $merchantName = $merchant?->name ?? $merchant?->slug ?? 'Merchant';
        $inviteLink = self::inviteUrl($record);
        $expiresText = optional($record->expires_at)
            ->timezone(config('app.timezone'))
            ->format('d M Y H:i');

        try {
            Mail::raw(
                "Halo,\n\nKamu mendapat undangan untuk bergabung di {$merchantName}.\n\nLink Invite:\n{$inviteLink}\n\nLink ini berlaku sampai: {$expiresText}\n\nTerima kasih.",
                function ($m) use ($record, $merchantName) {
                    $m->to($record->email)
                      ->subject("Undangan Bergabung - {$merchantName}");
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
            'edit' => Pages\EditMemberInvites::route('/{record}/edit'),
        ];
    }
}
