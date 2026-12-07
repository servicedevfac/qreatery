<?php

namespace App\Http\Requests;

use App\Services\RestaurantBrandColor;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateRestaurantConfigurationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('restaurant'));

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'order_modes' => ['sometimes', 'array', 'min:1'],
            'order_modes.*' => ['required', 'distinct', 'in:dine_in,takeaway'],
            'estimated_preparation_minutes' => ['sometimes', 'integer', 'min:1', 'max:1440'],
            'order_delay_minutes' => ['sometimes', 'integer', 'min:1', 'max:1440'],
            'cancellation_policy' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'required_customer_fields' => ['sometimes', 'array'],
            'required_customer_fields.*' => ['required', 'distinct', 'in:name,phone'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'service_fee_minor' => ['sometimes', 'integer', 'min:0'],
            'notification_channels' => ['sometimes', 'array'],
            'notification_channels.*' => ['required', 'distinct', 'in:in_app,email'],
            'qr_options' => ['sometimes', 'array'],
            'qr_options.allow_table_ordering' => ['sometimes', 'boolean'],
            'qr_options.allow_waiter_call' => ['sometimes', 'boolean'],
            'qr_options.qr_color' => ['sometimes', 'string', 'max:20'],
            'qr_options.display_logo' => ['sometimes', 'boolean'],
            'brand_color' => [
                'sometimes',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && ! app(RestaurantBrandColor::class)->isReadableWithWhiteText($value)) {
                        $fail('Cette couleur est trop claire : le texte blanc des boutons ne serait plus lisible. Choisissez une couleur plus foncée.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brand_color.regex' => 'La couleur doit être au format #RRGGBB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('brand_color'))) {
            $this->merge(['brand_color' => strtoupper(trim($this->input('brand_color')))]);
        }
    }
}
