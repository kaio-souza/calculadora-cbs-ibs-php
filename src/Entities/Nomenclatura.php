<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * Código NCM (mercadoria) ou NBS (serviço).
 */
final class Nomenclatura
{
    const NCM = 'NCM';
    const NBS = 'NBS';

    /** @var string */
    private $tipo;
    /** @var string */
    private $codigo;
    /** @var string */
    private $descricao;
    /** @var Vigencia */
    private $vigencia;

    public function __construct(string $tipo, string $codigo, string $descricao, Vigencia $vigencia)
    {
        $this->tipo = $tipo;
        $this->codigo = $codigo;
        $this->descricao = $descricao;
        $this->vigencia = $vigencia;
    }

    public function getTipo(): string
    {
        return $this->tipo;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getDescricao(): string
    {
        return $this->descricao;
    }

    public function getVigencia(): Vigencia
    {
        return $this->vigencia;
    }
}
