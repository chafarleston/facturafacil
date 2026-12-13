<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Código de establecimiento SUNAT (cbc:AddressTypeCode). 0000 = domicilio fiscal.
            $table->string('codigo_establecimiento', 4)->default('0000')->after('ubigeo');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('codigo_establecimiento');
        });
    }
};
