<?php

declare(strict_types=1);

namespace App\Modules\Content\Http\Requests;

use App\Modules\Auth\Http\Requests\EmailRules;
use App\Shared\Rules\ValidPhone;
use App\Shared\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ContactRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->attributes->set('raw_phone', $this->input('phone'));

        $updates = ['email' => EmailRules::normalize($this->input('email'))];

        if (is_string($this->input('phone'))) {
            $updates['phone'] = Phone::normalize($this->input('phone'));
        }

        $this->merge($updates);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /** @example Сардор */
            'name' => ['required', 'string', 'min:2', 'max:100', 'regex:/\p{L}/u'],
            /** @example +992931234567 */
            'phone' => ['required', 'string', new ValidPhone($this->attributes->get('raw_phone'))],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            /** @example Сколько будет стоить доставка 5 тонн щебня в Чирчик? */
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['name.regex' => 'Укажите настоящее имя буквами.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['message' => 'сообщение'];
    }
}
