<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductLabelTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'nombre',
        'size_key',
        'layout_json',
        'es_predeterminada',
    ];

    protected $casts = [
        'layout_json' => 'array',
        'es_predeterminada' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
