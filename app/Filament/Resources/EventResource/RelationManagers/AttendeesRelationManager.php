<?php

namespace App\Filament\Resources\EventResource\RelationManagers;

use App\Enums\AttendeeType;
use App\Enums\Province;
use App\Enums\RegistrationStatus;
use App\Models\Attendee;
use App\Support\AttendeeExport;
use App\Support\BadgeRenderer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class AttendeesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendees';

    protected static ?string $title = 'Attendees';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('first_name')->required()->maxLength(100),
            Forms\Components\TextInput::make('last_name')->label('Surname')->required()->maxLength(100),
            Forms\Components\TextInput::make('position')->maxLength(150),
            Forms\Components\TextInput::make('company')->label('Company / Organisation')->maxLength(200),
            Forms\Components\TextInput::make('email')->email()->required()->maxLength(255),
            Forms\Components\TextInput::make('mobile')->tel()->required()->maxLength(30),
            Forms\Components\Select::make('attendee_type')->options(AttendeeType::class)->default(AttendeeType::Delegate)->required(),
            Forms\Components\Select::make('province')->options(Province::options()),
            Forms\Components\Select::make('registration_status')->options(RegistrationStatus::class)->default(RegistrationStatus::Registered)->required(),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('email')
            ->columns([
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Attendee')
                    ->searchable(['first_name', 'last_name'])
                    ->description(fn (Attendee $record) => $record->company),
                Tables\Columns\TextColumn::make('email')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('mobile')->searchable(),
                Tables\Columns\TextColumn::make('attendee_type')->badge()->label('Type'),
                Tables\Columns\TextColumn::make('province')->toggleable(),
                Tables\Columns\TextColumn::make('dietary_requirements')->label('Dietary')->toggleable(),
                Tables\Columns\TextColumn::make('registration_status')->badge()->label('Status'),
                Tables\Columns\TextColumn::make('attendances_count')
                    ->counts('attendances')
                    ->label('Days attended')
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('registered_at')->dateTime('j M Y H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('registration_status')->options(RegistrationStatus::class),
                Tables\Filters\SelectFilter::make('attendee_type')->options(AttendeeType::class),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),

                Tables\Actions\Action::make('guest_list')
                    ->label('Guest list (Excel)')
                    ->icon('heroicon-o-table-cells')
                    ->color('gray')
                    ->tooltip('Offline backup for the registration desk')
                    ->action(fn () => AttendeeExport::xlsx(
                        $this->getOwnerRecord()->attendees()->with(['event.days', 'attendances'])->orderBy('last_name')->get(),
                        AttendeeExport::filename($this->getOwnerRecord(), 'guest-list', 'xlsx'),
                    )),

                Tables\Actions\Action::make('all_badges')
                    ->label('All badges (PDF)')
                    ->icon('heroicon-o-identification')
                    ->color('gray')
                    ->action(fn () => response()->streamDownload(
                        fn () => print(BadgeRenderer::pdf(
                            $this->getOwnerRecord()->attendees()->with('event')->orderBy('last_name')->get()
                        )),
                        $this->getOwnerRecord()->slug.'-badges.pdf',
                        ['Content-Type' => 'application/pdf'],
                    )),
            ])
            ->actions([
                Tables\Actions\Action::make('badge')
                    ->label('Badge')
                    ->icon('heroicon-o-identification')
                    ->color('gray')
                    ->action(fn (Attendee $record) => response()->streamDownload(
                        fn () => print(BadgeRenderer::pdf($record)),
                        str($record->full_name)->slug()->value().'-badge.pdf',
                        ['Content-Type' => 'application/pdf'],
                    )),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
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
}
