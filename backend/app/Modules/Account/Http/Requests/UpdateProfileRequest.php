<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Requests;

use App\Shared\Rules\ValidPhone;
use App\Shared\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    public const LOCALES = ['ru', 'tg', 'en'];

    public const THEMES = ['light', 'dark', 'system'];

    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $phone = $this->input('phone');
            $this->attributes->set('raw_phone', $phone);
            $this->merge(['phone' => is_string($phone) && trim($phone) !== '' ? Phone::normalize($phone) : null]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /** @example Халид */
            'name' => ['sometimes', 'string', 'min:2', 'max:100', 'regex:/\p{L}/u'],
            /**
             * Телефон с кодом страны (+992 93 123 45 67); null — убрать. Один номер — один аккаунт.
             *
             * @example +992931234567
             */
            'phone' => ['sometimes', 'nullable', 'string', new ValidPhone($this->attributes->get('raw_phone')),
                Rule::unique('users', 'phone')->ignore($this->user()?->getAuthIdentifier())],
            /** Язык интерфейса: ru, tg, en. */
            'locale' => ['sometimes', 'string', Rule::in(self::LOCALES)],
            /** Тема: light, dark, system. */
            'theme' => ['sometimes', 'string', Rule::in(self::THEMES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Имя должно содержать буквы.',
            'phone.unique' => 'Этот номер телефона уже привязан к другому аккаунту.',
        ];
    }

    /**
     * Only the fields that were sent.
     *
     * @return array{name?: string, phone?: string|null, locale?: string, theme?: string}
     */
    public function changes(): array
    {
        /** @var array{name?: string, phone?: string|null, locale?: string, theme?: string} $validated */
        $validated = $this->validated();

        if (isset($validated['name'])) {
            $validated['name'] = trim($validated['name']);
        }

        return $validated;
    }
}
