<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_listing_shows_published_upcoming_events(): void
    {
        $published = Event::factory()->withDays()->create(['name' => 'Published Training Day']);
        $draft = Event::factory()->draft()->withDays()->create(['name' => 'Hidden Draft Day']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee($published->name, false)
            ->assertDontSee($draft->name, false);
    }

    public function test_an_event_page_shows_the_key_details(): void
    {
        $event = Event::factory()->withDays()->create([
            'venue' => 'CSIR Convention Centre',
            'capacity' => 100,
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('CSIR Convention Centre')
            ->assertSee('Event Summary')
            ->assertSee('RSVP Now');
    }

    public function test_a_draft_event_is_not_publicly_reachable(): void
    {
        $event = Event::factory()->draft()->withDays()->create();

        $this->get(route('events.show', $event))->assertNotFound();
        $this->get(route('events.rsvp', $event))->assertNotFound();
    }

    public function test_multi_day_events_render_a_date_range(): void
    {
        $event = Event::factory()->withDays(2, now()->addDays(40)->toDateString())->create();

        $this->assertTrue($event->fresh()->isMultiDay());
        $this->get(route('events.show', $event))->assertOk()->assertSee('Programme');
    }
}
