<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_label_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->string('nombre', 80);
            $table->string('size_key', 20);
            $table->json('layout_json');
            $table->boolean('es_predeterminada')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'size_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_label_templates');
    }
};
