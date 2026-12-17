<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Enums\SupportedLocale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Only the language is editable: the identity provider owns the User's name and email.
 */
class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::enum(SupportedLocale::class)],
        ];
    }
}
