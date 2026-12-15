<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesBicycle;
use App\Models\Bicycle;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBicycleRequest extends FormRequest
{
    use ValidatesBicycle;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Bicycle $bike */
        $bike = $this->route('bicycle');

        return array_merge(
            $this->commonRules($bike),
            $this->typeRules($bike->typeCode()),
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
