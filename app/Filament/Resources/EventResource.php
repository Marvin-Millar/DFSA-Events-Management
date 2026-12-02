<?php

namespace App\Filament\Resources;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Filament\Resources\EventResource\Pages;
use App\Filament\Resources\EventResource\RelationManagers;
use App\Models\Event;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class EventResource extends Resource
{
    protected static ?string $model = Event::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Events';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    protected static function formatValue(mixed $state): ?string
    {
        return $state instanceof EventFormat ? $state->value : (is_string($state) ? $state : null);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Event')->columnSpanFull()->tabs([

                Forms\Components\Tabs\Tab::make('Details')->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (string $operation, $state, Forms\Set $set) {
                            if ($operation === 'create') {
                                $set('slug', Str::slug($state));
                            }
                        })
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('slug')
                        ->helperText('Used in the public URL: /events/{slug}')
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('tagline')
                        ->label('Tagline')
                        ->helperText('Small green line under the section headings, e.g. "Protect Your Business".')
                        ->maxLength(255),

                    Forms\Components\Select::make('status')
                        ->options(EventStatus::class)
                        ->default(EventStatus::Draft->value)
                        ->required(),


                    Forms\Components\Textarea::make('summary')
                        ->rows(4)
                        ->maxLength(1000)
                        ->helperText('Shown in the "Event Summary" block and in the confirmation email.')
                        ->columnSpanFull(),

                    Forms\Components\Textarea::make('description')
                        ->rows(10)
                        ->helperText('Full description. Leave a blank line between paragraphs.')
                        ->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('Where & when')->schema([
                    Forms\Components\Select::make('format')
                        ->options(EventFormat::class)
                        ->default(EventFormat::InPerson->value)
                        ->required()
                        ->live(),


                    Forms\Components\DatePicker::make('rsvp_closing_date')
                        ->label('RSVP closing date'),


                    Forms\Components\TextInput::make('venue')
                        ->maxLength(255)
                        ->visible(fn (Forms\Get $get) => static::formatValue($get('format')) !== EventFormat::Online->value),

                    Forms\Components\TextInput::make('address')
                        ->maxLength(255)
                        ->visible(fn (Forms\Get $get) => static::formatValue($get('format')) !== EventFormat::Online->value),

                    Forms\Components\TextInput::make('map_url')
                        ->label('Google Maps link')
                        ->url()
                        ->maxLength(500)
                        ->helperText('Leave blank to build a directions link from the venue and address.')
                        ->visible(fn (Forms\Get $get) => static::formatValue($get('format')) !== EventFormat::Online->value)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('online_url')
                        ->label('Joining link')
                        ->url()
                        ->maxLength(500)
                        ->visible(fn (Forms\Get $get) => static::formatValue($get('format')) !== EventFormat::InPerson->value)
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('capacity')
                        ->numeric()
                        ->minValue(1)
                        ->helperText('Leave blank for unlimited. Capacity is never enforced for online events.'),

                    Forms\Components\TextInput::make('contact_email')
                        ->label('Contact email')
                        ->email()
                        ->maxLength(255),

                    Forms\Components\Repeater::make('days')
                        ->relationship()
                        ->label('Event days')
                        ->helperText('Add one row per day. Attendees register once for the whole event.')
                        ->schema([
                            Forms\Components\DatePicker::make('date')->required(),
                            Forms\Components\TimePicker::make('start_time')->seconds(false),
                            Forms\Components\TimePicker::make('end_time')->seconds(false),
                            Forms\Components\TextInput::make('title')
                                ->label('Day title (optional)')
                                ->maxLength(255),
                        ])
                        ->columns(4)
                        ->defaultItems(1)
                        ->reorderable(false)
                        ->columnSpanFull(),
                ])->columns(2),

                Forms\Components\Tabs\Tab::make('Badge & media')->schema([
                    Forms\Components\TextInput::make('badge_title')
                        ->label('Badge headline')
                        ->helperText('Bold line on the printed badge. Leave blank to use the event name.')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('badge_subtitle')
                        ->label('Badge second line')
                        ->helperText('Lighter line under the headline, e.g. "Training and Awareness".')
                        ->maxLength(255),

                    Forms\Components\FileUpload::make('banner')
                        ->image()
                        ->directory('banners')
                        ->disk('public')
                        ->imageEditor()
                        ->helperText('Wide banner shown at the top of the event page (recommended 1800 × 850).')
                        ->columnSpanFull(),

                    Forms\Components\FileUpload::make('partner_logo')
                        ->image()
                        ->directory('partners')
                        ->disk('public'),

                    Forms\Components\FileUpload::make('agenda_pdf')
                        ->label('Agenda (PDF)')
                        ->acceptedFileTypes(['application/pdf'])
                        ->directory('agendas')
                        ->disk('public'),
                ])->columns(2),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->limit(48)
                    ->description(fn (Event $record) => $record->venue),

                Tables\Columns\TextColumn::make('date_range')->label('Dates'),

                Tables\Columns\TextColumn::make('format')->badge(),

                Tables\Columns\TextColumn::make('status')->badge()->sortable(),

                Tables\Columns\TextColumn::make('attendees_count')
                    ->counts('attendees')
                    ->label('RSVPs')
                    ->sortable(),

                Tables\Columns\TextColumn::make('attended')
                    ->label('Attended')
                    ->badge()
                    ->color('success')
                    ->state(fn (Event $record) => $record->attendees()->whereHas('attendances')->count()),

                Tables\Columns\TextColumn::make('no_shows')
                    ->label('No shows')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'danger' : 'gray')
                    ->state(fn (Event $record) => $record->hasFinished()
                        ? $record->attendees()->whereDoesntHave('attendances')->count()
                        : 0)
                    ->tooltip('Counted once the event has finished'),

                Tables\Columns\TextColumn::make('capacity')
                    ->label('Capacity')
                    ->placeholder('Unlimited'),

                Tables\Columns\TextColumn::make('rsvp_closing_date')
                    ->label('RSVP closes')
                    ->date('j M Y')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(EventStatus::class),
                Tables\Filters\SelectFilter::make('format')->options(EventFormat::class),
            ])
            ->actions([
                Tables\Actions\Action::make('view_public')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (Event $record) => route('events.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Event $record) => $record->isPublished()),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\AttendeesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEvents::route('/'),
            'create' => Pages\CreateEvent::route('/create'),
            'edit' => Pages\EditEvent::route('/{record}/edit'),
        ];
    }
}
