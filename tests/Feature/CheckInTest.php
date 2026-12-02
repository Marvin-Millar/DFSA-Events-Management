<?php

namespace Tests\Feature;

use App\Enums\CheckInMethod;
use App\Enums\RegistrationStatus;
use App\Models\Attendee;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_check_in_page_is_staff_only(): void
    {
        $attendee = Attendee::factory()->for(Event::factory()->withDays())->create();

        $this->get(route('check-in.show', $attendee->qr_token))->assertRedirect('/admin/login');
        $this->post(route('check-in.store', $attendee->qr_token))->assertRedirect('/admin/login');

        $this->assertSame(0, $attendee->attendances()->count());
    }

    public function test_scanning_a_code_records_the_attendee_and_the_time(): void
    {
        $event = Event::factory()->withDays()->create();
        $attendee = Attendee::factory()->for($event)->create();
        $day = $event->days()->first();

        $this->actingAs(User::factory()->create())
            ->post(route('check-in.store', $attendee->qr_token), ['day' => $day->id])
            ->assertRedirect();

        $attendance = $attendee->attendances()->firstOrFail();

        $this->assertSame($day->id, $attendance->event_day_id);
        $this->assertSame(CheckInMethod::Qr, $attendance->method);
        $this->assertNotNull($attendance->checked_in_at);
        $this->assertSame(RegistrationStatus::Attended, $attendee->fresh()->registration_status);
    }

    public function test_scanning_the_same_badge_twice_on_one_day_does_not_duplicate(): void
    {
        $event = Event::factory()->withDays()->create();
        $attendee = Attendee::factory()->for($event)->create();
        $day = $event->days()->first();

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('check-in.store', $attendee->qr_token), ['day' => $day->id]);
        $this->actingAs($user)->post(route('check-in.store', $attendee->qr_token), ['day' => $day->id]);

        $this->assertSame(1, $attendee->attendances()->count());
    }

    public function test_a_multi_day_event_records_one_attendance_per_day(): void
    {
        $event = Event::factory()->withDays(3, now()->addDays(10)->toDateString())->create();
        $attendee = Attendee::factory()->for($event)->create();
        $user = User::factory()->create();

        foreach ($event->days as $day) {
            $this->actingAs($user)->post(route('check-in.store', $attendee->qr_token), ['day' => $day->id]);
        }

        $this->assertSame(3, $attendee->attendances()->count());
        $this->assertSame(
            $event->days->pluck('id')->sort()->values()->all(),
            $attendee->attendances()->pluck('event_day_id')->sort()->values()->all(),
        );
    }

    public function test_an_unknown_code_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('check-in.show', 'not-a-real-token'))
            ->assertNotFound();
    }

    public function test_a_manual_check_in_is_recorded_as_manual(): void
    {
        $event = Event::factory()->online()->withDays()->create();
        $attendee = Attendee::factory()->for($event)->create();

        $attendee->checkIn($event->days()->first(), CheckInMethod::Manual, User::factory()->create()->id);

        $this->assertSame(CheckInMethod::Manual, $attendee->attendances()->first()->method);
        $this->assertSame(RegistrationStatus::Attended, $attendee->fresh()->registration_status);
    }

    public function test_a_no_show_is_only_counted_once_the_event_has_finished(): void
    {
        $upcoming = Event::factory()->withDays()->create();
        $future = Attendee::factory()->for($upcoming)->create();
        $this->assertFalse($future->isNoShow());

        $past = Event::factory()->withDays(1, now()->subDays(5)->toDateString())->create();
        $missed = Attendee::factory()->for($past)->create();
        $this->assertTrue($missed->fresh()->isNoShow());

        $came = Attendee::factory()->for($past)->create();
        $came->checkIn($past->days()->first());
        $this->assertFalse($came->fresh()->isNoShow());
    }
}
