<?php

namespace App\Http\Requests;

use App\Models\LicitacaoParticipacao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AtualizarDossieRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'valor_proposta' => 'nullable|numeric|min:0',
            'prazo_entrega' => 'nullable|string|max:120',
            'observacoes' => 'nullable|string|max:5000',
            'status' => ['nullable', Rule::in([
                LicitacaoParticipacao::STATUS_ANALISANDO,
                LicitacaoParticipacao::STATUS_DOCUMENTACAO_PENDENTE,
                LicitacaoParticipacao::STATUS_PRONTO_PARA_PROTOCOLO,
                LicitacaoParticipacao::STATUS_PROTOCOLADO,
                LicitacaoParticipacao::STATUS_DESCARTADO,
            ])],
        ];
    }
}
