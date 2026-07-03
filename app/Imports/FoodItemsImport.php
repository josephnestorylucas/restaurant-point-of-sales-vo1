<?php

namespace App\Imports;

use App\Models\FoodItem;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

class FoodItemsImport implements ToModel, WithHeadingRow, WithValidation
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {
        return new FoodItem(
            [
                'uuid' => Str::orderedUuid(),
                'sku' => $row['sku'] ? $row['sku'] : Str::sku($row['name']),
                'name' => $row['name'],
                'cost' => $row['cost'],
                'price' => $row['price'],
                'food_category_id' => $row['food_category_id'] ?? 1,
                'discription' => $row['discription'] ?? null,
                'tax_id' => $row['tax_id'] ?? 1,

            ]
        );
    }

    public function rules(): array
    {
        return [
            'name' => 'required|unique:food_items',
            'sku' => 'sometimes|unique:food_items',
            'cost' => 'required|numeric',
            'price' => 'required|numeric',
            'food_category_id' => 'sometimes|exists:food_categories,id',
            'description' => 'sometimes',
            'tax_id' => 'sometimes|exists:taxes,id',
        ];
    }
}
