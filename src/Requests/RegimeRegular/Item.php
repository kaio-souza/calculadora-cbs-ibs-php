<?php

namespace CalculadoraCbsIbs\Requests\RegimeRegular;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Requests\BaseCalculo\ComponentesBaseCalculo;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Item da operação no regime regular (ItemOperacaoInput).
 *
 * Exemplo:
 *   $item = (new Item(1, '000', '000001', '1000.00'))->setNcm('22030000');
 */
final class Item
{
    /** @var int */
    private $numero;
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;
    /** @var Decimal|null */
    private $baseCalculo;
    /** @var string|null */
    private $ncm;
    /** @var string|null */
    private $nbs;
    /** @var Decimal */
    private $quantidade;
    /** @var string */
    private $unidade = 'UN';
    /** @var ImpostoSeletivo|null */
    private $impostoSeletivo;
    /** @var TributacaoRegular|null */
    private $tributacaoRegular;
    /** @var AliquotasNominais|null */
    private $aliquotasNominais;
    /** @var ComponentesBaseCalculo|null */
    private $componentesBaseCalculo;

    /**
     * @param Decimal|string|int|float|null $baseCalculo pode ser omitida quando há IS (derivada de vBCIS + IS informado)
     */
    public function __construct(int $numero, string $cst, string $cClassTrib, $baseCalculo = null)
    {
        if ($numero < 1) {
            throw new ValidacaoException('O número do item deve ser maior que zero.', 'VAL-012', 'numero');
        }
        $this->numero = $numero;
        $this->cst = Validador::codigo($cst, 'cst', 3);
        $this->cClassTrib = Validador::codigo($cClassTrib, 'cClassTrib', 6);
        $this->setBaseCalculo($baseCalculo);
        $this->quantidade = Decimal::one();
    }

    public function getNumero(): int
    {
        return $this->numero;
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
        $this->baseCalculo = Validador::decimal($valor, 'baseCalculo', false, 13, 2);
        return $this;
    }

    /** @return string|null */
    public function getNcm()
    {
        return $this->ncm;
    }

    public function setNcm(?string $ncm = null): self
    {
        $this->ncm = Validador::ncm($ncm);
        return $this;
    }

    /** @return string|null */
    public function getNbs()
    {
        return $this->nbs;
    }

    public function setNbs(?string $nbs = null): self
    {
        $this->nbs = Validador::nbs($nbs);
        return $this;
    }

    public function getQuantidade(): Decimal
    {
        return $this->quantidade;
    }

    /** @param Decimal|string|int|float|null $valor nulo = 1 */
    public function setQuantidade($valor): self
    {
        $quantidade = Validador::decimal($valor, 'quantidade', false, 11, 4);
        if ($quantidade !== null && !$quantidade->isPositive()) {
            throw new ValidacaoException('A quantidade do item deve ser maior do que zero.', 'VAL-012', 'quantidade');
        }
        $this->quantidade = $quantidade ?: Decimal::one();
        return $this;
    }

    public function getUnidade(): string
    {
        return $this->unidade;
    }

    public function setUnidade(?string $unidade = null): self
    {
        $this->unidade = $unidade === null || trim($unidade) === '' ? 'UN' : strtoupper(trim($unidade));
        return $this;
    }

    /** @return ImpostoSeletivo|null */
    public function getImpostoSeletivo()
    {
        return $this->impostoSeletivo;
    }

    public function setImpostoSeletivo(?ImpostoSeletivo $impostoSeletivo = null): self
    {
        $this->impostoSeletivo = $impostoSeletivo;
        return $this;
    }

    /** @return TributacaoRegular|null */
    public function getTributacaoRegular()
    {
        return $this->tributacaoRegular;
    }

    public function setTributacaoRegular(?TributacaoRegular $tributacaoRegular = null): self
    {
        $this->tributacaoRegular = $tributacaoRegular;
        return $this;
    }

    /** @return AliquotasNominais|null */
    public function getAliquotasNominais()
    {
        return $this->aliquotasNominais;
    }

    public function setAliquotasNominais(?AliquotasNominais $aliquotasNominais = null): self
    {
        $this->aliquotasNominais = $aliquotasNominais;
        return $this;
    }

    /** @return ComponentesBaseCalculo|null */
    public function getComponentesBaseCalculo()
    {
        return $this->componentesBaseCalculo;
    }

    /**
     * Componentes da base (gComponentesBC, NF-e/NFC-e): a base é calculada e
     * conferida com baseCalculo (ou a preenche, se omitida). Exige tpDoc 55/65.
     */
    public function setComponentesBaseCalculo(?ComponentesBaseCalculo $componentes): self
    {
        $this->componentesBaseCalculo = $componentes;
        return $this;
    }

    /**
     * Monta o item a partir do JSON da API oficial (ItemOperacaoInput).
     */
    public static function fromArray(array $d): self
    {
        $item = new self(
            (int) self::v($d, 'numero'),
            (string) self::v($d, 'cst'),
            (string) self::v($d, 'cClassTrib'),
            self::v($d, 'baseCalculo')
        );
        $item->setNcm(self::v($d, 'ncm') === null ? null : (string) $d['ncm']);
        $item->setNbs(self::v($d, 'nbs') === null ? null : (string) $d['nbs']);
        $item->setQuantidade(self::v($d, 'quantidade'));
        $item->setUnidade(self::v($d, 'unidade'));
        if (is_array(self::v($d, 'impostoSeletivo'))) {
            $item->setImpostoSeletivo(ImpostoSeletivo::fromArray($d['impostoSeletivo']));
        }
        if (is_array(self::v($d, 'tributacaoRegular'))) {
            $item->setTributacaoRegular(new TributacaoRegular(
                (string) self::v($d['tributacaoRegular'], 'cst'),
                (string) self::v($d['tributacaoRegular'], 'cClassTrib')
            ));
        }
        if (is_array(self::v($d, 'aliquotasNominais'))) {
            $item->setAliquotasNominais(AliquotasNominais::fromArray($d['aliquotasNominais']));
        }
        if (is_array(self::v($d, 'gComponentesBC'))) {
            $item->setComponentesBaseCalculo(ComponentesBaseCalculo::fromArray($d['gComponentesBC']));
        }
        return $item;
    }

    private static function v(array $d, string $k)
    {
        return array_key_exists($k, $d) ? $d[$k] : null;
    }
}
