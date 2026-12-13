<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'ruc', 'razon_social', 'nombre_comercial', 'direccion',
        'departamento', 'provincia', 'distrito', 'ubigeo', 'codigo_establecimiento',
        'telefono', 'email', 'logo', 'certificado_path',
        'certificado_password', 'certificado_vence',
        'tipo_contribuyente', 'estado',
        'soap_type_id', 'soap_username', 'soap_password', 'certificate',
        'gre_client_id', 'gre_client_secret',
        'order_mode', 'tax_type', 'igv_percent', 'reduced_igv_percent',
    ];

    protected $casts = [
        'igv_percent' => 'decimal:2',
        'reduced_igv_percent' => 'decimal:2',
    ];

    // Normaliza el código de establecimiento a 4 dígitos (0000 = domicilio fiscal).
    public function setCodigoEstablecimientoAttribute($value): void
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        $this->attributes['codigo_establecimiento'] = str_pad(substr($digits, -4), 4, '0', STR_PAD_LEFT);
    }

    // Código de establecimiento que se envía a SUNAT.
    public function codigoEstablecimientoSunat(): string
    {
        $codigo = (string) ($this->codigo_establecimiento ?? '');

        return $codigo === '' ? '0000' : str_pad($codigo, 4, '0', STR_PAD_LEFT);
    }

    // Quita el RUC del usuario SOL: Greenter arma el usuario como RUC + usuario.
    public static function normalizarSoapUser(?string $user, ?string $ruc): string
    {
        $user = trim((string) $user);
        $ruc = trim((string) $ruc);

        if ($ruc !== '' && str_starts_with($user, $ruc)) {
            $user = substr($user, strlen($ruc));
        }

        return $user;
    }

    // Usuario SOL listo para setClaveSOL() (sin el RUC; vacío = usuario principal).
    public function soapUserForSee(): string
    {
        return static::normalizarSoapUser($this->soap_username, $this->ruc);
    }

    public function getActiveIgvPercent(): float
    {
        return $this->tax_type === 'restaurant'
            ? (float)($this->reduced_igv_percent ?? 10.50)
            : (float)($this->igv_percent ?? 18.00);
    }

    public function getIgvRate(): float
    {
        return $this->getActiveIgvPercent() / 100;
    }

    public function hasCertificate()
    {
        return $this->certificate && file_exists(storage_path('app/certificates/' . $this->certificate));
    }

    // Fecha de vencimiento del certificado (Carbon) o null si no está definida.
    public function certificadoVenceFecha(): ?\Carbon\Carbon
    {
        if (!$this->certificado_vence) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($this->certificado_vence)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    // Días restantes hasta el vencimiento (negativo si ya venció).
    public function certificadoDiasRestantes(): ?int
    {
        $vence = $this->certificadoVenceFecha();

        return $vence ? (int) now()->startOfDay()->diffInDays($vence, false) : null;
    }

    // Aviso del certificado: VENCIDO o POR_VENCER dentro de la ventana indicada.
    public function certificadoAlerta(int $dias = 14): ?array
    {
        $vence = $this->certificadoVenceFecha();
        $restantes = $this->certificadoDiasRestantes();

        if (!$vence || $restantes === null || $restantes > $dias) {
            return null;
        }

        return [
            'estado' => $restantes < 0 ? 'VENCIDO' : 'POR_VENCER',
            'dias' => $restantes,
            'vence' => $vence->toDateString(),
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function getTipoContribuyenteNombre()
    {
        $tipos = [
            '01' => 'Persona Natural sin Negocio',
            '02' => 'Persona Natural con Negocio',
            '03' => 'Sociedad Conyugal sin Negocio',
            '04' => 'Sociedad Conyugal con Negocio',
            '05' => 'Sucesión Indivisa sin Negocio',
            '06' => 'Sucesión Indivisa con Negocio',
            '07' => 'Empresa Individual de Resp. Ltda',
            '08' => 'Sociedad Civil',
            '09' => 'Sociedad Irregular',
            '10' => 'Asociación en Participación',
            '11' => 'Asociación',
            '12' => 'Fundación',
            '13' => 'Sociedad en Comandita Simple',
            '14' => 'Sociedad Colectiva',
            '15' => 'Instituciones Públicas',
            '16' => 'Instituciones Religiosas',
            '17' => 'Sociedad de Beneficencia',
            '18' => 'Entidades de Auxilio Mutuo',
            '19' => 'Universidad, Centros Educativos',
            '20' => 'Gobierno Regional/Local',
            '21' => 'Gobierno Central',
            '22' => 'Comunidad Laboral',
            '23' => 'Comunidad Campesina',
            '24' => 'Cooperativas',
            '25' => 'Empresa de Propiedad Social',
            '26' => 'Sociedad Anónima',
            '27' => 'Sociedad en Comandita por Acciones',
            '28' => 'Sociedad Com.Resp. Ltda',
            '29' => 'Sucursal Empresa Extranjera',
            '30' => 'Empresa de Derecho Público',
            '31' => 'Empresa Estatal de Derecho Privado',
            '32' => 'Empresa de Economía Mixta',
            '33' => 'Accionariado del Estado',
            '34' => 'Misiones Diplomáticas',
            '35' => 'Junta de Propietarios',
            '36' => 'Oficina de Representación',
            '37' => 'Fondos Mutuos de Inversión',
            '38' => 'Sociedad Anónima Abierta',
            '39' => 'Sociedad Anónima Cerrada',
            '40' => 'Contratos de Colaboración',
            '41' => 'Entidad Coop.Técnica',
            '42' => 'Comunidad de Bienes',
            '43' => 'Sociedad Minera de Resp. Ltda',
            '44' => 'Asociación No Inscritos',
            '45' => 'Partidos Políticos',
            '46' => 'Asociación de Hecho',
            '47' => 'CAFAES',
            '48' => 'Sindicatos',
            '49' => 'Colegios Profesionales',
            '50' => 'Comités Inscritos',
        ];
        return $tipos[$this->tipo_contribuyente] ?? $this->tipo_contribuyente;
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function series()
    {
        return $this->hasMany(Serie::class);
    }
    
    public static function getMainCompany()
    {
        $company = self::where('is_main', true)->first();
        if (!$company) {
            $company = self::whereIn('estado', ['ACTIVO', 1])->first();
        }
        return $company;
    }

    public static function mainCompanyId(): int
    {
        return (int) \Illuminate\Support\Facades\Cache::rememberForever('company_main_id', function () {
            return optional(static::getMainCompany())->id;
        });
    }

    public static function orderMode(): string
    {
        return \Illuminate\Support\Facades\Cache::rememberForever('company_order_mode', function () {
            return optional(static::getMainCompany())->order_mode ?? 'kds';
        });
    }

    public static function clearCache(): void
    {
        \Illuminate\Support\Facades\Cache::forget('company_main_id');
        \Illuminate\Support\Facades\Cache::forget('company_order_mode');
    }

    public function getLogoUrl()
    {
        if ($this->logo && \Storage::disk('public')->exists($this->logo)) {
            return asset('storage/' . $this->logo);
        }
        return null;
    }
}