<?php

namespace CalculadoraCbsIbs\Requests\SimplesNacional;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Item da operação do Simples Nacional (ItemSimplesInput).
 *
 * Exemplo:
 *   $item = (new ItemSimples(1, '000001', '1000.00'))
 *       ->setCAtivSN('01')->setNcm('22030000')->setAliquotas('1.6839', '0.4500');
 */
final class ItemSimples
{
    /** @var int */
    private $numero;
    /** @var string */
    private $cClassTrib;
    /** @var Decimal base sem o IS: vProd + vFrete + vSeg + vOutro - vDesc */
    private $baseCalculo;
    /** @var string|null */
    private $cAtivSN;
    /** @var string|null */
    private $ncm;
    /** @var string|null */
    private $nbs;
    /** @var Decimal|null */
    private $valorImpostoSeletivo;
    /** @var Decimal|null alíquota efetiva de CBS no Simples (pontos percentuais) */
    private $pCBSSN;
    /** @var Decimal|null alíquota efetiva de IBS no Simples (pontos percentuais) */
    private $pIBSSN;
    /** @var string|null tributação do ISSQN (NFS-e): 1 tributável, 2 imunidade, 3 exportação, 4 não incidência */
    private $tribISSQN;
    /** @var string|null retenção do ISSQN (NFS-e): 1 não retido, 2 retido pelo tomador, 3 retido pelo intermediário */
    private $tpRetISSQN;
    /** @var string|null benefício municipal (NFS-e): 1 isenção, 2 redução %, 3 redução R$, 4 alíquota diferenciada */
    private $tpBM;

    /**
     * @param Decimal|string|int|float $baseCalculo
     */
    public function __construct(int $numero, string $cClassTrib, $baseCalculo)
    {
        if ($numero < 1) {
            throw new ValidacaoException('O número do item é obrigatório e deve ser maior que zero.', 'VSN-010', 'numero');
        }
        $this->numero = $numero;
        if (trim($cClassTrib) === '') {
            throw new ValidacaoException('O código de classificação tributária (cClassTrib) é obrigatório e não foi informado.', 'VSN-020', 'cClassTrib');
        }
        $this->cClassTrib = trim($cClassTrib);
        $this->baseCalculo = self::decimal($baseCalculo, 'baseCalculo', true, 13, 2, 'VSN-001', 'VSN-002');
    }

    public function getNumero(): int
    {
        return $this->numero;
    }

    public function getCClassTrib(): string
    {
        return $this->cClassTrib;
    }

    public function getBaseCalculo(): Decimal
    {
        return $this->baseCalculo;
    }

    /** @return string|null */
    public function getCAtivSN()
    {
        return $this->cAtivSN;
    }

    /** Código da atividade do Simples (ex.: "01"). Ausente/inválido => item NAO_CALCULADO, sem erro. */
    public function setCAtivSN(?string $cAtivSN): self
    {
        $this->cAtivSN = $cAtivSN === null || trim($cAtivSN) === '' ? null : trim($cAtivSN);
        return $this;
    }

    /** @return string|null */
    public function getNcm()
    {
        return $this->ncm;
    }

    public function setNcm(?string $ncm): self
    {
        $this->ncm = Validador::ncm($ncm);
        return $this;
    }

    /** @return string|null */
    public function getNbs()
    {
        return $this->nbs;
    }

    public function setNbs(?string $nbs): self
    {
        $this->nbs = Validador::nbs($nbs);
        return $this;
    }

    /** @return Decimal|null */
    public function getValorImpostoSeletivo()
    {
        return $this->valorImpostoSeletivo;
    }

    /** vIS já calculado (repasse). @param Decimal|string|int|float|null $valor */
    public function setValorImpostoSeletivo($valor): self
    {
        $this->valorImpostoSeletivo = self::decimal($valor, 'valorImpostoSeletivo', false, 13, 2, 'VSN-003', 'VSN-003');
        return $this;
    }

    /** @return Decimal|null */
    public function getPCBSSN()
    {
        return $this->pCBSSN;
    }

    /** @return Decimal|null */
    public function getPIBSSN()
    {
        return $this->pIBSSN;
    }

    /**
     * Alíquotas efetivas do Simples, em pontos percentuais (até 3 inteiros e 34 casas).
     *
     * @param Decimal|string|int|float|null $pCBSSN
     * @param Decimal|string|int|float|null $pIBSSN
     */
    public function setAliquotas($pCBSSN, $pIBSSN = null): self
    {
        $this->pCBSSN = self::decimal($pCBSSN, 'pCBSSN', false, 3, 34, 'VSN-004', 'VSN-005');
        $this->pIBSSN = self::decimal($pIBSSN, 'pIBSSN', false, 3, 34, 'VSN-006', 'VSN-007');
        return $this;
    }

    /**
     * Campos do ISS (só considerados na NFS-e do cálculo não assistido): decidem
     * o par de alíquotas com ou sem redistribuição do ISS.
     */
    public function setIss(?string $tribISSQN, ?string $tpRetISSQN = null, ?string $tpBM = null): self
    {
        $limpar = function ($v) {
            return $v === null || trim($v) === '' ? null : trim($v);
        };
        $this->tribISSQN = $limpar($tribISSQN);
        $this->tpRetISSQN = $limpar($tpRetISSQN);
        $this->tpBM = $limpar($tpBM);
        return $this;
    }

    /** @return string|null */
    public function getTribISSQN()
    {
        return $this->tribISSQN;
    }

    /** @return string|null */
    public function getTpRetISSQN()
    {
        return $this->tpRetISSQN;
    }

    /** @return string|null */
    public function getTpBM()
    {
        return $this->tpBM;
    }

    private static function decimal($valor, string $campo, bool $obrigatorio, int $inteiros, int $casas, string $codigoAusente, string $codigoInvalido)
    {
        try {
            return Validador::decimal($valor, $campo, $obrigatorio, $inteiros, $casas);
        } catch (ValidacaoException $e) {
            $codigo = $e->getCodigo() === 'VAL-001' ? $codigoAusente : $codigoInvalido;
            throw new ValidacaoException($e->getMessage(), $codigo, $campo);
        }
    }

    /**
     * Monta o item a partir do JSON da API oficial (ItemSimplesInput).
     */
    public static function fromArray(array $d): self
    {
        $item = new self(
            (int) (isset($d['numero']) ? $d['numero'] : 0),
            (string) (isset($d['cClassTrib']) ? $d['cClassTrib'] : ''),
            isset($d['baseCalculo']) ? $d['baseCalculo'] : null
        );
        $item->setCAtivSN(isset($d['cAtivSN']) ? (string) $d['cAtivSN'] : null);
        $ncm = isset($d['NCM']) ? $d['NCM'] : (isset($d['ncm']) ? $d['ncm'] : null);
        $nbs = isset($d['NBS']) ? $d['NBS'] : (isset($d['nbs']) ? $d['nbs'] : null);
        $item->setNcm($ncm === null ? null : (string) $ncm);
        $item->setNbs($nbs === null ? null : (string) $nbs);
        $item->setValorImpostoSeletivo(isset($d['valorImpostoSeletivo']) ? $d['valorImpostoSeletivo'] : null);
        $item->setAliquotas(
            isset($d['pCBSSN']) ? $d['pCBSSN'] : null,
            isset($d['pIBSSN']) ? $d['pIBSSN'] : null
        );
        $item->setIss(
            isset($d['tribISSQN']) ? (string) $d['tribISSQN'] : null,
            isset($d['tpRetISSQN']) ? (string) $d['tpRetISSQN'] : null,
            isset($d['tpBM']) ? (string) $d['tpBM'] : null
        );
        return $item;
    }
}
