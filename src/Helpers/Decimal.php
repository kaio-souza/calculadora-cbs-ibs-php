<?php

namespace CalculadoraCbsIbs\Helpers;

use InvalidArgumentException;

/**
 * Número decimal imutável de precisão arbitrária, em PHP puro (não exige
 * bcmath/gmp). Reproduz o BigDecimal do Java usado pela calculadora oficial:
 * soma, subtração e multiplicação exatas; divisão com 34 dígitos
 * significativos; arredondamento HALF_EVEN (bancário) por padrão.
 *
 * Valor = sinal * coeficiente * 10^(-escala)
 */
final class Decimal
{
    const HALF_EVEN = 'HALF_EVEN';
    const HALF_UP = 'HALF_UP';
    const DOWN = 'DOWN';

    /** Dígitos significativos da divisão (MathContext.DECIMAL128 do Java). */
    const PRECISAO_DIVISAO = 34;

    /** @var int -1, 0 ou 1 */
    private $sinal;
    /** @var string dígitos sem zeros à esquerda ("0" quando zero) */
    private $coeficiente;
    /** @var int */
    private $escala;

    private function __construct(int $sinal, string $coeficiente, int $escala)
    {
        $coeficiente = ltrim($coeficiente, '0');
        if ($coeficiente === '') {
            $coeficiente = '0';
            $sinal = 0;
        }
        $this->sinal = $sinal;
        $this->coeficiente = $coeficiente;
        $this->escala = $escala;
    }

    /**
     * @param Decimal|string|int|float $valor
     */
    public static function of($valor): self
    {
        if ($valor instanceof self) {
            return $valor;
        }
        if (is_int($valor)) {
            return new self($valor <=> 0, (string) abs($valor), 0);
        }
        if (is_float($valor)) {
            if (!is_finite($valor)) {
                throw new InvalidArgumentException('Número decimal inválido.');
            }
            $texto = rtrim(rtrim(sprintf('%.14F', $valor), '0'), '.');
            return self::of($texto === '' || $texto === '-' ? '0' : $texto);
        }
        if (!is_string($valor)) {
            throw new InvalidArgumentException('Tipo inválido para número decimal: ' . gettype($valor));
        }
        $texto = trim($valor);
        if (!preg_match('/^([+-])?(\d*)(?:\.(\d*))?(?:[eE]([+-]?\d+))?$/', $texto, $m)
            || ($m[2] === '' && (!isset($m[3]) || $m[3] === ''))) {
            throw new InvalidArgumentException("Número decimal inválido: '{$valor}'.");
        }
        $inteiro = $m[2];
        $fracao = isset($m[3]) ? $m[3] : '';
        $expoente = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : 0;
        $sinal = (isset($m[1]) && $m[1] === '-') ? -1 : 1;
        return new self($sinal, $inteiro . $fracao, strlen($fracao) - $expoente);
    }

    public static function zero(): self
    {
        return new self(0, '0', 0);
    }

    public static function one(): self
    {
        return new self(1, '1', 0);
    }

    /**
     * Converte nulo em nulo; caso contrário, Decimal.
     *
     * @param mixed $valor
     */
    public static function ofNullable($valor)
    {
        return $valor === null ? null : self::of($valor);
    }

    // ------------------------------------------------------------------ aritmética

    public function add($outro): self
    {
        $outro = self::of($outro);
        list($a, $b, $escala) = self::alinhar($this, $outro);
        if ($this->sinal === 0) {
            return new self($outro->sinal, $b, $escala);
        }
        if ($outro->sinal === 0) {
            return new self($this->sinal, $a, $escala);
        }
        if ($this->sinal === $outro->sinal) {
            return new self($this->sinal, self::somarInteiros($a, $b), $escala);
        }
        $cmp = self::compararInteiros($a, $b);
        if ($cmp === 0) {
            return self::zero()->comEscala($escala);
        }
        if ($cmp > 0) {
            return new self($this->sinal, self::subtrairInteiros($a, $b), $escala);
        }
        return new self($outro->sinal, self::subtrairInteiros($b, $a), $escala);
    }

    public function sub($outro): self
    {
        return $this->add(self::of($outro)->negate());
    }

    public function mul($outro): self
    {
        $outro = self::of($outro);
        return new self(
            $this->sinal * $outro->sinal,
            self::multiplicarInteiros($this->coeficiente, $outro->coeficiente),
            $this->escala + $outro->escala
        );
    }

    /**
     * Divisão com {@see PRECISAO_DIVISAO} dígitos significativos (HALF_EVEN),
     * como MathContext(34, HALF_EVEN) do Java.
     */
    public function div($outro, int $precisao = self::PRECISAO_DIVISAO): self
    {
        $outro = self::of($outro);
        if ($outro->sinal === 0) {
            throw new \DivisionByZeroError('Divisão por zero.');
        }
        if ($this->sinal === 0) {
            return self::zero();
        }
        // Escala de trabalho com folga: dígitos suficientes para "precisao" significativos + 1 de guarda.
        $digitosQuociente = (strlen($this->coeficiente) - $this->escala) - (strlen($outro->coeficiente) - $outro->escala) + 1;
        $escalaAlvo = max(0, $precisao - $digitosQuociente + 1) + 2;
        // (a / 10^ea) / (b / 10^eb) com escala alvo s => (a * 10^(s + eb - ea)) / b
        $deslocamento = $escalaAlvo + $outro->escala - $this->escala;
        $dividendo = $this->coeficiente;
        $divisor = $outro->coeficiente;
        if ($deslocamento >= 0) {
            $dividendo .= str_repeat('0', $deslocamento);
        } else {
            $divisor .= str_repeat('0', -$deslocamento);
        }
        list($quociente, $resto) = self::dividirInteiros($dividendo, $divisor);
        $sinal = $this->sinal * $outro->sinal;
        // Dígito "sticky" para não perder o resto no arredondamento.
        if ($resto !== '0') {
            $quociente .= '1';
            $escalaAlvo++;
        }
        $resultado = new self($sinal, $quociente, $escalaAlvo);
        return $resultado->arredondarPrecisao($precisao);
    }

    public function negate(): self
    {
        return new self(-$this->sinal, $this->coeficiente, $this->escala);
    }

    public function abs(): self
    {
        return new self($this->sinal === 0 ? 0 : 1, $this->coeficiente, $this->escala);
    }

    /** Equivalente a BigDecimal.movePointLeft. */
    public function movePointLeft(int $casas): self
    {
        $novo = new self($this->sinal, $this->coeficiente, $this->escala + $casas);
        return $novo->escala < 0 ? $novo->comEscala(0) : $novo;
    }

    /** Equivalente a BigDecimal.movePointRight. */
    public function movePointRight(int $casas): self
    {
        return $this->movePointLeft(-$casas);
    }

    // ------------------------------------------------------------------ arredondamento

    /**
     * Equivalente a BigDecimal.setScale(escala, modo).
     */
    public function setScale(int $escala, string $modo = self::HALF_EVEN): self
    {
        if ($escala === $this->escala) {
            return $this;
        }
        if ($escala > $this->escala) {
            return $this->comEscala($escala);
        }
        $remover = $this->escala - $escala;
        $coef = $this->coeficiente;
        if (strlen($coef) < $remover + 1) {
            $coef = str_pad($coef, $remover + 1, '0', STR_PAD_LEFT);
        }
        $mantido = substr($coef, 0, strlen($coef) - $remover);
        $descartado = substr($coef, strlen($coef) - $remover);
        $incrementar = false;
        if ($modo !== self::DOWN && trim($descartado, '0') !== '') {
            $primeiro = (int) $descartado[0];
            $restoNaoZero = trim(substr($descartado, 1), '0') !== '';
            if ($primeiro > 5 || ($primeiro === 5 && $restoNaoZero)) {
                $incrementar = true;
            } elseif ($primeiro === 5) {
                $incrementar = $modo === self::HALF_UP || ((int) substr($mantido, -1)) % 2 === 1;
            }
        }
        if ($incrementar) {
            $mantido = self::somarInteiros($mantido, '1');
        }
        return new self($this->sinal, $mantido, $escala);
    }

    /** Arredonda para N dígitos significativos (HALF_EVEN). */
    private function arredondarPrecisao(int $precisao): self
    {
        $digitos = strlen($this->coeficiente);
        if ($this->sinal === 0 || $digitos <= $precisao) {
            return $this;
        }
        $novo = $this->setScale($this->escala - ($digitos - $precisao));
        return $novo;
    }

    /** Remove zeros à direita da parte decimal (stripTrailingZeros, sem escala negativa). */
    public function stripTrailingZeros(): self
    {
        if ($this->sinal === 0) {
            return self::zero();
        }
        $coef = $this->coeficiente;
        $escala = $this->escala;
        while ($escala > 0 && substr($coef, -1) === '0') {
            $coef = substr($coef, 0, -1);
            $escala--;
        }
        return new self($this->sinal, $coef, $escala);
    }

    private function comEscala(int $escala): self
    {
        $diferenca = $escala - $this->escala;
        if ($diferenca <= 0) {
            return $this;
        }
        return new self($this->sinal, $this->coeficiente . str_repeat('0', $diferenca), $escala);
    }

    // ------------------------------------------------------------------ comparação

    public function compareTo($outro): int
    {
        $outro = self::of($outro);
        if ($this->sinal !== $outro->sinal) {
            return $this->sinal <=> $outro->sinal;
        }
        if ($this->sinal === 0) {
            return 0;
        }
        list($a, $b) = self::alinhar($this, $outro);
        return self::compararInteiros($a, $b) * $this->sinal;
    }

    public function equals($outro): bool
    {
        return $this->compareTo($outro) === 0;
    }

    public function isZero(): bool
    {
        return $this->sinal === 0;
    }

    public function isNegative(): bool
    {
        return $this->sinal < 0;
    }

    public function isPositive(): bool
    {
        return $this->sinal > 0;
    }

    public function signum(): int
    {
        return $this->sinal;
    }

    public function scale(): int
    {
        return $this->escala;
    }

    // ------------------------------------------------------------------ saída

    /** Representação sem notação científica (toPlainString). */
    public function __toString(): string
    {
        $coef = $this->coeficiente;
        if ($this->escala > 0) {
            $coef = str_pad($coef, $this->escala + 1, '0', STR_PAD_LEFT);
            $coef = substr($coef, 0, -$this->escala) . '.' . substr($coef, -$this->escala);
        } elseif ($this->escala < 0) {
            $coef .= str_repeat('0', -$this->escala);
        }
        return ($this->sinal < 0 ? '-' : '') . $coef;
    }

    public function toString(): string
    {
        return (string) $this;
    }

    /** Formata com N casas (HALF_EVEN). */
    public function format(int $casas): string
    {
        return (string) $this->setScale($casas);
    }

    /** Use apenas para exibição: perde precisão. */
    public function toFloat(): float
    {
        return (float) (string) $this;
    }

    // ------------------------------------------------------------------ inteiros em string

    private static function alinhar(self $a, self $b): array
    {
        $escala = max($a->escala, $b->escala);
        return [$a->comEscala($escala)->coeficiente, $b->comEscala($escala)->coeficiente, $escala];
    }

    private static function compararInteiros(string $a, string $b): int
    {
        $a = ltrim($a, '0');
        $b = ltrim($b, '0');
        if (strlen($a) !== strlen($b)) {
            return strlen($a) <=> strlen($b);
        }
        return strcmp($a, $b) <=> 0;
    }

    private static function somarInteiros(string $a, string $b): string
    {
        $resultado = '';
        $vaiUm = 0;
        $i = strlen($a) - 1;
        $j = strlen($b) - 1;
        while ($i >= 0 || $j >= 0 || $vaiUm) {
            $soma = $vaiUm + ($i >= 0 ? (int) $a[$i] : 0) + ($j >= 0 ? (int) $b[$j] : 0);
            $resultado .= (string) ($soma % 10);
            $vaiUm = intdiv($soma, 10);
            $i--;
            $j--;
        }
        $resultado = ltrim(strrev($resultado), '0');
        return $resultado === '' ? '0' : $resultado;
    }

    /** Requer $a >= $b. */
    private static function subtrairInteiros(string $a, string $b): string
    {
        $resultado = '';
        $emprestimo = 0;
        $i = strlen($a) - 1;
        $j = strlen($b) - 1;
        while ($i >= 0) {
            $d = (int) $a[$i] - $emprestimo - ($j >= 0 ? (int) $b[$j] : 0);
            if ($d < 0) {
                $d += 10;
                $emprestimo = 1;
            } else {
                $emprestimo = 0;
            }
            $resultado .= (string) $d;
            $i--;
            $j--;
        }
        $resultado = ltrim(strrev($resultado), '0');
        return $resultado === '' ? '0' : $resultado;
    }

    private static function multiplicarInteiros(string $a, string $b): string
    {
        if ($a === '0' || $b === '0') {
            return '0';
        }
        // Base 10^7: o produto de dois blocos cabe com folga em int de 64 bits.
        $base = 10000000;
        $blocosA = array_map('intval', array_reverse(str_split(str_pad($a, (int) ceil(strlen($a) / 7) * 7, '0', STR_PAD_LEFT), 7)));
        $blocosB = array_map('intval', array_reverse(str_split(str_pad($b, (int) ceil(strlen($b) / 7) * 7, '0', STR_PAD_LEFT), 7)));
        $produto = array_fill(0, count($blocosA) + count($blocosB), 0);
        foreach ($blocosA as $i => $x) {
            $vaiUm = 0;
            foreach ($blocosB as $j => $y) {
                $atual = $produto[$i + $j] + $x * $y + $vaiUm;
                $produto[$i + $j] = $atual % $base;
                $vaiUm = intdiv($atual, $base);
            }
            $k = $i + count($blocosB);
            while ($vaiUm > 0) {
                $atual = $produto[$k] + $vaiUm;
                $produto[$k] = $atual % $base;
                $vaiUm = intdiv($atual, $base);
                $k++;
            }
        }
        $texto = '';
        for ($k = count($produto) - 1; $k >= 0; $k--) {
            $texto .= str_pad((string) $produto[$k], 7, '0', STR_PAD_LEFT);
        }
        $texto = ltrim($texto, '0');
        return $texto === '' ? '0' : $texto;
    }

    /**
     * Divisão inteira longa.
     *
     * @return string[] [quociente, resto]
     */
    private static function dividirInteiros(string $dividendo, string $divisor): array
    {
        // Divisor pequeno: aritmética nativa.
        if (strlen($divisor) <= 15) {
            $d = (int) $divisor;
            $quociente = '';
            $resto = 0;
            $n = strlen($dividendo);
            for ($i = 0; $i < $n; $i++) {
                $resto = $resto * 10 + (int) $dividendo[$i];
                $quociente .= (string) intdiv($resto, $d);
                $resto %= $d;
            }
            $quociente = ltrim($quociente, '0');
            return [$quociente === '' ? '0' : $quociente, (string) $resto];
        }
        $quociente = '';
        $resto = '0';
        $n = strlen($dividendo);
        for ($i = 0; $i < $n; $i++) {
            $resto = ltrim($resto . $dividendo[$i], '0');
            if ($resto === '') {
                $resto = '0';
            }
            $digito = 0;
            while (self::compararInteiros($resto, $divisor) >= 0) {
                $resto = self::subtrairInteiros($resto, $divisor);
                $digito++;
            }
            $quociente .= (string) $digito;
        }
        $quociente = ltrim($quociente, '0');
        return [$quociente === '' ? '0' : $quociente, $resto];
    }
}
