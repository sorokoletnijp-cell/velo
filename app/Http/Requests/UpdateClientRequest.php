<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Client $client */
        $client = $this->route('client');

        return [
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9()\-\s]{10,}$/', Rule::unique('clients', 'phone')->ignore($client->getKey())],
            'tier' => ['required', 'string', 'in:standard,vip'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'full_name.required' => 'Укажите ФИО клиента.',
            'phone.required' => 'Укажите телефон.',
            'phone.regex' => 'Телефон должен содержать не меньше 10 цифр и только символы +, -, скобки и пробелы.',
            'phone.unique' => 'Клиент с таким телефоном уже зарегистрирован.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['full_name' => 'ФИО', 'phone' => 'Телефон', 'tier' => 'Тариф'];
    }
}
