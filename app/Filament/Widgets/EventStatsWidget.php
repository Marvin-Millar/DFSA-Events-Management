<?php

namespace App\Filament\Widgets;

use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Attendee;
use App\Models\Event;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class EventStatsWidget extends BaseWidget
{
    protected static ?int $sort = -3;

    protected function getStats(): array
    {
        $published = Event::query()->published()->count();
        $upcoming = Event::query()->published()->upcoming()->count();

        $registered = Attendee::query()
            ->where('registration_status', RegistrationStatus::Registered)
            ->count();

        $thisWeek = Attendee::query()
            ->where('registered_at', '>=', now()->subDays(7))
            ->count();

        $checkedInToday = Attendance::query()
            ->whereDate('checked_in_at', today())
            ->count();

        $attendedEver = Attendee::query()->whereHas('attendances')->count();

        return [
            Stat::make('Published events', $published)
                ->description("{$upcoming} still upcoming")
                ->color('success'),

            Stat::make('Registered attendees', $registered)
                ->description('Across all events')
                ->color('primary'),

            Stat::make('RSVPs in the last 7 days', $thisWeek)
                ->color('info'),

            Stat::make('Checked in today', $checkedInToday)
                ->description($attendedEver.' have attended in total')
                ->color('warning'),
        ];
    }
}
