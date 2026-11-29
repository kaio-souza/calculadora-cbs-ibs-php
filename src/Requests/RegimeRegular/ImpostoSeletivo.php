<?php

namespace CalculadoraCbsIbs\Requests\RegimeRegular;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Grupo do Imposto Seletivo do item (impostoSeletivo).
 */
final class ImpostoSeletivo
{
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;
    /** @var Decimal|null */
    private $baseCalculo;
    /** @var Decimal|null */
    private $quantidade;
    /** @var string|null */
    private $unidade;
    /** @var Decimal|null */
    private $impostoInformado;

    /**
     * @param Decimal|string|int|float|null $baseCalculo
     */
    public function __construct(string $cst, string $cClassTrib, $baseCalculo = null)
    {
        $this->cst = Validador::codigo($cst, 'impostoSeletivo.cst', 3);
        $this->cClassTrib = Validador::codigo($cClassTrib, 'impostoSeletivo.cClassTrib', 6);
        $this->setBaseCalculo($baseCalculo);
    }

    public function getCst(): string
    {
        return $this->cst;
    }

    public function getCClassTrib(): string
    {
        return $this->cClassTrib;
    }

    /** @return Decimal|null */
    public function getBaseCalculo()
    {
        return $this->baseCalculo;
    }

    /** @param Decimal|string|int|float|null $valor */
    public function setBaseCalculo($valor): self
    {
        $this->baseCalculo = Validador::decimal($valor, 'impostoSeletivo.baseCalculo', false, 13, 2);
        return $this;
    }

    /** @return Decimal|null */
    public function getQuantidade()
    {
        return $this->quantidade;
    }

    /** @param Decimal|string|int|float|null $valor */
    public function setQuantidade($valor): self
    {
        $this->quantidade = Validador::decimal($valor, 'impostoSeletivo.quantidade', false, 11, 4);
        return $this;
    }

    /** @return string|null */
    public function getUnidade()
    {
        return $this->unidade;
    }

    public function setUnidade(?string $unidade = null): self
    {
        $this->unidade = $unidade === null || trim($unidade) === '' ? null : strtoupper(trim($unidade));
        return $this;
    }

    /** @return Decimal|null */
    public function getImpostoInformado()
    {
        return $this->impostoInformado;
    }

    /** Valor do IS informado pelo contribuinte (ausente = zero). */
    public function getImpostoInformadoOuZero(): Decimal
    {
        return $this->impostoInformado ?: Decimal::zero();
    }

    /** @param Decimal|string|int|float|null $valor */
    public function setImpostoInformado($valor): self
    {
        $this->impostoInformado = Validador::decimal($valor, 'impostoSeletivo.impostoInformado', false, 13, 2);
        return $this;
    }

    public static function fromArray(array $dados): self
    {
        $is = new self(
            (string) self::v($dados, 'cst'),
            (string) self::v($dados, 'cClassTrib'),
            self::v($dados, 'baseCalculo')
        );
        $is->setQuantidade(self::v($dados, 'quantidade'));
        $is->setUnidade(self::v($dados, 'unidade'));
        $is->setImpostoInformado(self::v($dados, 'impostoInformado'));
        return $is;
    }

    private static function v(array $d, string $k)
    {
        return array_key_exists($k, $d) ? $d[$k] : null;
    }
}
