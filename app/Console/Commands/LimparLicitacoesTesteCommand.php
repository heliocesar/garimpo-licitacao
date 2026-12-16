<?php

namespace App\Console\Commands;

use App\Models\LicitacaoParticipacao;
use App\Models\PncpOportunidade;
use App\Support\PncpIntegridade;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LimparLicitacoesTesteCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'licitacoes:limpar-testes
                            {--force : Executa sem pedir confirmação}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove licitações fictícias e os vínculos de triagem, dossiê e alertas por tenant';

    /**
     * @return int
     */
    public function handle()
    {
        $colunasPayload = $this->colunasPayload();
        $ids = [];

        PncpOportunidade::query()->orderBy('id')->chunkById(200, function ($registros) use (&$ids, $colunasPayload) {
            foreach ($registros as $registro) {
                if ($this->ehTeste($registro, $colunasPayload)) {
                    $ids[] = $registro->id;
                }
            }
        });

        $remover = count($ids);

        if ($remover === 0) {
            $restantes = PncpOportunidade::query()->count();
            $this->info('Nenhum registro de teste encontrado.');
            $this->info("Registros reais restantes: {$restantes}");

            return 0;
        }

        if (! $this->option('force') && ! $this->confirm("Remover {$remover} licitação(ões) de teste e os vínculos de triagem?")) {
            $this->warn('Limpeza cancelada. Nenhum registro foi removido.');

            return 1;
        }

        foreach (array_chunk($ids, 100) as $lote) {
            $this->apagarArquivosDeDossie($lote);
            PncpOportunidade::query()->whereIn('id', $lote)->delete();
        }

        $restantes = PncpOportunidade::query()->count();

        $this->info("Registros removidos: {$remover}");
        $this->info("Registros reais restantes: {$restantes}");

        return 0;
    }

    /**
     * @return array<int, string>
     */
    protected function colunasPayload()
    {
        $colunas = [];

        foreach (['payload', 'dados_originais'] as $coluna) {
            if (Schema::hasColumn('pncp_oportunidades', $coluna)) {
                $colunas[] = $coluna;
            }
        }

        return $colunas;
    }

    /**
     * @param  \App\Models\PncpOportunidade  $registro
     * @param  array<int, string>  $colunasPayload
     * @return bool
     */
    protected function ehTeste(PncpOportunidade $registro, array $colunasPayload)
    {
        $numero = trim((string) $registro->numero_controle_pncp);
        $cnpj = PncpIntegridade::apenasDigitos($registro->cnpj_orgao);
        $prefixo = PncpIntegridade::numeroFormatoOficial($numero) ? substr($numero, 0, 14) : '';

        if (! PncpIntegridade::numeroFormatoOficial($numero)) {
            return true;
        }

        if ($prefixo !== $cnpj) {
            return true;
        }

        if (! PncpIntegridade::cnpjDigitosValidos($cnpj) || PncpIntegridade::ehMock($cnpj) || PncpIntegridade::ehMock($prefixo)) {
            return true;
        }

        if (PncpIntegridade::orgaoDeTeste($registro->orgao_nome)) {
            return true;
        }

        foreach ($colunasPayload as $coluna) {
            if (PncpIntegridade::payloadVazio($registro->{$coluna})) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, int>  $ids
     * @return void
     */
    protected function apagarArquivosDeDossie(array $ids)
    {
        $participacoes = LicitacaoParticipacao::query()
            ->whereIn('licitacao_id', $ids)
            ->get(['id', 'tenant_id', 'edital_arquivo_path', 'zip_path']);

        foreach ($participacoes as $participacao) {
            $disco = Storage::disk('private');

            if ($participacao->edital_arquivo_path) {
                $disco->delete($participacao->edital_arquivo_path);
            }

            if ($participacao->zip_path) {
                $disco->delete($participacao->zip_path);
            }

            $disco->deleteDirectory('tenants/'.$participacao->tenant_id.'/dossies/'.$participacao->id);
        }
    }
}
