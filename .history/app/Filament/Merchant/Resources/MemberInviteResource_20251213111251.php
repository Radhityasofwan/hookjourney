<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MemberInviteResource\Pages;
use App\Models\MemberInvite;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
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

    public static function getEloquentQuery(): EloquentBuilder
    {
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    public static function form(Form $form): Form
    {
        $merchantId = MerchantContext::id();

        return $form->schema([
            // selalu set merchant_id agar tidak NULL ketika create via Filament
            Forms\Components\Hidden::make('merchant_id')
                ->default($merchantId)
                ->dehydrated(true)
                ->required(),

            Forms\Components\TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(255)
                ->disabledOn('edit')
                ->rule(function (?MemberInvite $record) use ($merchantId) {
                    // unique email per merchant (FIX: tanpa type-hint Builder)
                    $rule = Rule::unique('member_invites', 'email')
                        ->where('merchant_id', $merchantId);

                    if ($record?->id) {
                        $rule->ignore($record->id);
                    }

                    return $rule;
                }),

            Forms\Components\Select::make('role')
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
                ->default('pending_request')
                ->required(),

            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expires At')
                ->default(now()->addDays(7))
                ->required(),

            Forms\Components\Textarea::make('note')
                ->maxLength(255)
                ->rows(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('role')->badge(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('requested_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('approved_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve & Send')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (MemberInvite $record) => $record->status === 'pending_request')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        // pastikan expiry ada
                        $expiresAt = $record->expires_at ?? now()->addDays(7);

                        $record->forceFill([
                            'token' => Str::random(48),
                            'status' => 'issued',
                            'approved_at' => now(),
                            'approved_by_user_id' => auth()->id(),
                            'expires_at' => $expiresAt,
                        ])->save();

                        $slug = $record->merchant?->slug;
                        $link = $slug
                            ? url("/{$slug}/invite/{$record->token}")
                            : url("/invite/{$record->token}");

                        Mail::raw(
                            "Halo,\n\nInvite kamu sudah disetujui.\nKlik link ini untuk join:\n{$link}\n\nBerlaku sampai: {$record->expires_at}\n",
                            function ($m) use ($record) {
                                $m->to($record->email)->subject('Invite Access');
                            }
                        );
                    }),

                Tables\Actions\Action::make('resend')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (MemberInvite $record) => $record->status === 'issued')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        $slug = $record->merchant?->slug;
                        $link = $slug
                            ? url("/{$slug}/invite/{$record->token}")
                            : url("/invite/{$record->token}");

                        Mail::raw(
                            "Halo,\n\nIni link invite kamu:\n{$link}\n\nBerlaku sampai: {$record->expires_at}\n",
                            function ($m) use ($record) {
                                $m->to($record->email)->subject('Invite Link (Resend)');
                            }
                        );
                    }),

                Tables\Actions\Action::make('copy_link')
                    ->label('Copy Invite Link')
                    ->icon('heroicon-o-link')
                    ->visible(fn (MemberInvite $record) => in_array($record->status, ['issued', 'accepted'], true))
                    ->action(fn () => null)
                    ->extraAttributes(function (MemberInvite $record) {
                        $slug = $record->merchant?->slug;
                        $link = $slug
                            ? url("/{$slug}/invite/{$record->token}")
                            : url("/invite/{$record->token}");

                        return [
                            'x-on:click' => 'navigator.clipboard.writeText("'.$link.'"); $tooltip("Copied!")',
                        ];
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
