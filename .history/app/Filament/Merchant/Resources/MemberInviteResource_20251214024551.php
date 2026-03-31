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

        $q = parent::getEloquentQuery()
            ->where('member_invites.merchant_id', $merchantId);

        // ✅ hanya join jika kolom package_id ada
        if (Schema::hasColumn('member_invites', 'package_id')) {
            $q->leftJoin('packages', 'packages.id', '=', 'member_invites.package_id')
              ->select([
                  'member_invites.*',
                  'packages.name as package_name',
              ]);

            // extra safety: kalau packages punya merchant_id, scope juga
            if (Schema::hasColumn('packages', 'merchant_id')) {
                $q->where(function ($w) use ($merchantId) {
                    $w->whereNull('member_invites.package_id')
                      ->orWhere('packages.merchant_id', $merchantId);
                });
            }
        } else {
            // fallback select standar biar tidak error
            $q->select('member_invites.*');
        }

        return $q;
    }

    public static function form(Form $form): Form
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);
        $hasPackageId = Schema::hasColumn('member_invites', 'package_id');

        $schema = [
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
        ];

        // ✅ field paket hanya muncul jika kolom ada
        if ($hasPackageId) {
            $schema[] = Forms\Components\Select::make('package_id')
                ->label('Paket')
                ->required()
                ->searchable()
                ->preload()
                ->options(fn () => self::packageOptionsForMerchant($merchantId))
                ->helperText('Paket menentukan fitur member saat aktivasi.');
        } else {
            $schema[] = Forms\Components\Placeholder::make('package_hint')
                ->label('Paket')
                ->content('Kolom package_id belum ada di member_invites. Jalankan migration add_package_id_to_member_invites_table.')
                ->helperText('Jalankan: php artisan migrate');
        }

        $schema = array_merge($schema, [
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
        ]);

        return $form->schema($schema)->columns(2);
    }

    public static function table(Table $table): Table
    {
        $merchantId = (int) (MerchantContext::id() ?? 0);
        $hasPackageId = Schema::hasColumn('member_invites', 'package_id');

        $columns = [
            Tables\Columns\TextColumn::make('email')
                ->label('Email')
                ->searchable()
                ->copyable()
                ->copyMessage('Copied')
                ->copyMessageDuration(1500),
        ];

        if ($hasPackageId) {
            $columns[] = Tables\Columns\TextColumn::make('package_name')
                ->label('Paket')
                ->sortable(query: function (Builder $query, string $direction) {
                    $query->orderBy('package_name', $direction);
                })
                ->searchable(query: function (Builder $query, string $search) {
                    $query->where('packages.name', 'like', "%{$search}%");
                })
                ->placeholder('-');
        }

        $columns = array_merge($columns, [
            Tables\Columns\TextColumn::make('status')
                ->badge()
                ->label('Status')
                ->sortable(),

            Tables\Columns\TextColumn::make('expires_at')
                ->label('Expires')
                ->dateTime('Y-m-d H:i')
                ->sortable(),

            Tables\Columns\TextColumn::make('updated_at')
                ->label('Updated')
                ->since()
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ]);

        $filters = [
            Tables\Filters\SelectFilter::make('status')
                ->label('Status')
                ->options([
                    'pending_request' => 'pending_request',
                    'issued' => 'issued',
                    'accepted' => 'accepted',
                    'rejected' => 'rejected',
                    'revoked' => 'revoked',
                ]),
        ];

        if ($hasPackageId) {
            $filters[] = Tables\Filters\SelectFilter::make('package_id')
                ->label('Paket')
                ->options(fn () => self::packageOptionsForMerchant($merchantId));
        }

        return $table
            ->defaultSort('member_invites.created_at', 'desc')
            ->columns($columns)
            ->filters($filters)
            ->actions([
                Tables\Actions\Action::make('resend_email')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('warning')
                    ->visible(fn (MemberInvite $record) => in_array(($record->status ?? ''), ['issued', 'accepted'], true))
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) use ($hasPackageId) {
                        if ($hasPackageId && empty($record->package_id)) {
                            Notification::make()
                                ->title('Paket belum dipilih')
                                ->body('Pilih paket dulu di Edit, agar fitur member bisa di-assign otomatis saat aktivasi.')
                                ->warning()
                                ->send();
                            return;
                        }

                        self::issueInviteAndSendEmail($record, rotateToken: true, allowReinvite: (($record->status ?? null) === 'accepted'));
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
