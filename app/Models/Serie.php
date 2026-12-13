<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Serie extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'tipo_documento', 'serie', 'numero_actual', 'estado'
    ];

    protected $table = 'series';

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Series por defecto de una empresa. No reinicia correlativos si ya existen.
    public static function ensureDefaultsForCompany(int $companyId): void
    {
        $defaults = [
            ['serie' => 'F001', 'tipo_documento' => '01'],
            ['serie' => 'B001', 'tipo_documento' => '03'],
            ['serie' => 'NV01', 'tipo_documento' => 'NV'],
            ['serie' => 'FC01', 'tipo_documento' => '07'],
            ['serie' => 'BC01', 'tipo_documento' => '07'],
            ['serie' => 'FD01', 'tipo_documento' => '08'],
            ['serie' => 'BD01', 'tipo_documento' => '08'],
            ['serie' => 'T001', 'tipo_documento' => '09'],
            ['serie' => 'R001', 'tipo_documento' => '20'],
            ['serie' => 'P001', 'tipo_documento' => '40'],
        ];

        foreach ($defaults as $default) {
            static::firstOrCreate(
                [
                    'company_id' => $companyId,
                    'tipo_documento' => $default['tipo_documento'],
                    'serie' => $default['serie'],
                ],
                [
                    'numero_actual' => 0,
                    'estado' => 'ACTIVO',
                ]
            );
        }
    }

    public function getNextNumber(): int
    {
        return $this->numero_actual + 1;
    }

    public function incrementNumber(): void
    {
        $this->increment('numero_actual');
    }
}