<?php

namespace App\Http\Requests;

/** The public sign-up form: the same rules as the staff form, but a photo is needed. */
class SignUpRequest extends DancerRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['photo'] = ['bail', 'required', ...array_diff($rules['photo'], ['bail', 'nullable'])];

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['photo.required' => __('Please choose a photo.'), ...parent::messages()];
    }

    /** People never see this field. Only programs that send spam fill it in. */
    public function looksLikeSpam(): bool
    {
        return filled($this->input('website'));
    }
}
