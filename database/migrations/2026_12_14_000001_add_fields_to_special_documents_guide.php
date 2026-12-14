<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('special_documents', function (Blueprint $table) {
            $table->string('orden_pedido', 255)->nullable()->after('observacion');
            $table->string('rel_doc_tipo', 2)->nullable()->after('orden_pedido');
            $table->string('rel_doc_numero', 30)->nullable()->after('rel_doc_tipo');
            $table->string('comprador_tipo_doc', 2)->nullable()->after('rel_doc_numero');
            $table->string('comprador_num_doc', 15)->nullable()->after('comprador_tipo_doc');
            $table->string('comprador_razon_social', 255)->nullable()->after('comprador_num_doc');
            $table->date('fecha_entrega_transportista')->nullable()->after('comprador_razon_social');
            $table->boolean('indicador_m1_l')->default(false)->after('fecha_entrega_transportista');
            $table->string('vehiculo_placa_semirremolque', 20)->nullable()->after('indicador_m1_l');
            $table->date('chofer_licencia_vencimiento')->nullable()->after('vehiculo_placa_semirremolque');
        });

        // Observaciones de la guía modelo: hasta 1500 caracteres.
        Schema::table('special_documents', function (Blueprint $table) {
            $table->text('observacion')->nullable()->change();
        });

        Schema::table('special_document_items', function (Blueprint $table) {
            $table->string('lote', 100)->nullable()->after('unidad');
            $table->string('serie', 100)->nullable()->after('lote');
        });
    }

    public function down(): void
    {
        Schema::table('special_document_items', function (Blueprint $table) {
            $table->dropColumn(['lote', 'serie']);
        });

        Schema::table('special_documents', function (Blueprint $table) {
            $table->string('observacion')->nullable()->change();
        });

        Schema::table('special_documents', function (Blueprint $table) {
            $table->dropColumn([
                'orden_pedido', 'rel_doc_tipo', 'rel_doc_numero',
                'comprador_tipo_doc', 'comprador_num_doc', 'comprador_razon_social',
                'fecha_entrega_transportista', 'indicador_m1_l',
                'vehiculo_placa_semirremolque', 'chofer_licencia_vencimiento',
            ]);
        });
    }
};
