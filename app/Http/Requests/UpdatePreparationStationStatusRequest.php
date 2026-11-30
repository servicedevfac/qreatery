<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdatePreparationStationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manageOrders', $this->route('restaurant'));

        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['accepted', 'preparing', 'ready'])],
        ];
    }
}
