<?php

namespace App\Support;

use Illuminate\Support\Str;

class PncpIntegridade
{
    /**
     * {14 dígitos do CNPJ}-{1 dígito}-{6 dígitos sequenciais}/{ano}.
     */
    const NUMERO_REGEX = '/^\d{14}-\d-\d{6}\/\d{4}$/';

    /**
     * Sequências usadas em seeders e exemplos. Inclui CNPJ com dígito
     * verificador matematicamente válido (00000000000191).
     *
     * @var array<int, string>
     */
    const CNPJS_MOCK = [
        '54321987000155',
        '12345678000199',
        '12345678000190',
        '00000000000191',
    ];

    /**
     * @param  mixed  $valor
     * @return string
     */
    public static function apenasDigitos($valor)
    {
        return preg_replace('/\D/', '', (string) $valor);
    }

    /**
     * @param  mixed  $numero
     * @return bool
     */
    public static function numeroFormatoOficial($numero)
    {
        return (bool) preg_match(self::NUMERO_REGEX, trim((string) $numero));
    }

    /**
     * @param  mixed  $cnpj
     * @return bool
     */
    public static function ehMock($cnpj)
    {
        return in_array(self::apenasDigitos($cnpj), self::CNPJS_MOCK, true);
    }

    /**
     * Dígitos verificadores do CNPJ (módulo 11). Rejeita tamanho diferente
     * de 14 e sequências de um único dígito.
     *
     * @param  mixed  $cnpj
     * @return bool
     */
    public static function cnpjDigitosValidos($cnpj)
    {
        $cnpj = self::apenasDigitos($cnpj);

        if (strlen($cnpj) !== 14 || preg_match('/^(\d)\1{13}$/', $cnpj)) {
            return false;
        }

        $base = substr($cnpj, 0, 12);
        $dv1 = self::digitoCnpj($base);
        $dv2 = self::digitoCnpj($base.$dv1);

        return $cnpj === $base.$dv1.$dv2;
    }

    /**
     * @param  mixed  $numero
     * @param  mixed  $cnpj
     * @return bool
     */
    public static function numeroConfereCnpj($numero, $cnpj)
    {
        $numero = trim((string) $numero);

        if (! self::numeroFormatoOficial($numero)) {
            return false;
        }

        return substr($numero, 0, 14) === self::apenasDigitos($cnpj);
    }

    /**
     * @param  mixed  $nome
     * @return bool
     */
    public static function orgaoDeTeste($nome)
    {
        $normalizado = Str::lower(Str::ascii((string) $nome));

        foreach (['demo', 'teste', 'exemplo', 'mock', 'ficticio', 'fake'] as $termo) {
            if (strpos($normalizado, $termo) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  mixed  $valor
     * @return bool
     */
    public static function payloadVazio($valor)
    {
        if ($valor === null) {
            return true;
        }

        if (is_string($valor)) {
            $texto = trim($valor);

            return $texto === '' || $texto === '[]' || $texto === '{}' || $texto === 'null';
        }

        if (is_array($valor)) {
            return $valor === [];
        }

        return false;
    }

    /**
     * Motivo para não gravar um item vindo da coleta. Null quando pode persistir.
     *
     * @param  mixed  $numero
     * @param  mixed  $cnpj
     * @return string|null
     */
    public static function motivoDescarteImportacao($numero, $cnpj)
    {
        $numero = trim((string) $numero);

        if (! self::numeroFormatoOficial($numero)) {
            return 'numeroControlePNCP fora do formato oficial';
        }

        if (! self::cnpjDigitosValidos($cnpj)) {
            return 'CNPJ do órgão com dígitos verificadores inválidos';
        }

        if (! self::numeroConfereCnpj($numero, $cnpj)) {
            return 'prefixo do numeroControlePNCP diferente do CNPJ do órgão';
        }

        return null;
    }

    /**
     * @param  string  $base
     * @return int
     */
    protected static function digitoCnpj($base)
    {
        $tamanho = strlen($base);
        $posicao = $tamanho - 7;
        $soma = 0;

        for ($i = $tamanho; $i >= 1; $i--) {
            $soma += (int) $base[$tamanho - $i] * $posicao;
            $posicao--;

            if ($posicao < 2) {
                $posicao = 9;
            }
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }
}
