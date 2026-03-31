<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MemberInviteResource\Pages;
use App\Models\MemberInvite;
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
     * - Filter data per-merchant
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    /**
     * Fix 403 create/edit bila policy/tenant check kamu butuh merchant context.
     * (Minimal gate: harus login + punya merchant context)
     */
    public static function canViewAny(): bool
    {
        return auth()->check() && (bool) MerchantContext::id();
    }

    public static function canCreate(): bool
    {
        return auth()->check() && (bool) MerchantContext::id();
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
        $merchantId = MerchantContext::id();

        return $form->schema([
            // FIX: merchant_id wajib terisi supaya tidak stuck (hidden error)
            Forms\Components\Hidden::make('merchant_id')
                ->default($merchantId)
                ->required()
                ->dehydrated(true),

            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                // FIX: unique per-merchant, aman tanpa Builder type mismatch
                ->unique(
                    table: MemberInvite::class,
                    column: 'email',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule) => $rule->where('merchant_id', $merchantId),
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
                // kalau admin create invite, umumnya langsung issued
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

            // token boleh ada dari awal (untuk admin-created), tapi akan di-rotate saat approve/resend
            Forms\Components\Hidden::make('token')
                ->default(fn () => Str::random(48))
                ->dehydrated(true),

            Forms\Components\Hidden::make('requested_at')
                ->default(fn () => now())
                ->dehydrated(true),

            Forms\Components\Hidden::make('created_by_user_id')
                ->default(fn () => auth()->id())
                ->dehydrated(true),
        ]);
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
                 * Approve request -> status issued + rotate token + kirim email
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
                 * - Untuk issued: rotate token supaya link fresh (aman, konsisten)
                 * - Untuk accepted: boleh "re-invite" (optional) -> reset accepted/used & rotate token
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
                        ? 'Invite ini sudah pernah digunakan. Resend akan membuat token baru supaya link bisa dipakai lagi.'
                        : 'Email invite akan dikirim ulang dengan token baru.')
                    ->action(function (MemberInvite $record) {
                        $allowReinvite = ($record->status === 'accepted');

                        self::issueInviteAndSendEmail($record, rotateToken: true, allowReinvite: $allowReinvite);
                    }),

                /**
                 * Copy link (client-side clipboard)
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
                 * Tambah tombol Hapus (sesuai request kamu)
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
     * Helper: build invite URL
     */
    protected static function inviteUrl(MemberInvite $record): string
    {
        // Pastikan model punya relation merchant. Kalau tidak ada, ganti jadi ambil slug dari Merchant by ID.
        $slug = $record->merchant?->slug ?? 'merchant';

        return url("/{$slug}/invite/{$record->token}");
    }

    /**
     * Helper: issue + send email
     *
     * rotateToken:
     * - true => token selalu diganti (resend aman & konsisten)
     *
     * allowReinvite:
     * - kalau status accepted dan allowReinvite true => reset accepted/used supaya link valid lagi
     */
    protected static function issueInviteAndSendEmail(MemberInvite $record, bool $rotateToken = true, bool $allowReinvite = false): void
    {
        if ((int) $record->merchant_id !== (int) MerchantContext::id()) {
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

        $record->forceFill([
            'status' => 'issued',
            'approved_at' => $now,
            'approved_by_user_id' => auth()->id(),
            'expires_at' => $record->expires_at ?? $now->copy()->addDays(7),
        ]);

        if ($rotateToken) {
            $record->token = Str::random(48);
        }

        // Kalau re-invite dari accepted: reset supaya endpoint /invite/{token} tidak 410
        if ($allowReinvite) {
            $record->accepted_at = null;
            $record->used_at = null;
        }

        $record->save();

        $merchantName = $record->merchant?->name
            ?? $record->merchant?->slug
            ?? 'Merchant';

        $inviteLink = self::inviteUrl($record);
        $expiresText = optional($record->expires_at)->timezone(config('app.timezone'))->format('d M Y H:i');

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
            'edit' => Pages\EditMemberInvite::route('/{record}/edit'),
        ];
    }
}
