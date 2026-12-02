<?php

namespace Database\Factories;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $name = ucfirst($this->faker->words(4, true));

        return [
            'name' => $name,
            'tagline' => 'Protect Your Business',
            'summary' => $this->faker->sentence(14),
            'description' => $this->faker->paragraphs(2, true),
            'format' => EventFormat::InPerson,
            'venue' => $this->faker->company().' Centre',
            'address' => $this->faker->address(),
            'rsvp_closing_date' => now()->addDays(20),
            'capacity' => null,
            'status' => EventStatus::Published,
            'contact_email' => 'events@drinksfederationsa.co.za',
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => EventStatus::Draft]);
    }

    public function online(): static
    {
        return $this->state(fn () => [
            'format' => EventFormat::Online,
            'venue' => null,
            'address' => null,
            'online_url' => 'https://example.com/webinar',
        ]);
    }

    public function withDays(int $count = 1, ?string $from = null): static
    {
        return $this->afterCreating(function (Event $event) use ($count, $from) {
            $date = $from ? \Illuminate\Support\Carbon::parse($from) : now()->addDays(30);

            for ($i = 0; $i < $count; $i++) {
                $event->days()->create([
                    'date' => $date->copy()->addDays($i),
                    'start_time' => '08:00',
                    'end_time' => '17:00',
                ]);
            }
        });
    }
}
