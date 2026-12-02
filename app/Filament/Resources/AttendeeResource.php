<?php

namespace App\Filament\Resources;

use App\Enums\AttendeeType;
use App\Enums\DietaryRequirement;
use App\Enums\Province;
use App\Enums\RegistrationStatus;
use App\Filament\Resources\AttendeeResource\Pages;
use App\Models\Attendee;
use App\Support\AttendeeExport;
use App\Support\BadgeRenderer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class AttendeeResource extends Resource
{
    protected static ?string $model = Attendee::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Events';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'email';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Registration')->schema([
                Forms\Components\Select::make('event_id')
                    ->relationship('event', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('first_name')->required()->maxLength(100),
                Forms\Components\TextInput::make('last_name')->label('Surname')->required()->maxLength(100),
                Forms\Components\TextInput::make('position')->maxLength(150),
                Forms\Components\TextInput::make('company')->label('Company / Organisation')->maxLength(200),

                Forms\Components\Select::make('attendee_type')
                    ->options(AttendeeType::class)
                    ->default(AttendeeType::Delegate)
                    ->required(),


                Forms\Components\Select::make('province')
                    ->options(Province::options()),


                Forms\Components\TextInput::make('email')->email()->required()->maxLength(255),
                Forms\Components\TextInput::make('mobile')->tel()->required()->maxLength(30),

                Forms\Components\Select::make('dietary_requirements')
                    ->options(DietaryRequirement::options()),


                Forms\Components\Select::make('registration_status')
                    ->options(RegistrationStatus::class)
                    ->default(RegistrationStatus::Registered)
                    ->required(),

            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Attendee')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['last_name'])
                    ->description(fn (Attendee $record) => $record->company),

                Tables\Columns\TextColumn::make('event.name')
                    ->label('Event')
                    ->searchable()
                    ->sortable()
                    ->limit(28)
                    ->tooltip(fn (Attendee $record) => $record->event?->name)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('mobile')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('attendee_type')->badge()->label('Type'),
                Tables\Columns\TextColumn::make('province')->label('Province')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('dietary_requirements')->label('Dietary')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('registration_status')->badge()->label('Status'),

                Tables\Columns\TextColumn::make('attendances_count')
                    ->counts('attendances')
                    ->label('Days attended')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('attendances.checked_in_at')
                    ->label('First check-in')
                    ->dateTime('j M H:i')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('registered_at')->dateTime('j M Y H:i')->sortable()->label('Registered'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event_id')
                    ->relationship('event', 'name')
                    ->label('Event')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('registration_status')->options(RegistrationStatus::class),
                Tables\Filters\SelectFilter::make('attendee_type')->options(AttendeeType::class),
                Tables\Filters\SelectFilter::make('province')->options(Province::options()),

                Tables\Filters\TernaryFilter::make('checked_in')
                    ->label('Checked in')
                    ->placeholder('Everyone')
                    ->trueLabel('Attended at least one day')
                    ->falseLabel('Not yet checked in')
                    ->queries(
                        true: fn ($query) => $query->whereHas('attendances'),
                        false: fn ($query) => $query->whereDoesntHave('attendances'),
                        blank: fn ($query) => $query,
                    ),
            ])
            ->headerActions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('export_xlsx')
                        ->label('Excel workbook')
                        ->icon('heroicon-o-table-cells')
                        ->action(fn (Tables\Contracts\HasTable $livewire) => AttendeeExport::xlsx(
                            $livewire->getFilteredTableQuery()->with(['event.days', 'attendances'])->get(),
                            AttendeeExport::filename(null, 'attendees', 'xlsx'),
                        )),

                    Tables\Actions\Action::make('export_csv')
                        ->label('CSV')
                        ->icon('heroicon-o-document-text')
                        ->action(fn (Tables\Contracts\HasTable $livewire) => AttendeeExport::csv(
                            $livewire->getFilteredTableQuery()->with(['event.days', 'attendances'])->get(),
                            AttendeeExport::filename(null, 'attendees', 'csv'),
                        )),

                    Tables\Actions\Action::make('export_everlytic')
                        ->label('Everlytic contact list')
                        ->icon('heroicon-o-envelope')
                        ->action(fn (Tables\Contracts\HasTable $livewire) => AttendeeExport::csv(
                            $livewire->getFilteredTableQuery()->with(['event.days', 'attendances'])->get(),
                            AttendeeExport::filename(null, 'everlytic', 'csv'),
                            AttendeeExport::EVERLYTIC,
                        )),
                ])
                    ->label('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->button()
                    ->color('gray'),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                Tables\Actions\Action::make('badge')
                    ->label('Badge')
                    ->icon('heroicon-o-identification')
                    ->color('gray')
                    ->action(fn (Attendee $record) => response()->streamDownload(
                        fn () => print(BadgeRenderer::pdf($record)),
                        str($record->full_name)->slug()->value().'-badge.pdf',
                        ['Content-Type' => 'application/pdf'],
                    )),

                Tables\Actions\Action::make('contact_card')
                    ->label('Contact card')
                    ->icon('heroicon-o-user-circle')
                    ->color('gray')
                    ->url(fn (Attendee $record) => route('contact-card.show', $record->contact_token))
                    ->openUrlInNewTab(),

                Tables\Actions\EditAction::make(),
                ])->tooltip('Actions'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('badges')
                        ->label('Download badges (PDF)')
                        ->icon('heroicon-o-identification')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => response()->streamDownload(
                            fn () => print(BadgeRenderer::pdf($records->load('event'))),
                            'dfsa-badges-'.now()->format('Y-m-d').'.pdf',
                            ['Content-Type' => 'application/pdf'],
                        )),

                    Tables\Actions\BulkAction::make('export_selected_xlsx')
                        ->label('Export selected to Excel')
                        ->icon('heroicon-o-table-cells')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => AttendeeExport::xlsx(
                            $records->load(['event.days', 'attendances']),
                            AttendeeExport::filename(null, 'attendees', 'xlsx'),
                        )),

                    Tables\Actions\BulkAction::make('export_selected')
                        ->label('Export selected to CSV')
                        ->icon('heroicon-o-document-text')
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => AttendeeExport::csv(
                            $records->load(['event.days', 'attendances']),
                            AttendeeExport::filename(null, 'attendees', 'csv'),
                        )),

                    Tables\Actions\BulkAction::make('mark_attended')
                        ->label('Mark as attended')
                        ->icon('heroicon-o-check-circle')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records->each->update([
                            'registration_status' => RegistrationStatus::Attended,
                        ])),

                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('registered_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttendees::route('/'),
            'create' => Pages\CreateAttendee::route('/create'),
            'edit' => Pages\EditAttendee::route('/{record}/edit'),
        ];
    }
}
