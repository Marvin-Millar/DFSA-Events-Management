<?php

namespace Tests\Feature;

use App\Mail\RsvpConfirmationMail;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RsvpTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Thabo',
            'last_name' => 'Mokoena',
            'position' => 'Compliance Manager',
            'company' => 'Cape Wine Distributors',
            'attendee_type' => 'delegate',
            'province' => 'western_cape',
            'email' => 'thabo@example.co.za',
            'mobile' => '082 555 1234',
            'dietary_requirements' => 'halaal',
            'terms_accepted' => '1',
            'popia_accepted' => '1',
        ], $overrides);
    }

    public function test_a_visitor_can_register_and_receives_a_confirmation_email(): void
    {
        Mail::fake();

        $event = Event::factory()->withDays()->create();

        $response = $this->post(route('events.rsvp.store', $event), $this->payload());

        $attendee = Attendee::firstOrFail();

        $response->assertRedirect(route('events.rsvp.confirmation', [
            'event' => $event,
            'reference' => $attendee->qr_token,
        ]));

        $this->assertSame('thabo@example.co.za', $attendee->email);
        $this->assertSame($event->id, $attendee->event_id);
        $this->assertNotNull($attendee->registered_at);
        $this->assertNotNull($attendee->popia_accepted_at);
        $this->assertNotNull($attendee->qr_token);

        Mail::assertQueued(RsvpConfirmationMail::class, fn ($mail) => $mail->hasTo('thabo@example.co.za'));

        $this->get(route('events.rsvp.confirmation', ['event' => $event, 'reference' => $attendee->qr_token]))
            ->assertOk()
            ->assertSee('Thank you for registering');
    }

    public function test_required_fields_are_validated(): void
    {
        $event = Event::factory()->withDays()->create();

        $this->post(route('events.rsvp.store', $event), [])
            ->assertSessionHasErrors([
                'first_name', 'last_name', 'company', 'attendee_type',
                'province', 'email', 'mobile', 'terms_accepted', 'popia_accepted',
            ]);

        $this->assertSame(0, Attendee::count());
    }

    public function test_consent_must_be_given(): void
    {
        $event = Event::factory()->withDays()->create();

        $this->post(route('events.rsvp.store', $event), $this->payload([
            'popia_accepted' => null,
            'terms_accepted' => null,
        ]))->assertSessionHasErrors(['popia_accepted', 'terms_accepted']);
    }

    public function test_the_same_email_cannot_register_twice_for_one_event(): void
    {
        $event = Event::factory()->withDays()->create();

        $this->post(route('events.rsvp.store', $event), $this->payload());
        $this->post(route('events.rsvp.store', $event), $this->payload())
            ->assertSessionHasErrors('email');

        $this->assertSame(1, Attendee::count());
    }

    public function test_registration_closes_after_the_rsvp_closing_date(): void
    {
        $event = Event::factory()->withDays()->create([
            'rsvp_closing_date' => now()->subDay(),
        ]);

        $this->get(route('events.rsvp', $event))->assertRedirect(route('events.show', $event));
        $this->post(route('events.rsvp.store', $event), $this->payload())
            ->assertRedirect(route('events.show', $event));

        $this->assertSame(0, Attendee::count());
        $this->get(route('events.show', $event))->assertSee('RSVPs closed on');
    }

    public function test_a_full_in_person_event_stops_accepting_registrations(): void
    {
        $event = Event::factory()->withDays()->create(['capacity' => 1]);
        Attendee::factory()->for($event)->create();

        $this->assertTrue($event->fresh()->isFull());

        $this->get(route('events.rsvp', $event))->assertRedirect(route('events.show', $event));
        $this->post(route('events.rsvp.store', $event), $this->payload())
            ->assertRedirect(route('events.show', $event));

        $this->assertSame(1, Attendee::count());
        $this->get(route('events.show', $event))->assertSee('reached full capacity');
    }

    public function test_capacity_is_ignored_for_online_events(): void
    {
        Mail::fake();

        $event = Event::factory()->online()->withDays()->create(['capacity' => 1]);
        Attendee::factory()->for($event)->create();

        $this->assertFalse($event->fresh()->isFull());
        $this->get(route('events.rsvp', $event))->assertOk();

        $this->post(route('events.rsvp.store', $event), $this->payload());

        $this->assertSame(2, Attendee::count());
    }

    public function test_one_registration_covers_every_day_of_a_multi_day_event(): void
    {
        Mail::fake();

        $event = Event::factory()->withDays(3, now()->addDays(40)->toDateString())->create();

        $this->post(route('events.rsvp.store', $event), $this->payload());

        $this->assertSame(3, $event->days()->count());
        $this->assertSame(1, $event->attendees()->count());
    }
}
