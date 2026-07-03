<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('food_items_ingredients', function (Blueprint $table) {
            $table->foreignId('food_item_attribute_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_items_ingredients', function (Blueprint $table) {
            $table->dropColumn('food_item_attribute_id');
        });
    }
};
