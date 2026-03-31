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
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MemberInviteResource extends Resource
{
    protected static ?string $model = MemberInvite::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';
    protected static ?string $navigationGroup = 'Members';
    protected static ?string $navigationLabel = 'Invites';
    protected static ?int $navigationSort = 10;

    /**
     * Resolve merchant_id secara robust (Livewire / Filament kadang context-nya tidak kebawa).
     */
    public static function resolveMerchantId(): int
    {
        $id = (int) (MerchantContext::id() ?? 0);
        if ($id > 0) return $id;

        $user = auth()->user();
        if ($user) {
            if (isset($user->merchant_id) && (int) $user->merchant_id > 0) {
                return (int) $user->merchant_id;
            }

            // kalau ada relasi merchant
            if (method_exists($user, 'merchant') && $user->merchant) {
                return (int) $user->merchant->id;
            }

            // kalau ada relasi merchants()
            if (method_exists($user, 'merchants')) {
                $m = $user->merchants()->first();
                if ($m) return (int) $m->id;
            }
        }

        $sid = (int) (session('merchant_id') ?? 0);
        if ($sid > 0) return $sid;

        return 0;
    }

    public static function getEloquentQuery(): EloquentBuilder
    {
        $merchantId = static::resolveMerchantId();

        // Kalau merchant context kosong, jangan error/abort.
        // Kembalikan empty query biar aman (tidak bocor data).
        if ($merchantId <= 0) {
            return parent::getEloquentQuery()->whereRaw('1=0');
        }

        return parent::getEloquentQuery()->where('merchant_id', $merchantId);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            // Hidden, tapi harus tetap dehydrated
            Forms\Components\Hidden::make('merchant_id')->dehydrated(true),

            Forms\Components\TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->dehydrateStateUsing(fn ($state) => strtolower(trim((string) $state))),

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

            Forms\Components\Hidden::make('token')->dehydrated(true),
            Forms\Components\Hidden::make('requested_at')->dehydrated(true),
            Forms\Components\Hidden::make('created_by_user_id')->dehydrated(true),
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

                        Mail::to($record->email)->send(new MemberInviteIssuedMail($record));

                        Notification::make()->title('Invite approved & email sent')->success()->send();
                    }),

                Tables\Actions\Action::make('resend')
                    ->label('Resend Email')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (MemberInvite $record) => $record->status === 'issued')
                    ->action(function (MemberInvite $record) {
                        Mail::to($record->email)->send(new MemberInviteIssuedMail($record));
                        Notification::make()->title('Invite email resent')->success()->send();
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
