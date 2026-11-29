<?php

namespace CalculadoraCbsIbs\Entities\SimplesNacional;

use CalculadoraCbsIbs\Entities\Vigencia;

/**
 * Matriz de regime de apuração (REGIME_APURACAO_SIMPLES_NACIONAL): decide se
 * calcula, se gera IBS e para onde vão os valores (devido x pendente/suspenso).
 */
final class RegimeApuracao
{
    const DESTINO_DEVIDO = 'DEVIDO';
    const DESTINO_PENDENTE_SUSPENSO = 'PENDENTE_SUSPENSO';
    const DESTINO_ZERO = 'ZERO';

    /** @var int */
    private $id;
    /** @var string */
    private $codigo;
    /** @var string */
    private $descricao;
    /** @var bool */
    private $calculaTributos;
    /** @var bool */
    private $geraIbs;
    /** @var string|null */
    private $destinoDevido;
    /** @var string|null */
    private $destinoPendenteSuspenso;
    /** @var Vigencia */
    private $vigencia;

    public static function fromRow(array $r): self
    {
        $g = new self();
        $g->id = (int) $r['RASN_ID'];
        $g->codigo = (string) $r['RASN_CD'];
        $g->descricao = (string) $r['RASN_DESCRICAO'];
        $g->calculaTributos = (bool) $r['RASN_IN_CALCULA_TRIBUTOS'];
        $g->geraIbs = (bool) $r['RASN_IN_GERA_IBS'];
        $g->destinoDevido = $r['RASN_DESTINO_DEVIDO'];
        $g->destinoPendenteSuspenso = $r['RASN_DESTINO_PENDENTE_SUSPENSO'];
        $g->vigencia = new Vigencia($r['RASN_INICIO_VIGENCIA'], $r['RASN_FIM_VIGENCIA']);
        return $g;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function calculaTributos(): bool
    {
        return $this->calculaTributos;
    }

    public function geraIbs(): bool
    {
        return $this->geraIbs;
    }

    /** @return string|null */
    public function getDestinoDevido()
    {
        return $this->destinoDevido;
    }

    /** @return string|null */
    public function getDestinoPendenteSuspenso()
    {
        return $this->destinoPendenteSuspenso;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
