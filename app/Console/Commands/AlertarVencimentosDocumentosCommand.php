<?php

namespace App\Console\Commands;

use App\Models\TenantDocument;
use App\Services\EvolutionWhatsappService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AlertarVencimentosDocumentosCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'documentos:alertar-vencimentos
                            {--dry-run : Lista os alertas sem enviar WhatsApp}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Alerta por WhatsApp documentos do cofre que vencem em 15 dias, 5 dias, hoje ou já vencidos';

    /**
     * @param  \App\Services\EvolutionWhatsappService  $whatsapp
     * @return int
     */
    public function handle(EvolutionWhatsappService $whatsapp)
    {
        $hoje = Carbon::today();
        $limite = $hoje->copy()->addDays(15);

        $documentos = TenantDocument::query()
            ->with('tenant')
            ->where('sem_validade', false)
            ->whereNotNull('data_validade')
            ->whereDate('data_validade', '<=', $limite)
            ->get();

        $enviados = 0;
        $ignorados = 0;

        foreach ($documentos as $documento) {
            $dias = $hoje->diffInDays($documento->data_validade->copy()->startOfDay(), false);
            $faixa = $this->faixaAlerta($dias);

            if ($faixa === null) {
                $ignorados++;
                continue;
            }

            if (! $this->deveAlertar($documento, $faixa, $hoje)) {
                $ignorados++;
                continue;
            }

            $tenant = $documento->tenant;
            $numero = $tenant ? $tenant->whatsapp_alerta : null;
            $mensagem = $this->montarMensagem($documento, $faixa, $dias);

            $this->line(sprintf(
                '[%s] tenant=%s doc=%s validade=%s',
                $faixa,
                $tenant ? $tenant->nome_empresa : '?',
                $documento->nome_exibicao,
                $documento->data_validade->format('d/m/Y')
            ));

            if ($this->option('dry-run')) {
                $enviados++;
                continue;
            }

            if (! $numero) {
                $this->warn('  sem WhatsApp no tenant — pulado');
                $ignorados++;
                continue;
            }

            if (! $whatsapp->configurado()) {
                $this->warn('  Evolution API não configurada — pulado');
                $ignorados++;
                continue;
            }

            if (! $whatsapp->enviarTexto($numero, $mensagem)) {
                $this->warn('  falha no envio');
                $ignorados++;
                continue;
            }

            $documento->alerta_vencimento_enviado_em = now();
            $documento->save();
            $enviados++;
            sleep(1);
        }

        $this->info("Alertas enviados: {$enviados}. Ignorados: {$ignorados}.");

        return 0;
    }

    /**
     * 15 | 5 | vencido — ou null se ainda não entra em janela de alerta.
     *
     * @param  int  $diasRestantes
     * @return string|null
     */
    protected function faixaAlerta($diasRestantes)
    {
        if ($diasRestantes <= 0) {
            return 'vencido';
        }

        if ($diasRestantes <= 5) {
            return '5';
        }

        if ($diasRestantes <= 15) {
            return '15';
        }

        return null;
    }

    /**
     * Evita spam diário: só reenvia ao entrar numa faixa mais urgente.
     *
     * @param  \App\Models\TenantDocument  $documento
     * @param  string  $faixaAtual
     * @param  \Carbon\Carbon  $hoje
     * @return bool
     */
    protected function deveAlertar(TenantDocument $documento, $faixaAtual, Carbon $hoje)
    {
        $ultimo = $documento->alerta_vencimento_enviado_em;

        if (! $ultimo) {
            return true;
        }

        if ($ultimo->copy()->startOfDay()->equalTo($hoje)) {
            return false;
        }

        $diasQuandoEnviou = $ultimo->copy()->startOfDay()
            ->diffInDays($documento->data_validade->copy()->startOfDay(), false);
        $faixaAnterior = $this->faixaAlerta($diasQuandoEnviou);

        return $faixaAnterior !== $faixaAtual;
    }

    /**
     * @param  \App\Models\TenantDocument  $documento
     * @param  string  $faixa
     * @param  int  $dias
     * @return string
     */
    protected function montarMensagem(TenantDocument $documento, $faixa, $dias)
    {
        $empresa = optional($documento->tenant)->nome_empresa ?: 'sua empresa';
        $validade = $documento->data_validade->format('d/m/Y');
        $nome = $documento->nome_exibicao;

        if ($faixa === 'vencido') {
            $cabeca = $dias < 0
                ? 'VENCIDO há '.abs($dias).' dia(s)'
                : 'VENCE HOJE';

            return "Garimpo Licitação — Cofre de documentos\n"
                ."{$empresa}\n\n"
                ."⚠️ {$cabeca}: {$nome}\n"
                ."Validade: {$validade}\n\n"
                .'Substitua o arquivo no cofre para não protocolar documentação vencida.';
        }

        $prazo = $dias === 1 ? '1 dia' : "{$dias} dias";

        return "Garimpo Licitação — Cofre de documentos\n"
            ."{$empresa}\n\n"
            ."O documento \"{$nome}\" vence em {$prazo} ({$validade}).\n"
            .'Renove e faça o upload no cofre para manter a habilitação em dia.';
    }
}
