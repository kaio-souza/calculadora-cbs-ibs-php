<?php

namespace CalculadoraCbsIbs\Entities\Nfse;

/**
 * Par CST x cClassTrib admitido para uma NBS na NFS-e.
 */
final class SituacaoClassificacao implements \JsonSerializable
{
    /** @var string */
    private $cst;
    /** @var string */
    private $descricaoCst;
    /** @var string */
    private $cClassTrib;
    /** @var string */
    private $descricaoClassificacao;

    public function __construct(string $cst, string $descricaoCst, string $cClassTrib, string $descricaoClassificacao)
    {
        $this->cst = $cst;
        $this->descricaoCst = $descricaoCst;
        $this->cClassTrib = $cClassTrib;
        $this->descricaoClassificacao = $descricaoClassificacao;
    }

    public function getCst(): string { return $this->cst; }
    public function getDescricaoCst(): string { return $this->descricaoCst; }
    public function getCClassTrib(): string { return $this->cClassTrib; }
    public function getDescricaoClassificacao(): string { return $this->descricaoClassificacao; }

    public function toArray(): array
    {
        return [
            'codigoSituacaoTributaria' => $this->cst,
            'descricaoSituacaoTributaria' => $this->descricaoCst,
            'codigoClassificacaoTributaria' => $this->cClassTrib,
            'descricaoClassificacaoTributaria' => $this->descricaoClassificacao,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
