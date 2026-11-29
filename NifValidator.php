<?php

declare(strict_types=1);

namespace Ptpac\NifValidator;

/**
 * Validador e normalizador de NIF português (PT) para e-commerce e ERPs.
 *
 * @author Paulo Piedade Rodrigues <https://ptpac.pt>
 * @license MIT
 */
final class NifValidator
{
    private const SINGLE_DIGIT_PREFIXES = ['1', '2', '3', '5', '6', '8'];

    private const TWO_DIGIT_PREFIXES = [
        '45', // Pessoa singular não residente
        '70', // Herança indivisa
        '71', // Pessoa coletiva não residente
        '72', // Fundos de investimento
        '74', // Sociedades civis
        '75', // Baldios
        '77', // Atribuição oficiosa de sujeito passivo
        '78', // Atribuição oficiosa não abrangido por NIF
        '79', // Regime excecional
        '90', // Condomínios e sociedades irregulares
        '91', // Condomínios e sociedades irregulares
        '98', // Não residentes sem estabelecimento estável
        '99', // Sociedades civis sem personalidade jurídica
    ];

    /**
     * Limpa espaços, pontos, hífens e barras, devolvendo em maiúsculas.
     */
    public static function sanitize(string $input): string
    {
        $clean = strtoupper(trim($input));

        return (string) preg_replace('/[\s.\-\/]+/', '', $clean);
    }

    /**
     * Valida um NIF português (aceita 9 dígitos ou formato com prefixo "PT").
     *
     * @param string $nif          Valor introduzido pelo cliente (ex.: "PT 500 051 070" ou "500051070").
     * @param bool   $strictPrefix Quando true, valida os prefixos oficiais da Autoridade Tributária.
     */
    public static function isValidPt(string $nif, bool $strictPrefix = true): bool
    {
        $digits = self::extractPtDigits($nif);

        if ($digits === null || $digits === '000000000') {
            return false;
        }

        if ($strictPrefix && !self::hasValidPtPrefix($digits)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 8; $i++) {
            $sum += ((int) $digits[$i]) * (9 - $i);
        }

        $remainder  = $sum % 11;
        $checkDigit = ($remainder < 2) ? 0 : (11 - $remainder);

        return $checkDigit === (int) $digits[8];
    }

    /**
     * Valida conforme o país de faturação (aplica Módulo 11 apenas a PT).
     * Para outros países aplica validação estrutural básica sem bloquear o checkout.
     */
    public static function isValidForCountry(
        string $vat,
        string $country = 'PT',
        bool $strictPrefix = true
    ): bool {
        $country = strtoupper(trim($country));

        if ($country === 'PT') {
            return self::isValidPt($vat, $strictPrefix);
        }

        $clean = self::sanitize($vat);

        return (bool) preg_match('/^[A-Z0-9]{4,20}$/', $clean);
    }

    /**
     * Devolve o NIF PT normalizado ("500051070" ou "PT500051070"), ou null se inválido.
     * Útil antes de gravar na encomenda ou enviar para ERP/faturação.
     */
    public static function formatPt(
        string $nif,
        bool $withCountryPrefix = false,
        bool $strictPrefix = true
    ): ?string {
        if (!self::isValidPt($nif, $strictPrefix)) {
            return null;
        }

        $digits = self::extractPtDigits($nif);

        return $withCountryPrefix ? 'PT' . $digits : $digits;
    }

    private static function extractPtDigits(string $nif): ?string
    {
        $clean = self::sanitize($nif);

        if (str_starts_with($clean, 'PT')) {
            $clean = substr($clean, 2);
        }

        return preg_match('/^\d{9}$/', $clean) ? $clean : null;
    }

    private static function hasValidPtPrefix(string $digits): bool
    {
        return in_array($digits[0], self::SINGLE_DIGIT_PREFIXES, true)
            || in_array(substr($digits, 0, 2), self::TWO_DIGIT_PREFIXES, true);
    }
}
