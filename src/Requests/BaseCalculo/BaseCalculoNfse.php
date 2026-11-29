<?php

namespace CalculadoraCbsIbs\Requests\BaseCalculo;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Entrada da base de cálculo unificada da NFS-e (BaseCalculoUnificadaNfseInput).
 */
final class BaseCalculoNfse
{
    // opSimpNac
    const NAO_OPTANTE = 1;
    const MEI = 2;
    const OPTANTE_ME_EPP = 3;
    const OPTANTE_PENDENTE = 4;
    // regApIBSCBSSN
    const IBS_CBS_PELO_SN = 1;
    const CBS_PELO_SN_IBS_REGULAR = 2;
    const AMBOS_REGULARES = 3;
    // situação
    const SITUACAO_COMUM = 'comum';
    const SITUACAO_SALAO_PARCEIRO = 'salaoParceiro';
    const SITUACAO_LOCACAO = 'locacao9903';

    /** Tipos de ajuste: código => [repercute IBS/CBS, repercute SN, exige descrição]. */
    const TIPOS_AJUSTE = [
        '101' => [true, false, false], // subcontratação
        '102' => [true, false, false], // consórcio
        '103' => [true, false, false], // intermediação
        '104' => [true, false, false], // cessão de mão de obra
        '105' => [true, false, false], // ressarcimento
        '199' => [true, false, true],  // outros
        '9' => [false, true, false],   // profissional-parceiro
    ];

    /** @var int */
    private $anoFatoGerador;
    /** @var int */
    private $opSimpNac;
    /** @var string */
    private $situacao;
    /** @var int|null */
    private $regApIBSCBSSN;
    /** @var Decimal|null */
    private $vServ;
    /** @var Decimal|null */
    private $vDescIncond;
    /** @var Decimal|null */
    private $vISSQN;
    /** @var Decimal|null */
    private $vPIS;
    /** @var Decimal|null */
    private $vCOFINS;
    /** @var array[] [tpAjusteBC, vAjusteAplic Decimal, xTpAjusteBC] */
    private $documentos = [];
    /** @var array|null ['pCopropriedade','vTotOper','vDescIncondTot','somaAjustesLocImoveis'] => Decimal */
    private $locacao;

    public function __construct(int $anoFatoGerador, int $opSimpNac, string $situacao = self::SITUACAO_COMUM, ?int $regApIBSCBSSN = null)
    {
        if ($opSimpNac < 1 || $opSimpNac > 4) {
            throw new ValidacaoException("opSimpNac inválido: {$opSimpNac} (1 a 4).", 'VAL-009', 'opSimpNac');
        }
        if (!in_array($situacao, [self::SITUACAO_COMUM, self::SITUACAO_SALAO_PARCEIRO, self::SITUACAO_LOCACAO], true)) {
            throw new ValidacaoException("Situação inválida: '{$situacao}'.", 'VAL-009', 'situacao');
        }
        if ($regApIBSCBSSN !== null && ($regApIBSCBSSN < 1 || $regApIBSCBSSN > 3)) {
            throw new ValidacaoException("regApIBSCBSSN inválido: {$regApIBSCBSSN} (1 a 3).", 'VAL-009', 'regApIBSCBSSN');
        }
        $this->anoFatoGerador = $anoFatoGerador;
        $this->opSimpNac = $opSimpNac;
        $this->situacao = $situacao;
        $this->regApIBSCBSSN = $regApIBSCBSSN;
    }

    /**
     * @param Decimal|string|int|float|null $vServ
     */
    public function setValores($vServ, $vDescIncond = null, $vISSQN = null, $vPIS = null, $vCOFINS = null): self
    {
        $this->vServ = Validador::decimal($vServ, 'vServ');
        $this->vDescIncond = Validador::decimal($vDescIncond, 'vDescIncond');
        $this->vISSQN = Validador::decimal($vISSQN, 'vISSQN');
        $this->vPIS = Validador::decimal($vPIS, 'vPIS');
        $this->vCOFINS = Validador::decimal($vCOFINS, 'vCOFINS');
        return $this;
    }

    /**
     * Documento de ajuste da base (dedução).
     *
     * @param Decimal|string|int|float $vAjusteAplic
     */
    public function addDocumento(string $tpAjusteBC, $vAjusteAplic, ?string $xTpAjusteBC = null): self
    {
        if (trim($tpAjusteBC) === '') {
            throw new ValidacaoException('tpAjusteBC é obrigatório.', 'VAL-002', 'documentos.tpAjusteBC');
        }
        $this->documentos[] = [trim($tpAjusteBC), Validador::decimal($vAjusteAplic, 'documentos.vAjusteAplic', true), $xTpAjusteBC];
        return $this;
    }

    /** Grupo de locação de imóveis (situação LOCACAO_9903). */
    public function setLocacao($pCopropriedade, $vTotOper, $vDescIncondTot, $somaAjustesLocImoveis): self
    {
        $this->locacao = [
            'pCopropriedade' => Validador::decimal($pCopropriedade, 'locacao.pCopropriedade', true, 3),
            'vTotOper' => Validador::decimal($vTotOper, 'locacao.vTotOper', true),
            'vDescIncondTot' => Validador::decimal($vDescIncondTot, 'locacao.vDescIncondTot', true),
            'somaAjustesLocImoveis' => Validador::decimal($somaAjustesLocImoveis, 'locacao.somaAjustesLocImoveis', true),
        ];
        return $this;
    }

    public function getAnoFatoGerador(): int { return $this->anoFatoGerador; }
    public function getOpSimpNac(): int { return $this->opSimpNac; }
    public function getSituacao(): string { return $this->situacao; }
    /** @return int|null */
    public function getRegApIBSCBSSN() { return $this->regApIBSCBSSN; }
    public function getVServ(): Decimal { return $this->vServ ?: Decimal::zero(); }
    public function getVDescIncond(): Decimal { return $this->vDescIncond ?: Decimal::zero(); }
    public function getVISSQN(): Decimal { return $this->vISSQN ?: Decimal::zero(); }
    public function getVPIS(): Decimal { return $this->vPIS ?: Decimal::zero(); }
    public function getVCOFINS(): Decimal { return $this->vCOFINS ?: Decimal::zero(); }
    public function getDocumentos(): array { return $this->documentos; }
    /** @return array|null */
    public function getLocacao() { return $this->locacao; }

    public static function fromArray(array $d): self
    {
        $v = function ($k) use ($d) {
            return isset($d[$k]) ? $d[$k] : null;
        };
        $b = new self((int) $v('anoFatoGerador'), (int) $v('opSimpNac'), (string) ($v('situacao') ?: self::SITUACAO_COMUM), $v('regApIBSCBSSN') === null ? null : (int) $v('regApIBSCBSSN'));
        $b->setValores($v('vServ'), $v('vDescIncond'), $v('vISSQN'), $v('vPIS'), $v('vCOFINS'));
        foreach ((array) $v('documentos') as $doc) {
            $b->addDocumento((string) (isset($doc['tpAjusteBC']) ? $doc['tpAjusteBC'] : ''), isset($doc['vAjusteAplic']) ? $doc['vAjusteAplic'] : null, isset($doc['xTpAjusteBC']) ? $doc['xTpAjusteBC'] : null);
        }
        if (is_array($v('locacao'))) {
            $l = $d['locacao'];
            $b->setLocacao($l['pCopropriedade'] ?? null, $l['vTotOper'] ?? null, $l['vDescIncondTot'] ?? null, $l['somaAjustesLocImoveis'] ?? null);
        }
        return $b;
    }
}
