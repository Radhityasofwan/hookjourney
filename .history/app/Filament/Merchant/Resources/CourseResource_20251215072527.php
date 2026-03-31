<?php

namespace App\Filament\Merchant\Resources;

use App\Filament\Merchant\Resources\CourseResource\Pages;
use App\Filament\Merchant\Resources\CourseResource\RelationManagers;
use App\Models\Course;
use App\Models\Merchant;
use App\Support\MerchantContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationGroup = 'Course';
    protected static ?string $navigationLabel = 'Courses';
    protected static ?int $navigationSort = 1;

    // Gating: Cek apakah merchant punya fitur 'course.access' (Core)
    public static function shouldRegisterNavigation(): bool
    {
        $merchantId = MerchantContext::id();
        return $merchantId && Merchant::find($merchantId)?->featureEnabled('course.access');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Informasi Kursus')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Judul Kursus')
                                    ->required()
                                    ->maxLength(255),

                                Forms\Components\TextInput::make('subtitle')
                                    ->label('Subjudul (Opsional)')
                                    ->maxLength(255),

                                Forms\Components\RichEditor::make('description')
                                    ->label('Deskripsi')
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Media')
                            ->schema([
                                Forms\Components\FileUpload::make('cover_image_path')
                                    ->label('Cover Image')
                                    ->image()
                                    ->directory('courses')
                                    ->maxSize(2048),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Pengaturan')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->options([
                                        'draft' => 'Draft',
                                        'published' => 'Published',
                                    ])
                                    ->required()
                                    ->default('draft'),

                                Forms\Components\TextInput::make('sort_order')
                                    ->numeric()
                                    ->default(0)
                                    ->label('Urutan'),
                            ]),
                        
                        Forms\Components\Placeholder::make('created_at')
                            ->label('Dibuat pada')
                            ->content(fn (?Course $record): string => $record?->created_at?->diffForHumans() ?? '-'),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('cover_image_path')
                    ->label('Cover')
                    ->square(),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->weight('bold')
                    ->description(fn (Course $record) => \Illuminate\Support\Str::limit($record->subtitle, 50)),

                Tables\Columns\TextColumn::make('modules_count')
                    ->counts('modules')
                    ->label('Modules'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'published' => 'success',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('updated_at')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order', 'asc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                    ]),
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

    public static function getRelations(): array
    {
        return [
            // Relation Manager untuk Module & Lesson
            RelationManagers\ModulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }
}