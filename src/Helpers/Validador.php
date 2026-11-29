<?php

namespace CalculadoraCbsIbs\Helpers;

use DateTimeImmutable;
use DateTimeInterface;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;

/**
 * Validações de formato usadas pelas entidades de entrada.
 */
final class Validador
{
    private function __construct()
    {
    }

    /**
     * Converte e valida um valor monetário/quantidade.
     *
     * @param Decimal|string|int|float|null $valor
     * @return Decimal|null
     */
    public static function decimal($valor, string $campo, bool $obrigatorio = false, int $inteiros = 13, ?int $casas = null, bool $permiteNegativo = false)
    {
        if ($valor === null || (is_string($valor) && trim($valor) === '')) {
            if ($obrigatorio) {
                throw new ValidacaoException("O campo '{$campo}' é obrigatório.", 'VAL-001', $campo);
            }
            return null;
        }
        try {
            $decimal = Decimal::of($valor);
        } catch (\InvalidArgumentException $e) {
            throw new ValidacaoException("O campo '{$campo}' não é um número decimal válido: '" . self::texto($valor) . "'.", 'VAL-009', $campo);
        }
        if (!$permiteNegativo && $decimal->isNegative()) {
            throw new ValidacaoException("O campo '{$campo}' não pode ser negativo.", 'VAL-013', $campo);
        }
        $plano = ltrim((string) $decimal->abs(), '0');
        $partes = explode('.', $plano);
        if (strlen($partes[0]) > $inteiros) {
            throw new ValidacaoException("O campo '{$campo}' excede {$inteiros} dígitos inteiros.", 'VAL-009', $campo);
        }
        if ($casas !== null && isset($partes[1]) && strlen(rtrim($partes[1], '0')) > $casas) {
            throw new ValidacaoException("O campo '{$campo}' admite no máximo {$casas} casas decimais.", 'VAL-009', $campo);
        }
        return $decimal;
    }

    public static function codigo(string $valor, string $campo, int $tamanho): string
    {
        $valor = trim($valor);
        if (!preg_match('/^\d{' . $tamanho . '}$/', $valor)) {
            throw new ValidacaoException("O campo '{$campo}' deve ter exatamente {$tamanho} dígitos numéricos, recebido: '{$valor}'.", 'VAL-009', $campo);
        }
        return $valor;
    }

    /** @return string|null */
    public static function ncm($valor, string $campo = 'ncm')
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }
        $valor = preg_replace('/\D/', '', (string) $valor);
        if (!in_array(strlen($valor), [2, 4, 6, 7, 8], true)) {
            throw new ValidacaoException("NCM inválida: '{$valor}'.", 'VAL-009', $campo);
        }
        return $valor;
    }

    /** @return string|null */
    public static function nbs($valor, string $campo = 'nbs')
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }
        $valor = preg_replace('/\D/', '', (string) $valor);
        if (strlen($valor) < 1 || strlen($valor) > 9) {
            throw new ValidacaoException("NBS inválida: '{$valor}'.", 'VAL-009', $campo);
        }
        return $valor;
    }

    /**
     * @param DateTimeInterface|string $data
     */
    public static function data($data, string $campo): DateTimeImmutable
    {
        if ($data instanceof DateTimeImmutable) {
            return $data;
        }
        if ($data instanceof DateTimeInterface) {
            return new DateTimeImmutable($data->format(DATE_ATOM));
        }
        if (is_string($data) && trim($data) !== '') {
            try {
                $convertida = new DateTimeImmutable(trim($data));
                if (preg_match('/^\d{4}-\d{2}-\d{2}/', trim($data))) {
                    return $convertida;
                }
            } catch (\Exception $e) {
                // cai no erro abaixo
            }
        }
        throw new ValidacaoException("O campo '{$campo}' deve ser uma data válida (ex.: 2027-01-15 ou 2027-01-15T10:00:00-03:00).", 'REG-021', $campo);
    }

    private static function texto($valor): string
    {
        return is_scalar($valor) ? (string) $valor : gettype($valor);
    }
}
