<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantFiltro extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'nome_perfil',
        'palavras_inclusao',
        'palavras_exclusao',
        'ufs',
        'valor_minimo',
        'valor_maximo',
        'modalidades',
        'ativo',
        'notificar_whatsapp',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'modalidades' => '[8]',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'palavras_inclusao' => 'array',
        'palavras_exclusao' => 'array',
        'ufs' => 'array',
        'modalidades' => 'array',
        'ativo' => 'boolean',
        'notificar_whatsapp' => 'boolean',
        'valor_minimo' => 'float',
        'valor_maximo' => 'float',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function oportunidades(): HasMany
    {
        return $this->hasMany(TenantOportunidade::class);
    }
}
