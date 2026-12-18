<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $rules = [
            'bicycle_id' => ['required', 'integer'],
            'hours' => ['required', 'integer', 'between:1,168'],
        ];

        // Администратор оформляет аренду на выбранного клиента.
        // Обычный пользователь арендует только для своего клиентского профиля:
        // client_id из запроса в этом случае игнорируется.
        if ($this->user()?->isAdmin()) {
            $rules['client_id'] = ['required', 'integer', 'exists:clients,id'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Выберите клиента.',
            'client_id.exists' => 'Выбранный клиент не найден.',
            'bicycle_id.required' => 'Выберите велосипед.',
            'hours.required' => 'Укажите срок аренды.',
            'hours.between' => 'Срок аренды — от 1 до 168 часов.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'client_id' => 'Клиент',
            'bicycle_id' => 'Велосипед',
            'hours' => 'Срок аренды, часов',
        ];
    }
}
