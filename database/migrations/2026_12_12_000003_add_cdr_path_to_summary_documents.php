<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('summary_documents', function (Blueprint $table) {
            // Ruta relativa del CDR dentro del disco local (storage/app).
            $table->string('cdr_path')->nullable()->after('sunat_response');
        });
    }

    public function down(): void
    {
        Schema::table('summary_documents', function (Blueprint $table) {
            $table->dropColumn('cdr_path');
        });
    }
};
