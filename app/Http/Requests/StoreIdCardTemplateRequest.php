<?php

namespace App\Http\Requests;

use App\Rules\MaxImageSize;
use Illuminate\Foundation\Http\FormRequest;

class StoreIdCardTemplateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'background_image' => 'nullable|image|max:' . MaxImageSize::KB,
            'orientation'      => 'required|in:portrait,landscape',
        ];
    }
}
