<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()->getAuthIdentifier()),
            ],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s().-]{7,30}$/'],
            'gender' => [
                'nullable',
                // Rule::in(array_keys(config('constant.gender'))), // integer keys from config
            ],
            'goal' => [
                'nullable',
                // Rule::in(array_keys(config('constant.goal'))), // integer keys from config
            ],
            'height' => 'nullable|numeric|min:50|max:300',
            'weight' => 'nullable|numeric|min:20|max:500',
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'email.required' => 'Please enter your email.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email is already taken.',
            'gender.required' => 'Please select your gender.',
            'gender.in' => 'Invalid gender selected.',
            'goal.required' => 'Please select your goal.',
            'goal.in' => 'Invalid goal selected.',
            'height.required' => 'Please enter your height in cm.',
            'height.numeric' => 'Height must be a number.',
            'weight.required' => 'Please enter your weight in kg.',
            'weight.numeric' => 'Weight must be a number.',
            'profile_picture.image' => 'Profile picture must be an image.',
            'profile_picture.mimes' => 'Profile picture must be a file of type: jpeg, png, jpg, gif.',
            'profile_picture.max' => 'Profile picture size must not exceed 2MB.',
            'profile_picture.uploaded' => 'The profile picture could not be uploaded. Choose an image no larger than 2MB.',
        ];
    }
}
