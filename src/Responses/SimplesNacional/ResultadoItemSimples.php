<?php

namespace CalculadoraCbsIbs\Responses\SimplesNacional;

use CalculadoraCbsIbs\Enums\EstadoItem;
use CalculadoraCbsIbs\Exceptions\CalculadoraException;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado de um item do Simples Nacional.
 *
 * Estados: CALCULADO; NAO_CALCULADO (não é erro: ex. cAtivSN ausente ou regime
 * "somente receita" - traz receita bruta e motivo); INCONSISTENCIA_ENTRADA;
 * NAO_IMPLEMENTADO; FALHA_TECNICA.
 */
final class ResultadoItemSimples extends Serializavel
{
    /** @var int */
    private $numero;
    /** @var string */
    private $estado;
    /** @var string|null */
    private $motivo;
    /** @var TributosSimples|null */
    private $tributos;
    /** @var CalculadoraException[] */
    private $erros;

    /**
     * @param CalculadoraException[] $erros
     */
    public function __construct(int $numero, string $estado, ?TributosSimples $tributos = null, ?string $motivo = null, array $erros = [])
    {
        $this->numero = $numero;
        $this->estado = $estado;
        $this->tributos = $tributos;
        $this->motivo = $motivo;
        $this->erros = $erros;
    }

    public function getNumero(): int
    {
        return $this->numero;
    }

    public function getEstado(): string
    {
        return $this->estado;
    }

    public function isCalculado(): bool
    {
        return $this->estado === EstadoItem::CALCULADO;
    }

    /** Motivo do NAO_CALCULADO. @return string|null */
    public function getMotivo()
    {
        return $this->motivo;
    }

    /** @return TributosSimples|null */
    public function getTributos()
    {
        return $this->tributos;
    }

    /** @return CalculadoraException[] */
    public function getErros(): array
    {
        return $this->erros;
    }

    public function toArray(): array
    {
        return self::semNulos([
            'nObj' => $this->numero,
            'estadoItem' => $this->estado,
            'motivo' => $this->motivo,
            'tribCalc' => $this->tributos ? $this->tributos->toArray() : null,
            'erros' => array_map(function (CalculadoraException $e) {
                return $e->toArray();
            }, $this->erros),
        ]);
    }
}
