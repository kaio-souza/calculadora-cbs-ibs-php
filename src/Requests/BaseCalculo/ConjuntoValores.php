<?php

namespace CalculadoraCbsIbs\Requests\BaseCalculo;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Base das entidades que são um conjunto fechado de valores monetários
 * (componentes de base de cálculo). Só aceita os campos declarados em
 * CAMPOS, sempre não negativos.
 */
abstract class ConjuntoValores
{
    /** Campos aceitos (sobrescrito pelas subclasses). */
    const CAMPOS = [];

    /** @var array<string, Decimal|null> */
    protected $valores = [];

    /**
     * Define um componente pelo nome (tag do leiaute).
     *
     * @param Decimal|string|int|float|null $valor
     * @return static
     */
    public function definir(string $campo, $valor)
    {
        if (!in_array($campo, static::CAMPOS, true)) {
            throw new ValidacaoException("Campo '{$campo}' não existe em " . static::class . '. Aceitos: ' . implode(', ', static::CAMPOS) . '.', 'VAL-009', $campo);
        }
        $this->valores[$campo] = Validador::decimal($valor, $campo, false, 13);
        return $this;
    }

    /** @return Decimal|null */
    public function obter(string $campo)
    {
        return isset($this->valores[$campo]) ? $this->valores[$campo] : null;
    }

    public function obterOuZero(string $campo): Decimal
    {
        return $this->obter($campo) ?: Decimal::zero();
    }

    public function possuiValores(): bool
    {
        foreach ($this->valores as $valor) {
            if ($valor !== null) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return static
     */
    public static function fromArray(array $dados)
    {
        $objeto = new static();
        foreach ($dados as $campo => $valor) {
            if (in_array($campo, static::CAMPOS, true)) {
                $objeto->definir($campo, $valor);
            }
        }
        return $objeto;
    }

    public function toArray(): array
    {
        $saida = [];
        foreach (static::CAMPOS as $campo) {
            if ($this->obter($campo) !== null) {
                $saida[$campo] = (string) $this->obter($campo);
            }
        }
        return $saida;
    }
}
