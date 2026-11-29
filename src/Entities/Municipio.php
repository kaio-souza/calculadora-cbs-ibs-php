<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * Município (tabela MUNICIPIO) com a UF resolvida.
 */
final class Municipio
{
    /** @var int código IBGE */
    private $codigo;
    /** @var string */
    private $nome;
    /** @var int código IBGE da UF */
    private $codigoUf;
    /** @var string|null */
    private $siglaUf;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r, ?string $siglaUf = null): self
    {
        $m = new self();
        $m->codigo = (int) $r['MUNI_CD'];
        $m->nome = (string) $r['MUNI_NOME'];
        $m->codigoUf = (int) $r['MUNI_UF_CD'];
        $m->siglaUf = $siglaUf;
        $m->vigencia = new Vigencia($r['MUNI_INICIO_VIGENCIA'], $r['MUNI_FIM_VIGENCIA']);
        return $m;
    }

    public function getCodigo(): int
    {
        return $this->codigo;
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function getCodigoUf(): int
    {
        return $this->codigoUf;
    }

    /** @return string|null */
    public function getSiglaUf()
    {
        return $this->siglaUf;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
