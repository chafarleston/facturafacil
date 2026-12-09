<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('invoices', 'cr_clave')) {
            return;
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('cr_clave', 50)->nullable()->after('sunat_fecha');
            $table->string('cr_consecutivo', 20)->nullable()->after('cr_clave');
            $table->string('cr_tipo_comprobante', 20)->nullable()->after('cr_consecutivo');
            $table->string('cr_estado', 20)->nullable()->after('cr_tipo_comprobante');
            $table->text('cr_respuesta')->nullable()->after('cr_estado');
            $table->longText('cr_xml_firmado')->nullable()->after('cr_respuesta');
            $table->timestamp('cr_emitido_at')->nullable()->after('cr_xml_firmado');
            $table->unique('cr_clave', 'invoices_cr_clave_unique');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('invoices', 'cr_clave')) {
            return;
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('invoices_cr_clave_unique');
            $table->dropColumn([
                'cr_clave',
                'cr_consecutivo',
                'cr_tipo_comprobante',
                'cr_estado',
                'cr_respuesta',
                'cr_xml_firmado',
                'cr_emitido_at',
            ]);
        });
    }
};
