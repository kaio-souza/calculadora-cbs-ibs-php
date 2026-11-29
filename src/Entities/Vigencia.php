<?php

namespace CalculadoraCbsIbs\Entities;

/**
 * Período de vigência (datas ISO "Y-m-d"; fim nulo = vigência aberta).
 */
final class Vigencia
{
    /** @var string */
    private $inicio;
    /** @var string|null */
    private $fim;

    public function __construct(string $inicio, ?string $fim = null)
    {
        $this->inicio = substr($inicio, 0, 10);
        $this->fim = $fim === null || $fim === '' ? null : substr($fim, 0, 10);
    }

    public function getInicio(): string
    {
        return $this->inicio;
    }

    /** @return string|null */
    public function getFim()
    {
        return $this->fim;
    }

    public function vigenteEm(string $data): bool
    {
        return $this->inicio <= $data && ($this->fim === null || $this->fim >= $data);
    }

    public function toArray(): array
    {
        return ['inicio' => $this->inicio, 'fim' => $this->fim];
    }
}
