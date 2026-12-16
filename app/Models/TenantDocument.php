<?php

namespace App\Models;

use App\Support\Catalogos;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TenantDocument extends Model
{
    use HasFactory;

    const STATUS_VALIDO = 'valido';
    const STATUS_VENCENDO = 'vencendo';
    const STATUS_VENCIDO = 'vencido';
    const STATUS_PERMANENTE = 'permanente';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'tenant_id',
        'categoria',
        'tipo_documento',
        'nome_exibicao',
        'arquivo_path',
        'arquivo_nome_original',
        'data_emissao',
        'data_validade',
        'sem_validade',
        'observacoes',
        'alerta_vencimento_enviado_em',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'data_emissao' => 'date',
        'data_validade' => 'date',
        'sem_validade' => 'boolean',
        'alerta_vencimento_enviado_em' => 'datetime',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'status_validade',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function participacaoItens(): HasMany
    {
        return $this->hasMany(LicitacaoParticipacaoItem::class);
    }

    /**
     * valido | vencendo (<= 15 dias) | vencido | permanente
     *
     * @return string
     */
    public function getStatusValidadeAttribute(): string
    {
        if ($this->sem_validade) {
            return self::STATUS_PERMANENTE;
        }

        if (! $this->data_validade) {
            return self::STATUS_VALIDO;
        }

        $hoje = Carbon::today();
        $validade = $this->data_validade->copy()->startOfDay();

        if ($validade->lt($hoje)) {
            return self::STATUS_VENCIDO;
        }

        if ($hoje->diffInDays($validade) <= 15) {
            return self::STATUS_VENCENDO;
        }

        return self::STATUS_VALIDO;
    }

    /**
     * Dias até o vencimento. Negativo = já vencido. Null = sem data / permanente.
     *
     * @return int|null
     */
    public function diasParaVencer()
    {
        if ($this->sem_validade || ! $this->data_validade) {
            return null;
        }

        return Carbon::today()->diffInDays($this->data_validade->copy()->startOfDay(), false);
    }

    /**
     * @return string
     */
    public function rotuloStatusValidade(): string
    {
        return Catalogos::statusValidade()[$this->status_validade] ?? $this->status_validade;
    }

    /**
     * Classes Tailwind do badge de validade.
     *
     * @return string
     */
    public function classesBadgeValidade(): string
    {
        return Catalogos::classesBadgeValidade($this->status_validade);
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
    public function rotuloTipo(): string
    {
        $tipos = Catalogos::tiposDocumento();

        return $tipos[$this->tipo_documento]['nome'] ?? $this->nome_exibicao;
    }
}
