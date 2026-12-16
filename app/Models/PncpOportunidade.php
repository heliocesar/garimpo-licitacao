<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PncpOportunidade extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'numero_controle_pncp',
        'codigo_modalidade',
        'modalidade_nome',
        'cnpj_orgao',
        'orgao_nome',
        'uf',
        'municipio',
        'objeto_compra',
        'valor_estimado',
        'data_publicacao',
        'data_encerramento',
        'link_pncp',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'codigo_modalidade' => 'integer',
        'valor_estimado' => 'float',
        'data_publicacao' => 'datetime',
        'data_encerramento' => 'datetime',
    ];

    public function tenantOportunidades(): HasMany
    {
        return $this->hasMany(TenantOportunidade::class);
    }

    public function participacoes(): HasMany
    {
        return $this->hasMany(LicitacaoParticipacao::class, 'licitacao_id');
    }
}
