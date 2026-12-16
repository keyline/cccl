<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    /** Donation amounts on the site. People fill these in as whole dollars. */
    public const AMOUNT_COUNT = 6;

    public function authorize(): bool
    {
        return $this->user()->can('super-admin');
    }

    /** @return array<string, string> words used in the activity log */
    public static function names(): array
    {
        return [
            'title' => __('title'),
            'tagline' => __('short line'),
            'story' => __('story'),
            'event_date' => __('event date'),
            'event_time' => __('event time'),
            'venue_name' => __('place'),
            'venue_address' => __('address'),
            'ticket_text' => __('tickets'),
            'schedule' => __('plan for the day'),
            'contact_phone' => __('phone'),
            'contact_email' => __('contact email'),
            'preset_amounts_cents' => __('donation amounts'),
            'min_amount_cents' => __('smallest donation'),
            'max_amount_cents' => __('biggest donation'),
            'legal_text' => __('legal words'),
            'tax_text' => __('tax words'),
        ];
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:80'],
            'story' => ['required', 'string', 'max:3000'],
            'event_date' => ['required', 'date_format:Y-m-d'],
            'event_time' => ['nullable', 'string', 'max:60'],
            'venue_name' => ['nullable', 'string', 'max:100'],
            'venue_address' => ['nullable', 'string', 'max:150'],
            'ticket_text' => ['nullable', 'string', 'max:100'],
            'schedule' => ['nullable', 'string', 'max:1500'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'string', 'email', 'max:255'],
            'amounts' => ['required', 'array', 'size:'.self::AMOUNT_COUNT],
            'amounts.*' => ['bail', 'required', 'integer', 'distinct', 'gte:min_amount', 'lte:max_amount'],
            'min_amount' => ['required', 'integer', 'min:1'],
            'max_amount' => ['required', 'integer', 'gt:min_amount', 'max:50000'],
            'legal_text' => ['nullable', 'string', 'max:2000'],
            'tax_text' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amounts.*.distinct' => __('Each amount can be used only once.'),
            'amounts.*.gte' => __('This is less than the smallest donation.'),
            'amounts.*.lte' => __('This is more than the biggest donation.'),
            'max_amount.gt' => __('This must be more than the smallest donation.'),
            'max_amount.max' => __('Please use $50,000 or less.'),
            'contact_email.email' => __('Please type an email, like name@example.com'),
            'event_date.*' => __('Please choose a date.'),
            '*.max' => __('This is too long. Please make it shorter.'),
            'amounts.*' => __('Please type whole dollars, like 20.'),
            'amounts.*.*' => __('Please type whole dollars, like 20.'),
            'min_amount.*' => __('Please type whole dollars, like 20.'),
            'max_amount.*' => __('Please type whole dollars, like 20.'),
            '*.required' => __('Please fill this in.'),
        ];
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        $data = $this->validated();
        $amounts = array_map(intval(...), $data['amounts']);
        sort($amounts);

        return [
            ...$this->safe()->only([
                'title', 'tagline', 'story', 'event_date', 'event_time', 'venue_name', 'venue_address',
                'ticket_text', 'schedule', 'contact_phone', 'contact_email', 'legal_text', 'tax_text',
            ]),
            'preset_amounts_cents' => array_map(fn (int $dollars) => $dollars * 100, $amounts),
            'min_amount_cents' => $data['min_amount'] * 100,
            'max_amount_cents' => $data['max_amount'] * 100,
        ];
    }
}
