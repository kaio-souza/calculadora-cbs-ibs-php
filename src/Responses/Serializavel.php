<?php

namespace CalculadoraCbsIbs\Responses;

use CalculadoraCbsIbs\Helpers\Arredondamento;
use CalculadoraCbsIbs\Helpers\Decimal;

/**
 * Base dos objetos de resposta: toArray()/toJson() com os nomes de campos do
 * leiaute dos DF-e (vBC, pCBS, vCBS...), valores como string (sem float).
 */
abstract class Serializavel implements \JsonSerializable
{
    abstract public function toArray(): array;

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function toJson(int $opcoes = 0): string
    {
        return json_encode($this->toArray(), $opcoes | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return string|null */
    protected static function moeda(?Decimal $valor = null)
    {
        return $valor === null ? null : Arredondamento::formatarMoeda($valor);
    }

    /** @return string|null */
    protected static function aliquota(?Decimal $valor = null)
    {
        return $valor === null ? null : Arredondamento::formatarAliquota($valor);
    }

    /** @return string|null */
    protected static function quantidade(?Decimal $valor = null)
    {
        if ($valor === null) {
            return null;
        }
        $limpo = $valor->stripTrailingZeros();
        return $limpo->scale() <= 0 ? (string) $limpo->setScale(0) : (string) $valor->setScale(4);
    }

    protected static function semNulos(array $dados): array
    {
        return array_filter($dados, function ($v) {
            return $v !== null && $v !== [];
        });
    }
}
