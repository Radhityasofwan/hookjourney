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
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MemberInviteResource extends Resource
{
    protected static ?string $model = MemberInvite::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationGroup = 'Members';
    protected static ?string $navigationLabel = 'Invites';
    protected static ?int $navigationSort = 10;

    private const TOKEN_LENGTH = 48;
    private const DEFAULT_EXPIRE_DAYS = 7;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    public static function form(Form $form): Form
    {
        $merchantId = MerchantContext::id();

        return $form->schema([
            // Required system fields so Filament create doesn't fail
            Forms\Components\Hidden::make('merchant_id')
                ->default($merchantId)
                ->dehydrated(true)
                ->required(),

            Forms\Components\Hidden::make('created_by_user_id')
                ->default(fn () => auth()->id())
                ->dehydrated(true),

            Forms\Components\Hidden::make('requested_at')
                ->default(fn () => now())
                ->dehydrated(true),

            // Main fields
            Forms\Components\TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(255)
                ->rule(function (?MemberInvite $record) use ($merchantId) {
                    return Rule::unique('member_invites', 'email')
                        ->where(fn (Builder $q) => $q->where('merchant_id', $merchantId))
                        ->ignore($record?->id);
                })
                ->disabledOn('edit'),

            Forms\Components\Select::make('role')
                ->options([
                    'student' => 'Student',
                    'admin' => 'Admin',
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
                ->default('pending_request')
                ->required(),

            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expires At')
                ->required()
                ->default(fn () => now()->addDays(self::DEFAULT_EXPIRE_DAYS)),

            Forms\Components\TextInput::make('token')
                ->helperText('Auto-generated. Will be refreshed on Approve/Re-issue.')
                ->maxLength(255)
                ->default(fn () => Str::random(self::TOKEN_LENGTH))
                ->disabled()
                ->dehydrated(true),

            Forms\Components\TextInput::make('note')
                ->maxLength(255)
                ->placeholder('Optional note'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('email')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('role')->badge()->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->sortable(),

                Tables\Columns\TextColumn::make('expires_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('requested_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('approved_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('accepted_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),

                // Nice-to-have: copy invite link
                Tables\Columns\TextColumn::make('invite_link')
                    ->label('Invite Link')
                    ->state(function (MemberInvite $record): string {
                        $slug = $record->merchant?->slug ?? 'merchant';
                        return url("/{$slug}/invite/{$record->token}");
                    })
                    ->copyable()
                    ->copyMessage('Invite link copied')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve & Send')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (MemberInvite $record) => $record->status === 'pending_request')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        // Ensure required fields exist
                        if (blank($record->merchant_id)) {
                            $record->merchant_id = MerchantContext::id();
                        }

                        if (blank($record->expires_at)) {
                            $record->expires_at = now()->addDays(self::DEFAULT_EXPIRE_DAYS);
                        }

                        $record->token = Str::random(self::TOKEN_LENGTH);
                        $record->status = 'issued';
                        $record->approved_at = now();
                        $record->approved_by_user_id = auth()->id();
                        $record->save();

                        $merchantName = $record->merchant?->name ?? ($record->merchant?->slug ?? 'Merchant');
                        $inviteUrl = url("/{$record->merchant->slug}/invite/{$record->token}");

                        // Send email (simple raw email, no Mailable required)
                        Mail::raw(
                            "Hi,\n\nYou are invited to join {$merchantName}.\n\nInvite link:\n{$inviteUrl}\n\nThis link expires at: {$record->expires_at}\n",
                            function ($message) use ($record, $merchantName) {
                                $message->to($record->email)
                                    ->subject("Invite Access - {$merchantName}");
                            }
                        );

                        Notification::make()
                            ->title('Invite approved')
                            ->body("Invite link sent to {$record->email}")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('resend')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (MemberInvite $record) => $record->status === 'issued')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        if (blank($record->expires_at)) {
                            $record->expires_at = now()->addDays(self::DEFAULT_EXPIRE_DAYS);
                            $record->save();
                        }

                        $merchantName = $record->merchant?->name ?? ($record->merchant?->slug ?? 'Merchant');
                        $inviteUrl = url("/{$record->merchant->slug}/invite/{$record->token}");

                        Mail::raw(
                            "Hi,\n\nHere is your invite link for {$merchantName}:\n\n{$inviteUrl}\n\nThis link expires at: {$record->expires_at}\n",
                            function ($message) use ($record, $merchantName) {
                                $message->to($record->email)
                                    ->subject("Invite Link - {$merchantName}");
                            }
                        );

                        Notification::make()
                            ->title('Invite email resent')
                            ->body("Sent to {$record->email}")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (MemberInvite $record) => in_array($record->status, ['pending_request', 'issued'], true))
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        $record->status = 'revoked';
                        $record->save();

                        Notification::make()
                            ->title('Invite revoked')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListMemberInvites::route('/'),
            'create' => Pages\CreateMemberInvite::route('/create'),
            'edit' => Pages\EditMemberInvite::route('/{record}/edit'),
        ];
    }
}
