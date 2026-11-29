<?php

namespace CalculadoraCbsIbs\Requests;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;

/**
 * Itens recusados na montagem a partir de array no modo tolerante
 * (fromArray(..., true)): em vez de lançar exceção, o item é registrado e o
 * cálculo o devolve como INCONSISTENCIA_ENTRADA, como faz a API oficial.
 */
trait ItensRejeitados
{
    /** @var array[] [['numero' => int, 'erro' => ValidacaoException], ...] */
    private $itensRejeitados = [];

    /** @internal */
    public function rejeitarItem(int $numero, ValidacaoException $erro, array $dados = [])
    {
        $this->itensRejeitados[] = ['numero' => $numero, 'erro' => $erro, 'dados' => $dados];
    }

    /** @return array[] [['numero' => int, 'erro' => ValidacaoException], ...] */
    public function getItensRejeitados(): array
    {
        return $this->itensRejeitados;
    }
}
