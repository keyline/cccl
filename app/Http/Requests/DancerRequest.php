<?php

namespace App\Http\Requests;

use App\Enums\ParticipantType;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The dancer form. Used to add and to edit a dancer. */
class DancerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Routes decide who may open the form.
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ParticipantType::class)],
            'display_name' => ['required', 'string', 'max:60'],
            'captain_name' => ['nullable', 'required_if:type,team', 'string', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'bio' => ['nullable', 'string', 'max:300'],
            'photo' => ['bail', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=9000,max_height=9000'],
            'is_minor' => ['required', 'boolean'],
            'guardian_name' => ['nullable', 'required_if_accepted:is_minor', 'string', 'max:60'],
            'consent' => [$this->isMethod('POST') ? 'accepted' : 'exclude'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'type.*' => __('Please choose one person or a team.'),
            'display_name.required' => __('Please type the name.'),
            'captain_name.required_if' => __('Please type the captain’s name.'),
            'email.*' => __('Please type an email, like name@example.com'),
            'bio.max' => __('This is too long. Please use 300 letters or fewer.'),
            'photo.max' => __('That photo is too big. Please choose one under 10 MB.'),
            'photo.uploaded' => __('That photo is too big. Please choose a smaller one.'),
            'photo.dimensions' => __('We could not use that photo. Please choose a different one.'),
            'photo.*' => __('Please choose a photo that is a JPG, PNG or WebP file.'),
            'is_minor.*' => __('Please choose Yes or No.'),
            'guardian_name.required_if_accepted' => __('Please type the name of the parent or guardian.'),
            'consent.*' => __('Please check this box. We need a yes before we can show a photo and a name.'),
            '*.max' => __('This is too long. Please make it shorter.'),
        ];
    }

    /**
     * The clean values to save, without the photo and consent.
     *
     * @return array<string, mixed>
     */
    public function dancer(): array
    {
        $data = $this->safe()->except(['photo', 'consent']);

        $data['captain_name'] = $data['type'] === ParticipantType::Team->value ? $data['captain_name'] : null;
        $data['guardian_name'] = $this->boolean('is_minor') ? $data['guardian_name'] : null;

        return $data;
    }

    protected function failedValidation(Validator $validator): void
    {
        // Browsers drop a chosen file when the form comes back, so say so.
        if ($this->hasFile('photo') && ! $validator->errors()->has('photo')) {
            $this->session()->flash('photo_lost', true);
        }

        parent::failedValidation($validator);
    }
}
