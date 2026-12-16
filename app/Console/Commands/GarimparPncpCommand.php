<?php

namespace App\Console\Commands;

use App\Models\PncpOportunidade;
use App\Models\Tenant;
use App\Models\TenantFiltro;
use App\Models\TenantOportunidade;
use App\Services\FiltroMatcherService;
use App\Services\OportunidadeDistributorService;
use App\Services\PncpConsultaService;
use App\Support\PncpIntegridade;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GarimparPncpCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'garimpo:pncp
                            {--dias=20 : Dias a somar na dataFinal da consulta oficial}
                            {--max-paginas=15 : Limite de páginas por modalidade}
                            {--tenant= : ID do tenant (Garimpar Agora usa o cliente logado)}
                            {--sem-whatsapp : Não envia alertas no WhatsApp}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Coleta licitações na API oficial do PNCP (consulta/v1) e distribui a triagem';

    /**
     * Itens recusados pela trava de integridade nesta execução.
     *
     * @var int
     */
    protected $descartadas = 0;

    /**
     * Execute the console command.
     *
     * @param  \App\Services\FiltroMatcherService  $matcher
     * @param  \App\Services\PncpConsultaService  $pncp
     * @param  \App\Services\OportunidadeDistributorService  $distributor
     * @return int
     */
    public function handle(FiltroMatcherService $matcher, PncpConsultaService $pncp, OportunidadeDistributorService $distributor)
    {
        $maxPaginas = max(1, (int) $this->option('max-paginas'));
        $dias = max(1, (int) $this->option('dias'));
        $dataInicial = Carbon::today()->format('Ymd');
        $dataFinal = Carbon::today()->addDays($dias)->format('Ymd');
        $tenants = $this->tenantsAlvo();
        $filtros = $tenants->pluck('filtros')->flatten();

        if ($filtros->isEmpty()) {
            $this->warn('Nenhum filtro ativo para garimpar.');

            return 0;
        }

        $buscas = $this->montarBuscas($filtros);
        $this->info('Consultas na API oficial do PNCP: '.$buscas->count().' (modalidade'.($this->option('tenant') ? ' do tenant' : '').') | '.$dataInicial.'–'.$dataFinal.' | máx. páginas: '.$maxPaginas);

        $coletadas = collect();

        foreach ($buscas as $busca) {
            $coletadas = $coletadas->merge(
                $this->coletarBusca($pncp, $busca, $maxPaginas, $dataInicial, $dataFinal)
            );
        }

        $coletadas = $coletadas->unique('id')->values();
        $this->info("Oportunidades gravadas na base central nesta execução: {$coletadas->count()}");
        $this->info("Itens descartados por integridade PNCP: {$this->descartadas}");

        $this->distribuirParaTenants($coletadas, $matcher);

        $novosReprocessados = 0;
        $removidos = 0;
        foreach ($tenants as $tenant) {
            $novosReprocessados += $distributor->reprocessarTenant($tenant);
            $removidos += $distributor->limparIncompativeis($tenant);
        }

        $this->info("Reprocessamento da base: +{$novosReprocessados} | removidas por não bater no filtro: {$removidos}");

        return 0;
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    protected function tenantsAlvo()
    {
        $query = Tenant::query()
            ->where('ativo', true)
            ->where(function ($q) {
                $q->whereNull('expira_em')
                    ->orWhereDate('expira_em', '>=', now()->toDateString());
            })
            ->with(['filtros' => function ($q) {
                $q->where('ativo', true);
            }]);

        if ($this->option('tenant')) {
            $query->where('id', (int) $this->option('tenant'));
        }

        return $query->get();
    }

    /**
     * @param  \Illuminate\Support\Collection  $filtros
     * @return \Illuminate\Support\Collection
     */
    protected function montarBuscas($filtros)
    {
        $buscas = [];

        foreach ($filtros as $filtro) {
            $modalidades = array_values(array_unique(array_map('intval', $filtro->modalidades ?: [8])));
            $ufs = array_values(array_filter(array_map('strtoupper', $filtro->ufs ?: [])));
            $ufUnica = count($ufs) === 1 ? $ufs[0] : null;

            foreach ($modalidades as $modalidade) {
                if ($modalidade < 1) {
                    continue;
                }

                $chave = $modalidade.'|'.($ufUnica ?: '*');
                $buscas[$chave] = [
                    'modalidade' => $modalidade,
                    'uf' => $ufUnica,
                ];
            }
        }

        return collect(array_values($buscas));
    }

    /**
     * @param  \App\Services\PncpConsultaService  $pncp
     * @param  array<string, mixed>  $busca
     * @param  int  $maxPaginas
     * @param  string  $dataInicial
     * @param  string  $dataFinal
     * @return \Illuminate\Support\Collection
     */
    protected function coletarBusca(PncpConsultaService $pncp, array $busca, $maxPaginas, $dataInicial, $dataFinal)
    {
        $salvas = collect();
        $totalPaginas = $maxPaginas;
        $rotulo = 'modalidade '.$busca['modalidade'].($busca['uf'] ? ' / '.$busca['uf'] : '');

        for ($pagina = 1; $pagina <= $totalPaginas && $pagina <= $maxPaginas; $pagina++) {
            $this->line("Consulta PNCP «{$rotulo}» — página {$pagina}");

            try {
                $resultado = $pncp->buscarPropostas(
                    $busca['modalidade'],
                    $busca['uf'],
                    $dataInicial,
                    $dataFinal,
                    $pagina,
                    10
                );
            } catch (\Throwable $e) {
                $this->warn("Falha na consulta PNCP ({$rotulo}, página {$pagina}): {$e->getMessage()}");
                usleep(150000);
                continue;
            }

            usleep(150000);

            $oficial = ! empty($resultado['fonte_oficial']);
            $itens = $resultado['items'] ?? [];
            if (! $oficial || ! is_array($itens) || $itens === []) {
                break;
            }

            $totalPaginasResposta = (int) ($resultado['total_paginas'] ?? 0);
            if ($totalPaginasResposta > 0) {
                $totalPaginas = min($maxPaginas, $totalPaginasResposta);
            }

            foreach ($itens as $item) {
                if (! is_array($item)) {
                    $this->descartarItem('item da consulta PNCP não é um objeto', null, null);

                    continue;
                }

                $oportunidade = $this->salvarOportunidadeBusca($item, true);

                if ($oportunidade) {
                    $salvas->push($oportunidade);
                }
            }
        }

        return $salvas;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  bool  $fonteOficial
     * @return \App\Models\PncpOportunidade|null
     */
    protected function salvarOportunidadeBusca(array $item, $fonteOficial = false)
    {
        $numero = isset($item['numeroControlePNCP']) ? trim((string) $item['numeroControlePNCP']) : '';
        $orgao = isset($item['orgaoEntidade']) && is_array($item['orgaoEntidade']) ? $item['orgaoEntidade'] : [];
        $cnpj = isset($orgao['cnpj']) ? (string) $orgao['cnpj'] : '';

        if (! $fonteOficial) {
            $this->descartarItem('item não veio da resposta HTTP 200 da API oficial do PNCP', $numero, $cnpj);

            return null;
        }

        $motivo = PncpIntegridade::motivoDescarteImportacao($numero, $cnpj);
        if ($motivo !== null) {
            $this->descartarItem($motivo, $numero, $cnpj);

            return null;
        }

        $unidade = isset($item['unidadeOrgao']) && is_array($item['unidadeOrgao']) ? $item['unidadeOrgao'] : [];
        $anoCompra = $item['anoCompra'] ?? null;
        $sequencial = $item['sequencialCompra'] ?? null;

        if (! $anoCompra || ! $sequencial) {
            if (preg_match('/^\d{14}-\d-(\d{6})\/(\d{4})$/', $numero, $partes)) {
                $sequencial = $sequencial ?: (int) $partes[1];
                $anoCompra = $anoCompra ?: $partes[2];
            }
        }

        $objeto = trim((string) ($item['objetoCompra'] ?? ''));
        $orgaoNome = trim((string) ($orgao['razaoSocial'] ?? ''));

        $dados = [
            'codigo_modalidade' => (int) ($item['modalidadeId'] ?? 0),
            'modalidade_nome' => $item['modalidadeNome'] ?? null,
            'cnpj_orgao' => substr(PncpIntegridade::apenasDigitos($cnpj), 0, 20),
            'orgao_nome' => $orgaoNome !== '' ? $orgaoNome : 'Não informado',
            'uf' => $unidade['ufSigla'] ?? null,
            'municipio' => $unidade['municipioNome'] ?? null,
            'objeto_compra' => $objeto !== '' ? $objeto : 'Não informado',
            'valor_estimado' => $item['valorTotalEstimado'] ?? null,
            'data_publicacao' => $this->parseData($item['dataPublicacaoPncp'] ?? null),
            'data_encerramento' => $this->parseData($item['dataEncerramentoProposta'] ?? null),
            'link_pncp' => $this->montarLinkPncp($cnpj, $anoCompra, $sequencial),
        ];

        return PncpOportunidade::updateOrCreate(
            ['numero_controle_pncp' => $numero],
            $dados
        );
    }

    /**
     * @param  string  $motivo
     * @param  string|null  $numero
     * @param  string|null  $cnpj
     * @return void
     */
    protected function descartarItem($motivo, $numero, $cnpj)
    {
        $this->descartadas++;

        Log::warning('Licitação descartada antes de persistir.', [
            'motivo' => $motivo,
            'numero_controle_pncp' => $numero,
            'cnpj' => $cnpj,
        ]);
    }

    /**
     * @param  string|null  $cnpj
     * @param  mixed  $anoCompra
     * @param  mixed  $sequencial
     * @return string
     */
    protected function montarLinkPncp($cnpj, $anoCompra, $sequencial)
    {
        $cnpjLimpo = preg_replace('/\D+/', '', (string) $cnpj);

        return sprintf(
            'https://pncp.gov.br/app/editais/%s/%s/%s',
            $cnpjLimpo,
            $anoCompra,
            $sequencial
        );
    }

    /**
     * @param  mixed  $valor
     * @return string|null
     */
    protected function parseData($valor)
    {
        if (! $valor) {
            return null;
        }

        try {
            return Carbon::parse($valor)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @param  \Illuminate\Support\Collection  $oportunidades
     * @param  \App\Services\FiltroMatcherService  $matcher
     * @return void
     */
    protected function distribuirParaTenants($oportunidades, FiltroMatcherService $matcher)
    {
        if ($oportunidades->isEmpty()) {
            $this->info('Nenhuma oportunidade para distribuir.');

            return;
        }

        $tenants = $this->tenantsAlvo();

        $novos = 0;

        foreach ($tenants as $tenant) {
            foreach ($tenant->filtros as $filtro) {
                foreach ($oportunidades as $oportunidade) {
                    if (! $matcher->match($oportunidade, $filtro)) {
                        continue;
                    }

                    $registro = TenantOportunidade::firstOrCreate(
                        [
                            'tenant_id' => $tenant->id,
                            'pncp_oportunidade_id' => $oportunidade->id,
                        ],
                        [
                            'tenant_filtro_id' => $filtro->id,
                            'status_triagem' => 'novo',
                        ]
                    );

                    if (! $registro->wasRecentlyCreated) {
                        continue;
                    }

                    $novos++;
                    $this->enviarWhatsappSeAplicavel($tenant, $filtro, $oportunidade, $registro);
                }
            }
        }

        $this->info("Novas oportunidades distribuídas aos tenants: {$novos}");
    }

    /**
     * @param  \App\Models\Tenant  $tenant
     * @param  \App\Models\TenantFiltro  $filtro
     * @param  \App\Models\PncpOportunidade  $oportunidade
     * @param  \App\Models\TenantOportunidade  $registro
     * @return void
     */
    protected function enviarWhatsappSeAplicavel(Tenant $tenant, TenantFiltro $filtro, PncpOportunidade $oportunidade, TenantOportunidade $registro)
    {
        if ($this->option('sem-whatsapp')) {
            return;
        }

        if (! $filtro->notificar_whatsapp) {
            return;
        }

        if (! $tenant->whatsapp_alerta) {
            return;
        }

        $url = rtrim((string) config('services.evolution.url'), '/');
        $key = (string) config('services.evolution.key');
        $instance = (string) config('services.evolution.instance');

        if ($url === '' || $key === '' || $instance === '') {
            return;
        }

        $mensagem = $this->montarMensagemWhatsapp($filtro, $oportunidade);

        try {
            $response = Http::timeout(25)
                ->withHeaders(['apikey' => $key])
                ->post("{$url}/message/sendText/{$instance}", [
                    'number' => $tenant->whatsapp_alerta,
                    'text' => $mensagem,
                ]);

            if (! $response->successful()) {
                $this->warn("WhatsApp HTTP {$response->status()} para tenant {$tenant->nome_empresa}");

                return;
            }
        } catch (\Throwable $e) {
            $this->warn("Falha no WhatsApp para tenant {$tenant->nome_empresa}: {$e->getMessage()}");

            return;
        }

        $registro->notificado_whatsapp = true;
        $registro->save();

        sleep(2);
    }

    /**
     * @param  \App\Models\TenantFiltro  $filtro
     * @param  \App\Models\PncpOportunidade  $oportunidade
     * @return string
     */
    protected function montarMensagemWhatsapp(TenantFiltro $filtro, PncpOportunidade $oportunidade)
    {
        $valor = $oportunidade->valor_estimado !== null
            ? 'R$ '.number_format((float) $oportunidade->valor_estimado, 2, ',', '.')
            : 'Não informado';

        $encerramento = $oportunidade->data_encerramento
            ? $oportunidade->data_encerramento->timezone(config('app.timezone'))->format('d/m/Y H:i')
            : 'Não informado';

        $resumo = Str::limit(trim(preg_replace('/\s+/', ' ', (string) $oportunidade->objeto_compra)), 280);

        return implode("\n", [
            "🔔 *Garimpo Licitação*",
            "Filtro: *{$filtro->nome_perfil}*",
            '',
            'Órgão: '.$oportunidade->orgao_nome,
            'UF: '.($oportunidade->uf ?: 'Não informado'),
            "Valor estimado: {$valor}",
            "Encerramento: {$encerramento}",
            '',
            "Objeto: {$resumo}",
            '',
            $oportunidade->link_pncp,
        ]);
    }
}
