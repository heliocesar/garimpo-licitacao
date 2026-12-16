<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LicitacaoParticipacao extends Model
{
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'licitacao_participacoes';

    const STATUS_ANALISANDO = 'analisando';
    const STATUS_DOCUMENTACAO_PENDENTE = 'documentacao_pendente';
    const STATUS_PRONTO_PARA_PROTOCOLO = 'pronto_para_protocolo';
    const STATUS_PROTOCOLADO = 'protocolado';
    const STATUS_DESCARTADO = 'descartado';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'licitacao_id',
        'status',
        'edital_url',
        'edital_arquivo_path',
        'edital_texto_extraido',
        'requisitos_ia_json',
        'valor_proposta',
        'prazo_entrega',
        'observacoes',
        'zip_path',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'requisitos_ia_json' => 'array',
        'valor_proposta' => 'float',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function licitacao(): BelongsTo
    {
        return $this->belongsTo(PncpOportunidade::class, 'licitacao_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(LicitacaoParticipacaoItem::class, 'participacao_id');
    }

    /**
     * Recalcula o status a partir do checklist (não sobrescreve protocolado/descartado).
     *
     * @return void
     */
    public function sincronizarStatusPeloChecklist(): void
    {
        if (in_array($this->status, [self::STATUS_PROTOCOLADO, self::STATUS_DESCARTADO], true)) {
            return;
        }

        $obrigatorios = $this->itens->where('obrigatorio', true);

        if ($obrigatorios->isEmpty()) {
            $this->status = self::STATUS_ANALISANDO;
            $this->save();

            return;
        }

        $pendentes = $obrigatorios->whereIn('status', ['pendente', 'vencido']);

        $this->status = $pendentes->isEmpty()
            ? self::STATUS_PRONTO_PARA_PROTOCOLO
            : self::STATUS_DOCUMENTACAO_PENDENTE;

        $this->save();
    }
}
