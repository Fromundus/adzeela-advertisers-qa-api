<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TvScreenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:255',
            'zip_code' => 'required|string|max:255',
            'country' => 'required|string|max:255',
            'state' => 'required|string|max:255',
            // 'city' => 'required|string|max:255',
            'city' => 'nullable|string|max:255',
            'setup' => 'required|string|max:255',
            'size' => 'required|string|max:255',
            'playlist_id' => 'nullable',
            'link_id' => 'nullable',
            'play_with' => 'nullable',
            'price' => 'required',  
            'latitude' => 'nullable',  
            'longitude' => 'nullable', 
            'tv_from' => 'nullable|string|max:255',
            'timezone' => 'nullable|string|max:255',
            // 'playlist' => 'required|string|max:255',
            // 'web'
            // 'tv_screen_location' => 'nullable|string|max:255',
        ];
    }
}
