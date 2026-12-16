<?php

namespace App\Support;

class Catalogos
{
    const TETO_SEM_BALANCO = 16373.02;

    /**
     * @return array<string, string>
     */
    public static function ufs()
    {
        return [
            'AC' => 'Acre',
            'AL' => 'Alagoas',
            'AP' => 'Amapá',
            'AM' => 'Amazonas',
            'BA' => 'Bahia',
            'CE' => 'Ceará',
            'DF' => 'Distrito Federal',
            'ES' => 'Espírito Santo',
            'GO' => 'Goiás',
            'MA' => 'Maranhão',
            'MT' => 'Mato Grosso',
            'MS' => 'Mato Grosso do Sul',
            'MG' => 'Minas Gerais',
            'PA' => 'Pará',
            'PB' => 'Paraíba',
            'PR' => 'Paraná',
            'PE' => 'Pernambuco',
            'PI' => 'Piauí',
            'RJ' => 'Rio de Janeiro',
            'RN' => 'Rio Grande do Norte',
            'RS' => 'Rio Grande do Sul',
            'RO' => 'Rondônia',
            'RR' => 'Roraima',
            'SC' => 'Santa Catarina',
            'SP' => 'São Paulo',
            'SE' => 'Sergipe',
            'TO' => 'Tocantins',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function modalidades()
    {
        return [
            8 => 'Dispensa de Licitação',
            6 => 'Pregão Eletrônico',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusTriagem()
    {
        return [
            'novo' => 'Novo',
            'interessante' => 'Interessante',
            'proposta_enviada' => 'Proposta enviada',
            'descartado' => 'Descartado',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function filtroPadrao()
    {
        return [
            'nome_perfil' => 'Dispensas SaaS sem Balanço',
            'palavras_inclusao' => [
                'software',
                'saas',
                'sistema web',
                'ouvidoria',
                'e-sic',
                'gestao de frota',
                'controle de contratos',
                'portal da transparencia',
            ],
            'palavras_exclusao' => [
                'notebook',
                'computador',
                'impressora',
                'microsoft office',
                'windows',
                'antivirus',
                'toner',
            ],
            'ufs' => null,
            'valor_minimo' => 0,
            'valor_maximo' => self::TETO_SEM_BALANCO,
            'modalidades' => [8],
            'ativo' => true,
            'notificar_whatsapp' => true,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function portesEmpresa()
    {
        return [
            'MEI' => 'MEI — Microempreendedor Individual',
            'ME' => 'ME — Microempresa',
            'EPP' => 'EPP — Empresa de Pequeno Porte',
            'DEMAIS' => 'Demais empresas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categoriasDocumento()
    {
        return [
            'juridica' => 'Habilitação jurídica',
            'fiscal_trabalhista' => 'Regularidade fiscal e trabalhista',
            'economico_financeira' => 'Qualificação econômico-financeira',
            'qualificacao_tecnica' => 'Qualificação técnica',
            'outros' => 'Outros / declarações',
        ];
    }

    /**
     * Tipos de documento do cofre. chave => [nome, categoria]
     *
     * @return array<string, array{nome: string, categoria: string}>
     */
    public static function tiposDocumento()
    {
        return [
            'cartao_cnpj' => [
                'nome' => 'Cartão CNPJ (Comprovante de Inscrição e Situação Cadastral)',
                'categoria' => 'juridica',
            ],
            'contrato_social' => [
                'nome' => 'Ato constitutivo / contrato social / requerimento de empresário',
                'categoria' => 'juridica',
            ],
            'doc_representante' => [
                'nome' => 'Documento de identidade e CPF do representante legal',
                'categoria' => 'juridica',
            ],
            'procuracao' => [
                'nome' => 'Procuração (quando o signatário não for o sócio-administrador)',
                'categoria' => 'juridica',
            ],
            'cnd_federal' => [
                'nome' => 'CND Federal (Receita Federal / PGFN)',
                'categoria' => 'fiscal_trabalhista',
            ],
            'cnd_estadual' => [
                'nome' => 'CND Estadual (ICMS / Fazenda Estadual)',
                'categoria' => 'fiscal_trabalhista',
            ],
            'cnd_municipal' => [
                'nome' => 'CND Municipal (ISS / Fazenda Municipal)',
                'categoria' => 'fiscal_trabalhista',
            ],
            'crf_fgts' => [
                'nome' => 'CRF — Certificado de Regularidade do FGTS',
                'categoria' => 'fiscal_trabalhista',
            ],
            'cndt_trabalhista' => [
                'nome' => 'CNDT — Certidão Negativa de Débitos Trabalhistas',
                'categoria' => 'fiscal_trabalhista',
            ],
            'certidao_falencia' => [
                'nome' => 'Certidão negativa de falência e recuperação judicial',
                'categoria' => 'economico_financeira',
            ],
            'balanco_patrimonial' => [
                'nome' => 'Balanço patrimonial e demonstrações contábeis do último exercício',
                'categoria' => 'economico_financeira',
            ],
            'atestado_capacidade_tecnica' => [
                'nome' => 'Atestado de capacidade técnica',
                'categoria' => 'qualificacao_tecnica',
            ],
            'declaracao_mei_me_epp' => [
                'nome' => 'Declaração de enquadramento MEI / ME / EPP (LC 123/2006)',
                'categoria' => 'outros',
            ],
            'declaracao_inexistencia_fato_impeditivo' => [
                'nome' => 'Declaração de inexistência de fato impeditivo',
                'categoria' => 'outros',
            ],
            'declaracao_cumprimento_art7' => [
                'nome' => 'Declaração de cumprimento do art. 7º, XXXIII, da Constituição',
                'categoria' => 'outros',
            ],
        ];
    }

    /**
     * Checklist sugerido da Lei 14.133/2021 (arts. 62 a 70) para o primeiro upload.
     *
     * @return array<int, array{tipo: string, nome: string, categoria: string, obrigatorio: bool, dica: string}>
     */
    public static function checklistLei14133()
    {
        $tipos = self::tiposDocumento();

        $dicas = [
            'cartao_cnpj' => 'Emitir em servicos.receita.fazenda.gov.br. Sem validade formal, mas use o mais recente.',
            'contrato_social' => 'Última alteração consolidada ou requerimento de empresário registrado na Junta.',
            'doc_representante' => 'RG/CNH e CPF de quem assina a proposta e as declarações.',
            'procuracao' => 'Somente se quem protocola não for o representante constante do contrato social.',
            'cnd_federal' => 'Certidão conjunta RFB/PGFN. Validade típica de 180 dias.',
            'cnd_estadual' => 'Do estado do domicílio fiscal. MEI/ME/EPP podem ter regras específicas no edital.',
            'cnd_municipal' => 'Do município da sede. Exigida quando houver ISS no objeto.',
            'crf_fgts' => 'Consulta CRF na Caixa. Validade de 30 dias, em geral.',
            'cndt_trabalhista' => 'Emitir em cndt.tst.jus.br. Validade de 180 dias.',
            'certidao_falencia' => 'Cartório/distribuidores do foro da sede. Art. 69 da Lei 14.133.',
            'balanco_patrimonial' => 'Dispensável em dispensa até o teto legal e para ME/EPP quando o edital não exigir. Art. 69, §1º.',
            'atestado_capacidade_tecnica' => 'Atestado de acervo técnico compatível com o objeto, quando o edital exigir. Art. 67.',
            'declaracao_mei_me_epp' => 'Para usufruir dos benefícios da LC 123 nas licitações.',
            'declaracao_inexistencia_fato_impeditivo' => 'Padrão de habilitação; o dossiê pode gerar a partir do perfil.',
            'declaracao_cumprimento_art7' => 'Não emprega menor em trabalho noturno, perigoso ou insalubre.',
        ];

        $sugeridos = [];
        foreach ($tipos as $tipo => $meta) {
            $sugeridos[] = [
                'tipo' => $tipo,
                'nome' => $meta['nome'],
                'categoria' => $meta['categoria'],
                'obrigatorio' => ! in_array($tipo, ['procuracao', 'balanco_patrimonial', 'atestado_capacidade_tecnica'], true),
                'dica' => $dicas[$tipo] ?? '',
            ];
        }

        return $sugeridos;
    }

    /**
     * @return array<string, string>
     */
    public static function statusValidade()
    {
        return [
            'valido' => 'Válido',
            'vencendo' => 'Vence em breve',
            'vencido' => 'Vencido',
            'permanente' => 'Sem validade',
        ];
    }

    /**
     * @param  string  $status
     * @return string
     */
    public static function classesBadgeValidade($status)
    {
        $mapa = [
            'valido' => 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200',
            'vencendo' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
            'vencido' => 'bg-rose-50 text-rose-800 ring-1 ring-rose-200',
            'permanente' => 'bg-sky-50 text-sky-800 ring-1 ring-sky-200',
        ];

        return $mapa[$status] ?? 'bg-slate-100 text-slate-600';
    }

    /**
     * @return array<string, string>
     */
    public static function statusParticipacao()
    {
        return [
            'analisando' => 'Analisando edital',
            'documentacao_pendente' => 'Documentação pendente',
            'pronto_para_protocolo' => 'Pronto para protocolo',
            'protocolado' => 'Protocolado',
            'descartado' => 'Descartado',
        ];
    }

    /**
     * Pastas do ZIP do dossiê por categoria do cofre.
     *
     * @return array<string, string>
     */
    public static function pastasDossie()
    {
        return [
            'juridica' => '01_Habilitacao_Juridica',
            'fiscal_trabalhista' => '02_Regularidade_Fiscal_Trabalhista',
            'economico_financeira' => '03_Qualificacao_Economico_Financeira',
            'qualificacao_tecnica' => '04_Qualificacao_Tecnica',
            'outros' => '05_Declaracoes_e_Proposta',
        ];
    }

    /**
     * @param  string  $categoria
     * @return string
     */
    public static function pastaDossie($categoria)
    {
        $pastas = self::pastasDossie();

        return $pastas[$categoria] ?? '05_Declaracoes_e_Proposta';
    }

    /**
     * Tipos gerados automaticamente nas declarações do dossiê.
     *
     * @return array<int, string>
     */
    public static function tiposDeclaracaoAutomatica()
    {
        return [
            'declaracao_mei_me_epp',
            'declaracao_inexistencia_fato_impeditivo',
            'declaracao_cumprimento_art7',
        ];
    }
}
