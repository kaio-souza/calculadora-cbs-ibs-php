<?php

namespace CalculadoraCbsIbs\Requests\SimplesNacional;

use DateTimeImmutable;
use DateTimeInterface;
use CalculadoraCbsIbs\Enums\TipoEnteGovernamental;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Operação do cálculo NÃO ASSISTIDO do Simples Nacional
 * (POST /observabilidade/simples-nacional/nao-assistido): o contribuinte
 * informa a linha de alíquotas efetivas (por anexo) e a biblioteca escolhe o
 * par de alíquotas de cada item pela atividade (cAtivSN), fator "r",
 * sublimite e situação do ISS.
 *
 * O regime segue o vocabulário do documento:
 *  - NF-e/NFC-e/CT-e... (CRT):  setRegimeCrt($crt, $tpRegimeIBSCBS)
 *  - NFS-e (91):                 setRegimeNfse($opSimpNac, $regApIBSCBSSN, $regApTribSN)
 */
final class OperacaoSimplesNaoAssistida
{
    use \CalculadoraCbsIbs\Requests\ItensRejeitados;

    /** @var string */
    private $id;
    /** @var string */
    private $versao;
    /** @var DateTimeImmutable */
    private $data;
    /** @var int */
    private $tpDoc;
    /** @var int|null */
    private $crt;
    /** @var int|null */
    private $tpRegimeIBSCBS;
    /** @var int|null */
    private $opSimpNac;
    /** @var int|null */
    private $regApIBSCBSSN;
    /** @var int|null */
    private $regApTribSN;
    /** @var int|null */
    private $tpEnteGov;
    /** @var AliquotasEfetivas|null */
    private $aliquotasEfetivas;
    /** @var ItemSimples[] */
    private $itens = [];

    /**
     * @param DateTimeInterface|string $data
     */
    public function __construct($data, int $tpDoc, string $id = '1', string $versao = '1.0.0')
    {
        try {
            $this->data = Validador::data($data, 'data');
        } catch (ValidacaoException $e) {
            throw new ValidacaoException($e->getMessage(), 'VSN-012', 'data');
        }
        if (trim($id) === '' || trim($versao) === '') {
            throw new ValidacaoException('O identificador (id) e a versão (versao) da operação são obrigatórios.', 'VSN-013', trim($id) === '' ? 'id' : 'versao');
        }
        $this->tpDoc = $tpDoc;
        $this->id = $id;
        $this->versao = $versao;
    }

    /** Regime nos documentos com CRT (NF-e, NFC-e, CT-e, BP-e, NFCom...). */
    public function setRegimeCrt(?int $crt, ?int $tpRegimeIBSCBS = null): self
    {
        $this->crt = $crt;
        $this->tpRegimeIBSCBS = $tpRegimeIBSCBS;
        return $this;
    }

    /**
     * Regime na NFS-e.
     *
     * @param int|null $opSimpNac 1 não optante, 2 MEI, 3 ME/EPP, 4 optante pendente
     * @param int|null $regApIBSCBSSN 1 IBS+CBS pelo SN, 2 CBS pelo SN e IBS regular, 3 ambos regulares
     * @param int|null $regApTribSN 1 federais e ISS no SN, 2 ISS fora, 3 federais e ISS fora
     */
    public function setRegimeNfse(?int $opSimpNac, ?int $regApIBSCBSSN = null, ?int $regApTribSN = null): self
    {
        $this->opSimpNac = $opSimpNac;
        $this->regApIBSCBSSN = $regApIBSCBSSN;
        $this->regApTribSN = $regApTribSN;
        return $this;
    }

    public function setTpEnteGov(?int $tpEnteGov): self
    {
        if ($tpEnteGov !== null) {
            try {
                TipoEnteGovernamental::validar($tpEnteGov, TipoEnteGovernamental::MUNICIPIO);
            } catch (ValidacaoException $e) {
                throw new ValidacaoException($e->getMessage(), 'VSN-024', 'tpEnteGov');
            }
        }
        $this->tpEnteGov = $tpEnteGov;
        return $this;
    }

    public function setAliquotasEfetivas(?AliquotasEfetivas $aliquotas): self
    {
        $this->aliquotasEfetivas = $aliquotas;
        return $this;
    }

    public function addItem(ItemSimples $item): self
    {
        $this->itens[] = $item;
        return $this;
    }

    public function getId(): string { return $this->id; }
    public function getVersao(): string { return $this->versao; }
    public function getData(): string { return $this->data->format('Y-m-d'); }
    public function getTpDoc(): int { return $this->tpDoc; }
    /** @return int|null */
    public function getCrt() { return $this->crt; }
    /** @return int|null */
    public function getTpRegimeIBSCBS() { return $this->tpRegimeIBSCBS; }
    /** @return int|null */
    public function getOpSimpNac() { return $this->opSimpNac; }
    /** @return int|null */
    public function getRegApIBSCBSSN() { return $this->regApIBSCBSSN; }
    /** @return int|null */
    public function getRegApTribSN() { return $this->regApTribSN; }
    /** @return int|null */
    public function getTpEnteGov() { return $this->tpEnteGov; }
    /** @return AliquotasEfetivas|null */
    public function getAliquotasEfetivas() { return $this->aliquotasEfetivas; }
    /** @return ItemSimples[] */
    public function getItens(): array { return $this->itens; }

    /**
     * Monta a operação a partir do JSON (tolerante: itens inválidos viram
     * INCONSISTENCIA_ENTRADA no resultado em vez de exceção).
     *
     * Monta a operação a partir do JSON da API oficial (OperacaoSimplesNaoAssistidaInput).
     */
    public static function fromArray(array $d, bool $tolerante = false): self
    {
        $inteiro = function ($chave) use ($d) {
            if (!isset($d[$chave]) || trim((string) $d[$chave]) === '') {
                return null;
            }
            if (!preg_match('/^\s*-?\d+\s*$/', (string) $d[$chave])) {
                throw new ValidacaoException("O campo {$chave} deve ser numérico, recebido: '{$d[$chave]}'.", 'VSN-000', $chave);
            }
            return (int) $d[$chave];
        };
        if ($inteiro('tpDoc') === null) {
            throw new ValidacaoException('O tipo de documento fiscal (tpDoc) é obrigatório e não foi informado.', 'VSN-014', 'tpDoc');
        }
        $op = new self(
            isset($d['data']) ? $d['data'] : null,
            $inteiro('tpDoc'),
            isset($d['id']) ? (string) $d['id'] : '',
            isset($d['versao']) ? (string) $d['versao'] : ''
        );
        $op->setRegimeCrt($inteiro('CRT'), $inteiro('tpRegimeIBSCBS'));
        $op->setRegimeNfse($inteiro('opSimpNac'), $inteiro('regApIBSCBSSN'), $inteiro('regApTribSN'));
        $op->setTpEnteGov($inteiro('tpEnteGov'));
        if (isset($d['aliquotasEfetivas']) && is_array($d['aliquotasEfetivas'])) {
            $op->setAliquotasEfetivas(AliquotasEfetivas::fromArray($d['aliquotasEfetivas']));
        }
        foreach (isset($d['itens']) ? $d['itens'] : [] as $i => $item) {
            try {
                $op->addItem(ItemSimples::fromArray($item));
            } catch (ValidacaoException $e) {
                $erro = $e->comCampo("itens[{$i}]." . $e->getCampo());
                if (!$tolerante) {
                    throw $erro;
                }
                $numero = is_array($item) && isset($item['numero']) && is_numeric($item['numero']) ? (int) $item['numero'] : $i + 1;
                $op->rejeitarItem($numero, $erro, is_array($item) ? $item : []);
            }
        }
        return $op;
    }
}
