<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Factories\BikeFactory;
use App\Http\Requests\Concerns\ValidatesBicycle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBicycleRequest extends FormRequest
{
    use ValidatesBicycle;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $type = (string) $this->input('type', 'city');

        return array_merge(
            ['type' => ['required', 'string', Rule::in(array_keys(BikeFactory::TYPES))]],
            $this->commonRules(),
            $this->typeRules($type),
        );
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->bikeMessages();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return $this->bikeAttributes();
    }
}
