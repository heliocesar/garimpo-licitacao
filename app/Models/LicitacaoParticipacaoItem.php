<?php

namespace App\Models;

use App\Support\Catalogos;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicitacaoParticipacaoItem extends Model
{
    use HasFactory;

    /**
     * @var string
     */
    protected $table = 'licitacao_participacao_itens';

    const ORIGEM_IA_EDITAL = 'ia_edital';
    const ORIGEM_PADRAO_LEI_14133 = 'padrao_lei_14133';
    const ORIGEM_MANUAL = 'manual';

    const STATUS_ATENDIDO = 'atendido';
    const STATUS_VENCIDO = 'vencido';
    const STATUS_PENDENTE = 'pendente';
    const STATUS_GERADO_AUTOMATICO = 'gerado_automatico';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'participacao_id',
        'tenant_document_id',
        'nome_requisito',
        'categoria',
        'tipo_documento',
        'obrigatorio',
        'origem',
        'status',
        'observacao_ia',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'obrigatorio' => 'boolean',
    ];

    public function participacao(): BelongsTo
    {
        return $this->belongsTo(LicitacaoParticipacao::class, 'participacao_id');
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(TenantDocument::class, 'tenant_document_id');
    }

    /**
     * @return string
     */
    public function rotuloCategoria(): string
    {
        return Catalogos::categoriasDocumento()[$this->categoria] ?? $this->categoria;
    }

    /**
     * @return string
     */
    public function rotuloStatus(): string
    {
        $mapa = [
            self::STATUS_ATENDIDO => 'Atendido',
            self::STATUS_VENCIDO => 'Vencido no cofre',
            self::STATUS_PENDENTE => 'Pendente',
            self::STATUS_GERADO_AUTOMATICO => 'Gerado automaticamente',
        ];

        return $mapa[$this->status] ?? $this->status;
    }

    /**
     * @return string
     */
    public function classesBadgeStatus(): string
    {
        $mapa = [
            self::STATUS_ATENDIDO => 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200',
            self::STATUS_VENCIDO => 'bg-rose-50 text-rose-800 ring-1 ring-rose-200',
            self::STATUS_PENDENTE => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
            self::STATUS_GERADO_AUTOMATICO => 'bg-sky-50 text-sky-800 ring-1 ring-sky-200',
        ];

        return $mapa[$this->status] ?? 'bg-slate-100 text-slate-600';
    }

    public function sincronizarComDocumento(): void
    {
        if (! $this->tenant_document_id || ! $this->documento) {
            if ($this->status !== self::STATUS_GERADO_AUTOMATICO) {
                $this->status = self::STATUS_PENDENTE;
                $this->save();
            }

            return;
        }

        $statusDoc = $this->documento->status_validade;

        if ($statusDoc === TenantDocument::STATUS_VENCIDO) {
            $this->status = self::STATUS_VENCIDO;
        } else {
            $this->status = self::STATUS_ATENDIDO;
        }

        $this->save();
    }
}
