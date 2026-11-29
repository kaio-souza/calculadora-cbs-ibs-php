<?php

namespace CalculadoraCbsIbs\Entities\Nfse;

use CalculadoraCbsIbs\Enums\LocalFornecimento;
use CalculadoraCbsIbs\Enums\LocalIncidencia;

/**
 * Indicador de operação do IBS/CBS na NFS-e (cIndOp - INDICADOR_OPERACAO_IBS_CBS).
 */
final class IndicadorOperacao implements \JsonSerializable
{
    /** @var string */
    private $codigo;
    /** @var string|null */
    private $tipoOperacao;
    /** @var int|null */
    private $codigoLocalFornecimento;
    /** @var int|null */
    private $codigoLocalIncidencia;
    /** @var string|null */
    private $textoLocalIncidencia;
    /** @var bool|null */
    private $prestacaoServicoOnerosa;
    /** @var bool|null */
    private $adquirenteExterior;

    public static function fromRow(array $io, ?array $vinculo = null): self
    {
        $i = new self();
        $i->codigo = (string) $io['IOIC_CD'];
        $i->tipoOperacao = $io['IOIC_TIPO_OPERACAO'];
        $i->codigoLocalFornecimento = $io['IOIC_CD_LOCAL_FORNECIMENTO_DFE'] === null ? null : (int) $io['IOIC_CD_LOCAL_FORNECIMENTO_DFE'];
        $i->codigoLocalIncidencia = $io['IOIC_CD_LOCAL_INCIDENCIA'] === null ? null : (int) $io['IOIC_CD_LOCAL_INCIDENCIA'];
        $i->textoLocalIncidencia = $io['IOIC_LOCAL_INCIDENCIA'];
        if ($vinculo !== null) {
            $i->prestacaoServicoOnerosa = $vinculo['CNIL_IN_PS_ONEROSA'] === null ? null : (int) $vinculo['CNIL_IN_PS_ONEROSA'] === 1;
            $i->adquirenteExterior = $vinculo['CNIL_IN_ADQ_EXTERIOR'] === null ? null : (int) $vinculo['CNIL_IN_ADQ_EXTERIOR'] === 1;
        }
        return $i;
    }

    /** cIndOp */
    public function getCodigo(): string { return $this->codigo; }
    /** @return string|null */
    public function getTipoOperacao() { return $this->tipoOperacao; }
    /** @return int|null */
    public function getCodigoLocalFornecimento() { return $this->codigoLocalFornecimento; }
    /** @return string|null */
    public function getLocalFornecimento() { return LocalFornecimento::descricao($this->codigoLocalFornecimento); }
    /** @return int|null */
    public function getCodigoLocalIncidencia() { return $this->codigoLocalIncidencia; }
    /** @return string|null */
    public function getLocalIncidencia() { return LocalIncidencia::descricao($this->codigoLocalIncidencia); }
    /** @return bool|null */
    public function isPrestacaoServicoOnerosa() { return $this->prestacaoServicoOnerosa; }
    /** @return bool|null */
    public function isAdquirenteExterior() { return $this->adquirenteExterior; }

    public function toArray(): array
    {
        return [
            'cIndOp' => $this->codigo,
            'tipoOperacao' => $this->tipoOperacao,
            'codigoLocalFornecimento' => $this->codigoLocalFornecimento,
            'localFornecimento' => $this->getLocalFornecimento(),
            'codigoLocalIncidencia' => $this->codigoLocalIncidencia,
            'localIncidencia' => $this->getLocalIncidencia(),
            'prestacaoServicoOnerosa' => $this->prestacaoServicoOnerosa,
            'adquirenteExterior' => $this->adquirenteExterior,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
