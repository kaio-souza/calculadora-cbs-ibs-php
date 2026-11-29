<?php

namespace CalculadoraCbsIbs\Responses\SimplesNacional;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Como o par de alíquotas de um item foi escolhido na linha de alíquotas
 * efetivas (cálculo não assistido).
 *
 * Tipo: SEM_ALIQUOTA, PAR_UNICO, SEM_REDISTRIBUICAO, COM_REDISTRIBUICAO.
 * Regra: DOCUMENTO, ATIVIDADE_NAO_TRIBUTADA, ANEXO_SEM_ISS, ISS_FORA_DO_SIMPLES,
 *        ATIVIDADE_SEM_ISS, ISS_NAO_INCIDE, ISENCAO_MUNICIPAL, ISS_RETIDO, PADRAO.
 * Motivo: RESOLVIDA, ATIVIDADE_SEM_ANEXO, ATIVIDADE_DESCONHECIDA, ANEXO_SEM_ALIQUOTA,
 *         ATIVIDADE_INADMISSIVEL_NO_DOCUMENTO, FATOR_R_AUSENTE, ITEM_NAO_IMPLEMENTADO.
 */
final class ResolucaoAliquotaItem extends Serializavel
{
    /** @var int */
    private $numero;
    /** @var string|null */
    private $cAtivSN;
    /** @var string|null */
    private $anexo;
    /** @var string|null */
    private $tipoAliquota;
    /** @var string|null */
    private $regra;
    /** @var Decimal|null */
    private $pIBSSN;
    /** @var Decimal|null */
    private $pCBSSN;
    /** @var string */
    private $motivo;
    /** @var string[] */
    private $avisos;

    public function __construct(int $numero, ?string $cAtivSN, ?string $anexo, ?string $tipoAliquota, ?string $regra, ?Decimal $pIBSSN, ?Decimal $pCBSSN, string $motivo, array $avisos = [])
    {
        $this->numero = $numero;
        $this->cAtivSN = $cAtivSN;
        $this->anexo = $anexo;
        $this->tipoAliquota = $tipoAliquota;
        $this->regra = $regra;
        $this->pIBSSN = $pIBSSN;
        $this->pCBSSN = $pCBSSN;
        $this->motivo = $motivo;
        $this->avisos = $avisos;
    }

    public function getNumero(): int { return $this->numero; }
    /** @return string|null */
    public function getCAtivSN() { return $this->cAtivSN; }
    /** Anexo aplicado (I a V). @return string|null */
    public function getAnexo() { return $this->anexo; }
    /** @return string|null */
    public function getTipoAliquota() { return $this->tipoAliquota; }
    /** @return string|null */
    public function getRegra() { return $this->regra; }
    /** @return Decimal|null */
    public function getPIBSSN() { return $this->pIBSSN; }
    /** @return Decimal|null */
    public function getPCBSSN() { return $this->pCBSSN; }
    public function getMotivo(): string { return $this->motivo; }
    /** @return string[] */
    public function getAvisos(): array { return $this->avisos; }

    public function toArray(): array
    {
        return self::semNulos([
            'numero' => $this->numero,
            'cAtivSN' => $this->cAtivSN,
            'anexoAplicado' => $this->anexo,
            'tipoAliquota' => $this->tipoAliquota,
            'regraAliquota' => $this->regra,
            'pIBSSN' => $this->pIBSSN === null ? null : (string) $this->pIBSSN,
            'pCBSSN' => $this->pCBSSN === null ? null : (string) $this->pCBSSN,
            'motivo' => $this->motivo,
            'avisos' => $this->avisos,
        ]);
    }
}
