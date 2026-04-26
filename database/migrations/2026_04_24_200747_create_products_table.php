<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->enum('category', ['Sembako', 'Minuman', 'Snack', 'Kebutuhan Rumah'])->default('Sembako');
            $table->integer('stock')->default(0);
            $table->integer('min_stock')->default(0);
            $table->bigInteger('price')->default(0);
            $table->bigInteger('capital_price')->default(0);
            $table->string('photo')->nullable();
            $table->string('thumb')->default('rice'); // rice, drink, chips, candy, eggs
            $table->string('badge')->default('Produk Baru');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
