<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('quantity')->default(0);
            $table->string('category')->nullable();
            $table->string('brand')->nullable();
            $table->json('attributes')->nullable(); // For additional product attributes
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('primary_image_id')->nullable();
            $table->timestamps();
            
            $table->index(['sku']);
            $table->index(['category']);
            $table->index(['brand']);
            $table->index(['is_active']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('products');
    }
}
