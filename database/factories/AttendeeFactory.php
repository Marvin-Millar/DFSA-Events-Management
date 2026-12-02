<?php

namespace Database\Factories;

use App\Enums\AttendeeType;
use App\Enums\Province;
use App\Enums\RegistrationStatus;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Attendee> */
class AttendeeFactory extends Factory
{
    protected $model = Attendee::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'position' => $this->faker->jobTitle(),
            'company' => $this->faker->company(),
            'attendee_type' => AttendeeType::Delegate,
            'province' => Province::Gauteng,
            'email' => $this->faker->unique()->safeEmail(),
            'mobile' => '0821234567',
            'dietary_requirements' => 'none',
            'registration_status' => RegistrationStatus::Registered,
        ];
    }
}
