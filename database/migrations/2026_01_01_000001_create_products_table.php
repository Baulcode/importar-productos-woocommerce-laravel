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
            $table->unsignedBigInteger('woo_id')->unique();
            $table->string('sku')->nullable()->index();
            $table->string('name');
            $table->string('slug');
            $table->string('type', 30)->default('simple');
            $table->string('status', 30)->default('publish');
            $table->decimal('price', 12, 2)->nullable();
            $table->decimal('regular_price', 12, 2)->nullable();
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->integer('stock_quantity')->nullable();
            $table->string('stock_status', 30)->default('instock');
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->string('permalink')->nullable();
            $table->string('image_url')->nullable();
            $table->json('categories')->nullable();
            $table->timestamp('woo_modified_at')->nullable();
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 20);
            $table->string('status', 20)->default('running');
            $table->unsignedInteger('created')->default(0);
            $table->unsignedInteger('updated')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_runs');
        Schema::dropIfExists('products');
    }
};
