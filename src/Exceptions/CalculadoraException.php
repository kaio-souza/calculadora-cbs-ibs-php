<?php

namespace CalculadoraCbsIbs\Exceptions;

/**
 * Exceção base da biblioteca.
 */
class CalculadoraException extends \RuntimeException
{
    /** @var string|null código do catálogo (ex.: VAL-xxx, VSN-xxx) */
    protected $codigo;
    /** @var string|null campo de entrada relacionado (ex.: itens[0].cst) */
    protected $campo;

    public function __construct(string $mensagem, ?string $codigo = null, ?string $campo = null, ?\Throwable $anterior = null)
    {
        parent::__construct($mensagem, 0, $anterior);
        $this->codigo = $codigo;
        $this->campo = $campo;
    }

    /** @return string|null */
    public function getCodigo()
    {
        return $this->codigo;
    }

    /** @return string|null */
    public function getCampo()
    {
        return $this->campo;
    }

    /** Campo no formato JSON Pointer (ex.: itens[0].cst => #/itens/0/cst). @return string|null */
    public function getPonteiro()
    {
        if ($this->campo === null) {
            return null;
        }
        return '#/' . str_replace(['[', ']', '.'], ['/', '', '/'], $this->campo);
    }

    /** @return static */
    public function comCampo(string $campo)
    {
        return new static($this->getMessage(), $this->codigo, $campo, $this->getPrevious() ?: $this);
    }

    /** Título oficial do código no catálogo (ex.: "NCM não encontrada"). @return string|null */
    public function getTitulo()
    {
        $item = $this->codigo === null ? null : \CalculadoraCbsIbs\Helpers\CatalogoErros::descrever($this->codigo);
        return $item === null ? null : $item['titulo'];
    }

    public function toArray(): array
    {
        return array_filter([
            'code' => $this->codigo,
            'title' => $this->getTitulo(),
            'pointer' => $this->getPonteiro(),
            'detail' => $this->getMessage(),
        ], function ($v) {
            return $v !== null;
        });
    }
}
