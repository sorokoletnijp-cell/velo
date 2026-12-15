<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9()\-\s]{10,}$/', 'unique:clients,phone'],
            'tier' => ['required', 'string', 'in:standard,vip'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Укажите ФИО клиента.',
            'full_name.min' => 'ФИО должно содержать не меньше 2 символов.',
            'phone.required' => 'Укажите телефон.',
            'phone.regex' => 'Телефон должен содержать не меньше 10 цифр и только символы +, -, скобки и пробелы.',
            'phone.unique' => 'Клиент с таким телефоном уже зарегистрирован.',
            'tier.in' => 'Тариф должен быть standard или vip.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['full_name' => 'ФИО', 'phone' => 'Телефон', 'tier' => 'Тариф'];
    }
}
