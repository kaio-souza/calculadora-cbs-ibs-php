<?php

namespace CalculadoraCbsIbs\Responses\RegimeRegular;

use CalculadoraCbsIbs\Enums\EstadoItem;
use CalculadoraCbsIbs\Exceptions\CalculadoraException;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado de um item: estado + tributos (quando calculado) ou erros.
 */
final class ResultadoItem extends Serializavel
{
    /** @var int */
    private $numero;
    /** @var string {@see EstadoItem} */
    private $estado;
    /** @var ImpostoSeletivoCalculado|null */
    private $impostoSeletivo;
    /** @var IbsCbsCalculado|null */
    private $ibsCbs;
    /** @var CalculadoraException[] */
    private $erros;

    /**
     * @param CalculadoraException[] $erros
     */
    public function __construct(int $numero, string $estado, ?IbsCbsCalculado $ibsCbs = null, ?ImpostoSeletivoCalculado $impostoSeletivo = null, array $erros = [])
    {
        $this->numero = $numero;
        $this->estado = $estado;
        $this->ibsCbs = $ibsCbs;
        $this->impostoSeletivo = $impostoSeletivo;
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

    /** @return ImpostoSeletivoCalculado|null */
    public function getImpostoSeletivo()
    {
        return $this->impostoSeletivo;
    }

    /** @return IbsCbsCalculado|null */
    public function getIbsCbs()
    {
        return $this->ibsCbs;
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
            'tribCalc' => $this->isCalculado() ? self::semNulos([
                'IS' => $this->impostoSeletivo ? $this->impostoSeletivo->toArray() : null,
                'IBSCBS' => $this->ibsCbs ? $this->ibsCbs->toArray() : null,
            ]) : null,
            'erros' => array_map(function (CalculadoraException $e) {
                return $e->toArray();
            }, $this->erros),
        ]);
    }
}
