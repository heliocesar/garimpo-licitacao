<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantOportunidade extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'pncp_oportunidade_id',
        'tenant_filtro_id',
        'status_triagem',
        'observacoes',
        'notificado_whatsapp',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'notificado_whatsapp' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pncpOportunidade(): BelongsTo
    {
        return $this->belongsTo(PncpOportunidade::class);
    }

    public function filtro(): BelongsTo
    {
        return $this->belongsTo(TenantFiltro::class, 'tenant_filtro_id');
    }
}
