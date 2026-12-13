<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'customer_id', 'tipo_documento', 'serie', 'numero',
        'fecha_emision', 'hora_emision', 'fecha_vencimiento', 'moneda',
        'gravado', 'exonerado', 'inafecto', 'exento', 'igv', 'total', 'total_letras',
        'subtotal',
        'observaciones', 'codigo_hash', 'xml_path', 'pdf_path', 'cdr_path',
        'sunat_response', 'sunat_estado', 'sunat_ticket', 'sunat_cdr',
        'sunat_serie', 'sunat_numero', 'sunat_fecha',
        'sunat_code', 'sunat_description', 'xml_firmado',
        'metodo_pago', 'referencia_pago', 'exclude_from_totals',
    ];

    // Plazo SUNAT para enviar el comprobante: 3 días calendario contando la fecha de emisión.
    public const DIAS_PLAZO_ENVIO = 3;

    // Error SUNAT: el usuario SOL no tiene el perfil para emitir comprobantes electrónicos.
    public const CODIGO_ERROR_PERFIL = '0111';

    // Documentos que aún están dentro del plazo para enviarse o reintentarse.
    public function scopeDentroDelPlazoEnvio($query, ?int $dias = null)
    {
        $dias = $dias ?? self::DIAS_PLAZO_ENVIO;
        $desde = now()->subDays(max(0, $dias - 1))->toDateString();

        return $query->whereDate('fecha_emision', '>=', $desde);
    }

    // true si la fecha de emisión está dentro del plazo SUNAT (3 días contando el día de emisión).
    public function estaDentroDelPlazoEnvio(?int $dias = null): bool
    {
        if (!$this->fecha_emision) {
            return true;
        }

        try {
            $emision = \Carbon\Carbon::parse($this->fecha_emision)->startOfDay();
        } catch (\Throwable $e) {
            return true;
        }

        $dias = $dias ?? self::DIAS_PLAZO_ENVIO;

        return $emision->gte(now()->startOfDay()->subDays(max(0, $dias - 1)));
    }

    // Rechazo por perfil SOL (0111): es la única excepción al plazo de 3 días.
    public function esErrorPerfilSunat(): bool
    {
        return (string) $this->sunat_code === self::CODIGO_ERROR_PERFIL
            || str_contains((string) $this->sunat_description, 'No tiene el perfil');
    }

    // Puede reenviarse dentro del plazo o, fuera de plazo, solo si fue rechazado por 0111.
    public function puedeReintentarse(?int $dias = null): bool
    {
        return $this->estaDentroDelPlazoEnvio($dias) || $this->esErrorPerfilSunat();
    }

    // Estados reintentables: PENDIENTE/ERROR + RECHAZADO 0111 (perfil SOL).
    public function scopeReintentableSunat($query, array $estados = ['PENDIENTE', 'ERROR'])
    {
        return $query->where(function ($q) use ($estados) {
            $q->whereIn('sunat_estado', $estados)
                ->orWhere(function ($q2) {
                    $q2->where('sunat_estado', 'RECHAZADO')
                        ->where('sunat_code', self::CODIGO_ERROR_PERFIL);
                });
        });
    }

    // Dentro del plazo de 3 días o, fuera de plazo, solo si es un 0111.
    public function scopeDentroDelPlazoOErrorPerfil($query, ?int $dias = null)
    {
        $limite = now()->subDays(max(0, ($dias ?? self::DIAS_PLAZO_ENVIO) - 1))->toDateString();

        return $query->where(function ($q) use ($limite) {
            $q->whereDate('fecha_emision', '>=', $limite)
                ->orWhere('sunat_code', self::CODIGO_ERROR_PERFIL);
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }
    
    public function creditNote()
    {
        return $this->belongsTo(Invoice::class, 'credit_note_id');
    }
    
    public function originalInvoice()
    {
        return $this->hasOne(Invoice::class, 'credit_note_id', 'id');
    }

    public function getFullNumberAttribute(): string
    {
        return $this->serie . '-' . str_pad($this->numero, 8, '0', STR_PAD_LEFT);
    }

    public function getDocumentTypeNameAttribute(): string
    {
        $types = [
            '01' => 'Factura',
            '03' => 'Boleta',
            '07' => 'Nota de Crédito',
            '08' => 'Nota de Débito',
            'NV' => 'Nota de Venta',
        ];
        return $types[$this->tipo_documento] ?? $this->tipo_documento;
    }

    // Nota de Venta helper
    public function isNotaVenta(): bool
    {
        return $this->tipo_documento === 'NV';
    }

    // Scope to exclude from totals if needed
    public function scopeExcludeFromTotals($query)
    {
        return $query->where('exclude_from_totals', false);
    }
}
