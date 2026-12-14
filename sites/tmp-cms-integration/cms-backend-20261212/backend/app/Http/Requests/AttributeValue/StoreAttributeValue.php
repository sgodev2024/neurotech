<?php

namespace App\Http\Requests\AttributeValue;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttributeValue extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {

        return [
            'value' => ['required', Rule::unique('attribute_values','value')->where('attribute_id',$this->input('attribute_id'))],
            'slug' => ['nullable', Rule::unique('attribute_values','slug')->where('attribute_id',$this->input('attribute_id'))],
            'description' => 'nullable|max:28|min:5',
            'attribute_id' => 'required|exists:attributes,id'
        ];
    }

    public function messages(): array
    {
        return __('request.messages');
    }

    public function attributes(): array
    {
        return [
            'value' => 'Giá trị',
            'slug' => 'Đường dẫn',
            'description' => 'Mô tả'
        ];
    }
}
