<?php

namespace CalculadoraCbsIbs\Helpers;

use CalculadoraCbsIbs\Exceptions\CalculoException;

/**
 * Avaliador das expressões aritméticas armazenadas em TRATAMENTO_TRIBUTARIO
 * (substitui o JEXL da calculadora oficial). Suporta números, variáveis,
 * + - * /, parênteses e sinal unário. Toda conta é feita com {@see Decimal}:
 * exata, exceto a divisão (34 dígitos significativos).
 */
final class AvaliadorExpressao
{
    /** @var array<string, array> cache de expressões já tokenizadas */
    private static $cache = [];

    /** @var array */
    private $tokens;
    /** @var int */
    private $posicao;
    /** @var array<string, Decimal> */
    private $variaveis;
    /** @var string */
    private $expressao;

    /**
     * @param array<string, Decimal|null> $variaveis valores nulos viram zero (como na calculadora oficial)
     */
    public static function avaliar(string $expressao, array $variaveis): Decimal
    {
        $avaliador = new self();
        $avaliador->expressao = trim($expressao);
        $avaliador->variaveis = [];
        foreach ($variaveis as $nome => $valor) {
            $avaliador->variaveis[$nome] = $valor === null ? Decimal::zero() : Decimal::of($valor);
        }
        if (!isset(self::$cache[$avaliador->expressao])) {
            self::$cache[$avaliador->expressao] = self::tokenizar($avaliador->expressao);
        }
        $avaliador->tokens = self::$cache[$avaliador->expressao];
        $avaliador->posicao = 0;
        $resultado = $avaliador->soma();
        if ($avaliador->posicao < count($avaliador->tokens)) {
            throw new CalculoException("Expressão inválida: '{$expressao}'.");
        }
        return $resultado;
    }

    /** Indica se a expressão referencia a variável informada. */
    public static function usaVariavel(string $expressao, string $variavel): bool
    {
        return (bool) preg_match('/\b' . preg_quote($variavel, '/') . '\b/', $expressao);
    }

    private static function tokenizar(string $expressao): array
    {
        if (!preg_match_all('/\s*(\d+(?:\.\d+)?|\.\d+|[A-Za-z_][A-Za-z0-9_]*|[-+*\/()])\s*/A', $expressao, $m)
            || implode('', $m[0]) !== $expressao) {
            throw new CalculoException("Expressão inválida: '{$expressao}'.");
        }
        return $m[1];
    }

    private function atual()
    {
        return isset($this->tokens[$this->posicao]) ? $this->tokens[$this->posicao] : null;
    }

    private function soma(): Decimal
    {
        $valor = $this->produto();
        while (($op = $this->atual()) === '+' || $op === '-') {
            $this->posicao++;
            $direita = $this->produto();
            $valor = $op === '+' ? $valor->add($direita) : $valor->sub($direita);
        }
        return $valor;
    }

    private function produto(): Decimal
    {
        $valor = $this->unario();
        while (($op = $this->atual()) === '*' || $op === '/') {
            $this->posicao++;
            $direita = $this->unario();
            if ($op === '*') {
                $valor = $valor->mul($direita);
            } else {
                if ($direita->isZero()) {
                    throw new CalculoException("Divisão por zero na expressão '{$this->expressao}'.");
                }
                $valor = $valor->div($direita);
            }
        }
        return $valor;
    }

    private function unario(): Decimal
    {
        $op = $this->atual();
        if ($op === '-' || $op === '+') {
            $this->posicao++;
            $valor = $this->unario();
            return $op === '-' ? $valor->negate() : $valor;
        }
        return $this->primario();
    }

    private function primario(): Decimal
    {
        $token = $this->atual();
        if ($token === null) {
            throw new CalculoException("Expressão incompleta: '{$this->expressao}'.");
        }
        $this->posicao++;
        if ($token === '(') {
            $valor = $this->soma();
            if ($this->atual() !== ')') {
                throw new CalculoException("Parêntese não fechado na expressão '{$this->expressao}'.");
            }
            $this->posicao++;
            return $valor;
        }
        if (preg_match('/^[\d.]/', $token)) {
            return Decimal::of($token);
        }
        if (preg_match('/^[A-Za-z_]/', $token)) {
            if (!array_key_exists($token, $this->variaveis)) {
                throw new CalculoException("Variável '{$token}' não mapeada na expressão '{$this->expressao}'.");
            }
            return $this->variaveis[$token];
        }
        throw new CalculoException("Token inesperado '{$token}' na expressão '{$this->expressao}'.");
    }
}
