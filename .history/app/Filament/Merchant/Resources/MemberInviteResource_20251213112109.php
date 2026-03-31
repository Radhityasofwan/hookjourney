<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\MemberInviteResource\Pages;
use App\Mail\MemberInviteIssuedMail;
use App\Models\MemberInvite;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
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

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery()
            ->where('merchant_id', MerchantContext::id());
    }

    public static function form(Form $form): Form
    {
        $merchantId = MerchantContext::id();

        return $form->schema([
            // Pastikan merchant_id selalu tersimpan (tanpa ditampilkan)
            Forms\Components\Hidden::make('merchant_id')
                ->default(fn () => $merchantId)
                ->dehydrated(true)
                ->required(),

            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->dehydrateStateUsing(fn ($state) => strtolower(trim((string) $state)))
                // FIX: jangan type-hint Builder Eloquent di closure Rule::where()
                ->rules([
                    fn (?MemberInvite $record) => Rule::unique('member_invites', 'email')
                        ->where(function ($q) use ($merchantId) {
                            $q->where('merchant_id', $merchantId);
                        })
                        ->ignore($record?->id),
                ])
                ->disabledOn('edit'),

            Forms\Components\Select::make('role')
                ->label('Role')
                ->required()
                ->options([
                    'student' => 'Student',
                    'admin' => 'Admin',
                    'instructor' => 'Instructor',
                ])
                ->default('student'),

            Forms\Components\Select::make('status')
                ->label('Status')
                ->required()
                ->options([
                    'pending_request' => 'Pending Request',
                    'issued' => 'Issued',
                    'accepted' => 'Accepted',
                    'revoked' => 'Revoked',
                ])
                ->default('pending_request'),

            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expires At')
                ->required()
                ->seconds(false)
                ->default(fn () => now()->addDays(7)),

            Forms\Components\Textarea::make('note')
                ->label('Note')
                ->rows(3)
                ->maxLength(255),

            // token wajib ada untuk bikin link (hidden)
            Forms\Components\Hidden::make('token')
                ->default(fn () => Str::random(48))
                ->dehydrated(true)
                ->required(),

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
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('role')->badge(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('requested_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('approved_at')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime()->sortable(),

                // Link siap copy (lebih stabil daripada action + clipboard JS)
                Tables\Columns\TextColumn::make('invite_link')
                    ->label('Invite Link')
                    ->state(fn (MemberInvite $record) => url('/' . $record->merchant->slug . '/invite/' . $record->token))
                    ->copyable()
                    ->copyMessage('Copied!')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve & Send Email')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (MemberInvite $record) => $record->status === 'pending_request')
                    ->requiresConfirmation()
                    ->action(function (MemberInvite $record) {
                        $record->token = $record->token ?: Str::random(48);
                        $record->status = 'issued';
                        $record->approved_at = now();
                        $record->approved_by_user_id = auth()->id();
                        $record->expires_at = $record->expires_at ?: now()->addDays(7);
                        $record->save();

                        // kirim email invite (sync). Kalau mau super aman, bisa queue.
                        Mail::to($record->email)->send(new MemberInviteIssuedMail($record));

                        Notification::make()
                            ->title('Invite approved & email sent')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('resend')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (MemberInvite $record) => $record->status === 'issued')
                    ->action(function (MemberInvite $record) {
                        Mail::to($record->email)->send(new MemberInviteIssuedMail($record));

                        Notification::make()
                            ->title('Invite email resent')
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
