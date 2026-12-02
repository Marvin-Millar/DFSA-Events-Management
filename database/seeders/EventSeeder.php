<?php

namespace Database\Seeders;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $first = Carbon::today()->addDays(45);

        $this->makeEvent([
            'name' => 'Illicit and Counterfeit Alcohol Training and Awareness',
            'slug' => 'illicit-and-counterfeit-alcohol-training-and-awareness',
            'tagline' => 'Protect Your Business',
            'summary' => 'Retailers and traders play a critical role in protecting the integrity of South Africa\'s alcohol market. Illicit trade exposes businesses to significant legal, financial, and reputational risks, while also undermining consumer confidence and fair competition within the sector.',
            'description' => "Join us for an interactive and practical training session focused on combating illicit trade and counterfeit alcohol in South Africa. This programme is designed to equip industry stakeholders, law enforcement officials, regulators, retailers, distributors, and brand owners with the knowledge and tools needed to identify, investigate, and address illicit and counterfeit products within the marketplace.\n\nParticipants will gain insight into the latest trends, methods used by criminal networks, and the economic, health, and safety risks associated with illicit trade. The training will cover counterfeit product identification, packaging and labelling indicators, suspicious supply chains, tax stamp and closure fraud, intelligence gathering, reporting mechanisms, and best practices for enforcement and prosecution support.\n\nThrough real-world case studies, practical examples, and collaborative discussions, attendees will develop a stronger understanding of how public and private sector partnerships can effectively disrupt illicit trade and protect consumers, legitimate businesses, and government revenue.",
            'banner' => 'banners/illicit-alcohol-training.jpg',
            'badge_title' => 'Illicit and Counterfeit Alcohol',
            'badge_subtitle' => 'Training and Awareness',
            'format' => EventFormat::InPerson,
            'venue' => 'CSIR International Convention Centre',
            'address' => 'Meiring Naude Road, Brummeria, Pretoria, 0184',
            'map_url' => 'https://www.google.com/maps/search/?api=1&query=CSIR+International+Convention+Centre+Pretoria',
            'rsvp_closing_date' => $first->copy()->subDays(10),
            'capacity' => 120,
            'status' => EventStatus::Published,
            'contact_email' => 'events@drinksfederationsa.co.za',
        ], [
            ['date' => $first, 'start_time' => '08:00', 'end_time' => '17:00', 'title' => null],
        ]);

        $second = Carbon::today()->addDays(21);

        $this->makeEvent([
            'name' => 'Responsible Trading Webinar for Licensed Retailers',
            'slug' => 'responsible-trading-webinar',
            'tagline' => 'United For Good',
            'summary' => 'A one-hour online session covering licence conditions, age verification, and the practical steps retailers can take to trade responsibly.',
            'badge_title' => 'Responsible Trading',
            'badge_subtitle' => 'Webinar for Licensed Retailers',
            'description' => "This webinar is open to all licensed retailers and their staff.\n\nThe joining link is included in your registration confirmation email.",
            'format' => EventFormat::Online,
            'online_url' => 'https://example.com/webinar',
            'rsvp_closing_date' => $second->copy()->subDay(),
            'capacity' => 50, // deliberately set: capacity is NOT enforced for online events
            'status' => EventStatus::Published,
            'contact_email' => 'events@drinksfederationsa.co.za',
        ], [
            ['date' => $second, 'start_time' => '10:00', 'end_time' => '11:30', 'title' => null],
        ]);

        $third = Carbon::today()->addDays(90);

        $this->makeEvent([
            'name' => 'DFSA Annual Industry Summit',
            'slug' => 'dfsa-annual-industry-summit',
            'tagline' => 'Stronger Together',
            'summary' => 'Two days of policy discussion, enforcement updates and industry collaboration across the alcohol value chain.',
            'badge_title' => 'DFSA Annual',
            'badge_subtitle' => 'Industry Summit',
            'description' => "Day one focuses on regulation and enforcement.\n\nDay two focuses on industry collaboration, responsible marketing and community programmes.",
            'format' => EventFormat::Hybrid,
            'venue' => 'Sandton Convention Centre',
            'address' => '161 Maude Street, Sandton, Johannesburg, 2196',
            'online_url' => 'https://example.com/summit-stream',
            'rsvp_closing_date' => $third->copy()->subDays(14),
            'capacity' => 300,
            'status' => EventStatus::Published,
            'contact_email' => 'events@drinksfederationsa.co.za',
        ], [
            ['date' => $third, 'start_time' => '08:30', 'end_time' => '17:00', 'title' => 'Regulation & enforcement'],
            ['date' => $third->copy()->addDay(), 'start_time' => '09:00', 'end_time' => '15:00', 'title' => 'Industry collaboration'],
        ]);

        $this->makeEvent([
            'name' => 'Provincial Compliance Workshop (Western Cape)',
            'slug' => 'provincial-compliance-workshop-western-cape',
            'tagline' => 'Protect Your Business',
            'summary' => 'A working draft used to show how unpublished events stay hidden from the public site.',
            'format' => EventFormat::InPerson,
            'venue' => 'To be confirmed',
            'address' => 'Cape Town',
            'status' => EventStatus::Draft,
        ], [
            ['date' => Carbon::today()->addDays(120), 'start_time' => '09:00', 'end_time' => '13:00', 'title' => null],
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $days
     */
    protected function makeEvent(array $attributes, array $days): void
    {
        $event = Event::query()->updateOrCreate(['slug' => $attributes['slug']], $attributes);

        $event->days()->delete();

        foreach ($days as $day) {
            $event->days()->create($day);
        }
    }
}
