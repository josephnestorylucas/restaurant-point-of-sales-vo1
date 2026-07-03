<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingPrinterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'print_font_family' => 'required',
            'print_name_address_position' => 'required',
            'print_name_address_size' => 'required',
            'print_header_footer_size' => 'required',
            'print_items_font_size' => 'required',
            'print_terms_conditions_font_size' => 'required',
            'print_font_color' => 'required',
            'printer_width' => 'required',
            'printer_height' => 'required',
            'signature_required' => 'required|boolean',
            'terms_conditions' => 'nullable',
            'print_auto' => 'required|boolean',
            'invoice_type_title' => 'sometimes',
            'display_logo' => 'sometimes',
        ];
    }
}
