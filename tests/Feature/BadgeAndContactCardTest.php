<?php

namespace Tests\Feature;

use App\Enums\AttendeeType;
use App\Models\Attendee;
use App\Models\Event;
use App\Support\AttendeeExport;
use App\Support\BadgeRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BadgeAndContactCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_attendee_gets_two_separate_tokens(): void
    {
        $attendee = Attendee::factory()->for(Event::factory()->withDays())->create();

        $this->assertNotNull($attendee->qr_token);
        $this->assertNotNull($attendee->contact_token);
        $this->assertNotSame($attendee->qr_token, $attendee->contact_token);
    }

    public function test_the_contact_card_shows_name_and_email_but_never_the_mobile(): void
    {
        $attendee = Attendee::factory()->for(Event::factory()->withDays())->create([
            'first_name' => 'Thandi',
            'last_name' => 'Nkosi',
            'position' => 'Brand Protection Lead',
            'company' => 'Cape Wine Distributors',
            'email' => 'thandi@example.co.za',
            'mobile' => '0825550001',
        ]);

        $this->get(route('contact-card.show', $attendee->contact_token))
            ->assertOk()
            ->assertSee('Thandi Nkosi', false)
            ->assertSee('thandi@example.co.za')
            ->assertSee('Cape Wine Distributors')
            ->assertSee('Brand Protection Lead')
            ->assertDontSee('0825550001');
    }

    public function test_the_contact_card_is_not_reachable_with_the_check_in_token(): void
    {
        $attendee = Attendee::factory()->for(Event::factory()->withDays())->create();

        $this->get(route('contact-card.show', $attendee->qr_token))->assertNotFound();
    }

    public function test_the_vcard_downloads_without_the_mobile_number(): void
    {
        $attendee = Attendee::factory()->for(Event::factory()->withDays())->create([
            'email' => 'sipho@example.co.za',
            'mobile' => '0821119999',
        ]);

        $response = $this->get(route('contact-card.vcard', $attendee->contact_token));

        $response->assertOk();
        $this->assertStringContainsString('text/vcard', $response->headers->get('content-type'));

        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VCARD', $body);
        $this->assertStringContainsString('sipho@example.co.za', $body);
        $this->assertStringNotContainsString('0821119999', $body);
    }

    public function test_a_badge_renders_as_a_pdf_at_the_approved_size(): void
    {
        $event = Event::factory()->withDays()->create([
            'badge_title' => 'Illicit and Counterfeit Alcohol',
            'badge_subtitle' => 'Training and Awareness',
        ]);

        $attendee = Attendee::factory()->for($event)->create([
            'attendee_type' => AttendeeType::Speaker,
            'company' => 'Southern African Breweries and Distillers Association',
        ]);

        $pdf = BadgeRenderer::pdf($attendee);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertGreaterThan(5000, strlen($pdf));

        // 100 x 135 mm expressed in points, as written into the MediaBox.
        $this->assertMatchesRegularExpression(
            '/MediaBox\s*\[\s*0(?:\.0+)?\s+0(?:\.0+)?\s+283\.\d+\s+382\.\d+/',
            $pdf,
        );
    }

    public function test_a_batch_of_badges_produces_one_page_each(): void
    {
        $event = Event::factory()->withDays()->create();
        Attendee::factory()->count(4)->for($event)->create();

        $pdf = BadgeRenderer::pdf($event->attendees()->get());

        // "/Type /Pages" is the page tree, so exclude it from the count.
        $this->assertSame(4, preg_match_all('#/Type\s*/Page(?!s)#', $pdf));
    }

    public function test_a_badge_renders_with_and_without_a_partner_logo(): void
    {
        $event = Event::factory()->withDays()->create(['partner_logo' => null]);
        $attendee = Attendee::factory()->for($event)->create();

        $this->assertStringStartsWith('%PDF', BadgeRenderer::pdf($attendee));

        // A missing file must not break the badge either.
        $event->update(['partner_logo' => 'partners/does-not-exist.png']);

        $this->assertStringStartsWith('%PDF', BadgeRenderer::pdf($attendee->fresh()));
    }

    public function test_the_export_carries_attendance_and_no_show_columns(): void
    {
        $event = Event::factory()->withDays()->create();
        $attendee = Attendee::factory()->for($event)->create();
        $attendee->checkIn($event->days()->first());

        $row = AttendeeExport::row($attendee->fresh()->load(['event.days', 'attendances']));
        $headings = AttendeeExport::headings();

        $this->assertContains('Days attended', $headings);
        $this->assertContains('No show', $headings);
        $this->assertSame(1, $row[array_search('Days attended', $headings)]);
        $this->assertSame('No', $row[array_search('No show', $headings)]);
    }

    public function test_the_everlytic_export_uses_contact_columns_only(): void
    {
        $attendee = Attendee::factory()->for(Event::factory()->withDays())->create();

        $headings = AttendeeExport::headings(AttendeeExport::EVERLYTIC);
        $row = AttendeeExport::row($attendee->load(['event.days', 'attendances']), AttendeeExport::EVERLYTIC);

        $this->assertSame('Email', $headings[0]);
        $this->assertSame($attendee->email, $row[0]);
        $this->assertCount(count($headings), $row);
    }
}
