<?php

namespace App\Http\Requests;

use App\Enums\AttendeeType;
use App\Enums\DietaryRequirement;
use App\Enums\Province;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $eventId = $this->route('event')->id;

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'position' => ['nullable', 'string', 'max:150'],
            'company' => ['required', 'string', 'max:200'],
            'attendee_type' => ['required', Rule::enum(AttendeeType::class)],
            'province' => ['required', Rule::enum(Province::class)],
            'email' => [
                'required', 'email:rfc', 'max:255',
                Rule::unique('attendees', 'email')->where('event_id', $eventId),
            ],
            'mobile' => ['required', 'string', 'max:30', 'regex:/^[0-9 ()+\-]{7,}$/'],
            'dietary_requirements' => ['nullable', Rule::enum(DietaryRequirement::class)],
            'terms_accepted' => ['accepted'],
            'popia_accepted' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email address is already registered for this event.',
            'mobile.regex' => 'Please enter a valid mobile number.',
            'terms_accepted.accepted' => 'You must accept the event terms and conditions.',
            'popia_accepted.accepted' => 'You must give POPIA consent to register.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'first_name' => 'name',
            'last_name' => 'surname',
            'company' => 'company / organisation',
        ];
    }
}
