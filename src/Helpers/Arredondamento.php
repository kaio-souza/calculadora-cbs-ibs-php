<?php

namespace CalculadoraCbsIbs\Helpers;

/**
 * Política numérica da calculadora oficial (ADR003 / ArredondamentoUtils):
 * a conta é exata e cada número publicado é arredondado uma única vez
 * (HALF_EVEN): valores com 2 casas, alíquotas com 4 casas.
 */
final class Arredondamento
{
    const ESCALA_VALOR_FISCAL = 2;
    const ESCALA_ALIQUOTA_MIN = 2;
    const ESCALA_ALIQUOTA_MAX = 4;

    private function __construct()
    {
    }

    /** @return Decimal|null */
    public static function valorFiscal(?Decimal $valor = null)
    {
        return $valor === null ? null : $valor->setScale(self::ESCALA_VALOR_FISCAL);
    }

    /** @return Decimal|null */
    public static function aliquotaPublicada(?Decimal $aliquota = null)
    {
        return $aliquota === null ? null : $aliquota->setScale(self::ESCALA_ALIQUOTA_MAX);
    }

    /** @return Decimal|null */
    public static function percentualParaFracao(?Decimal $percentual = null)
    {
        return $percentual === null ? null : $percentual->movePointLeft(2);
    }

    /** @return Decimal|null */
    public static function fracaoParaPercentual(?Decimal $fracao = null)
    {
        return $fracao === null ? null : $fracao->movePointRight(2);
    }

    /**
     * Arredonda uma alíquota em fração na casa publicada (4 casas em pontos percentuais).
     *
     * @return Decimal|null
     */
    public static function publicarAliquotaFracao(?Decimal $fracao = null)
    {
        if ($fracao === null) {
            return null;
        }
        return self::aliquotaPublicada($fracao->movePointRight(2))->movePointLeft(2);
    }

    /**
     * Rateio de parcelas exatas em centavos cuja soma é o total arredondado
     * (método dos maiores restos; empate fica com a menor posição).
     *
     * @param Decimal[] $exatas
     * @return Decimal[]
     */
    public static function ratearValorFiscal(array $exatas): array
    {
        $total = Decimal::zero();
        foreach ($exatas as $v) {
            $total = $total->add($v);
        }
        $total = self::valorFiscal($total);
        $parcelas = [];
        $restos = [];
        $distribuido = Decimal::zero();
        foreach (array_values($exatas) as $i => $v) {
            $truncada = $v->setScale(self::ESCALA_VALOR_FISCAL, Decimal::DOWN);
            $parcelas[$i] = $truncada;
            $restos[$i] = $v->sub($truncada);
            $distribuido = $distribuido->add($truncada);
        }
        $ordem = array_keys($parcelas);
        usort($ordem, function ($a, $b) use ($restos) {
            $c = $restos[$b]->compareTo($restos[$a]);
            return $c !== 0 ? $c : $a <=> $b;
        });
        $faltantes = (int) (string) $total->sub($distribuido)->movePointRight(self::ESCALA_VALOR_FISCAL)->setScale(0);
        $centavo = Decimal::of('0.01');
        for ($k = 0; $k < $faltantes; $k++) {
            $posicao = $ordem[$k % count($ordem)];
            $parcelas[$posicao] = $parcelas[$posicao]->add($centavo);
        }
        return $parcelas;
    }

    public static function formatarMoeda(Decimal $valor): string
    {
        return (string) $valor->setScale(self::ESCALA_VALOR_FISCAL);
    }

    /** Alíquota com 2 a 4 casas (ex.: "0.90", "1.6839"). */
    public static function formatarAliquota(Decimal $valor): string
    {
        $v = $valor->setScale(self::ESCALA_ALIQUOTA_MAX)->stripTrailingZeros();
        if ($v->scale() < self::ESCALA_ALIQUOTA_MIN) {
            $v = $v->setScale(self::ESCALA_ALIQUOTA_MIN);
        }
        return (string) $v;
    }

    /** Formato brasileiro para memórias de cálculo (ex.: 1.234,56). */
    public static function formatarBr(Decimal $valor, int $casasMin = 2, int $casasMax = 2): string
    {
        $v = $valor->setScale($casasMax);
        if ($casasMax > $casasMin) {
            $v = $v->stripTrailingZeros();
            if ($v->scale() < $casasMin) {
                $v = $v->setScale($casasMin);
            }
        }
        $texto = (string) $v->abs();
        $partes = explode('.', $texto);
        $inteiro = strrev(implode('.', str_split(strrev($partes[0]), 3)));
        return ($v->isNegative() ? '-' : '') . $inteiro . (isset($partes[1]) ? ',' . $partes[1] : '');
    }
}
