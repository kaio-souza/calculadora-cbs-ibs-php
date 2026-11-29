<?php

namespace CalculadoraCbsIbs\Requests\Pedagio;

use DateTimeImmutable;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Operação de pedágio (POST /calculadora/pedagio): o valor é rateado entre os
 * trechos (municípios) proporcionalmente à extensão de cada um.
 *
 *   $op = new OperacaoPedagio('2026-10-20T10:00:00-03:00', 3550308, 'SP', '000', '000001', '200.00');
 *   $op->addTrecho(1, 3550308, 'SP', '10')->addTrecho(2, 3509502, 'SP', '13');
 */
final class OperacaoPedagio
{
    /** @var DateTimeImmutable */
    private $dataHoraEmissao;
    /** @var int */
    private $municipioOrigem;
    /** @var string */
    private $ufOrigem;
    /** @var string */
    private $cst;
    /** @var string */
    private $cClassTrib;
    /** @var Decimal */
    private $baseCalculo;
    /** @var array[] [numero, municipio, uf, extensao Decimal] */
    private $trechos = [];

    public function __construct($dataHoraEmissao, int $municipioOrigem, string $ufOrigem, string $cst, string $cClassTrib, $baseCalculo)
    {
        $this->dataHoraEmissao = Validador::data($dataHoraEmissao, 'dataHoraEmissao');
        $this->municipioOrigem = $municipioOrigem;
        $this->ufOrigem = self::uf($ufOrigem, 'ufMunicipioOrigem');
        $this->cst = Validador::codigo($cst, 'cst', 3);
        $this->cClassTrib = Validador::codigo($cClassTrib, 'cClassTrib', 6);
        $this->baseCalculo = Validador::decimal($baseCalculo, 'baseCalculo', true, 13, 2);
    }

    /** @param Decimal|string|int|float $extensao */
    public function addTrecho(int $numero, int $municipio, string $uf, $extensao): self
    {
        if ($numero < 1) {
            throw new ValidacaoException('O número do trecho deve ser maior que zero.', 'VAL-005', 'trechos.numero');
        }
        foreach ($this->trechos as $t) {
            if ($t[0] === $numero) {
                throw new ValidacaoException("Número de trecho duplicado: {$numero}", 'REG-024', 'trechos');
            }
        }
        $this->trechos[] = [$numero, $municipio, self::uf($uf, 'trechos.uf'), Validador::decimal($extensao, 'trechos.extensao', true)];
        return $this;
    }

    private static function uf(string $uf, string $campo): string
    {
        if (!preg_match('/^[A-Za-z]{2}$/', trim($uf))) {
            throw new ValidacaoException("UF inválida: '{$uf}'.", 'VAL-004', $campo);
        }
        return strtoupper(trim($uf));
    }

    public function getDataHoraEmissao(): DateTimeImmutable { return $this->dataHoraEmissao; }
    public function getData(): string { return $this->dataHoraEmissao->format('Y-m-d'); }
    public function getMunicipioOrigem(): int { return $this->municipioOrigem; }
    public function getUfOrigem(): string { return $this->ufOrigem; }
    public function getCst(): string { return $this->cst; }
    public function getCClassTrib(): string { return $this->cClassTrib; }
    public function getBaseCalculo(): Decimal { return $this->baseCalculo; }
    /** @return array[] */
    public function getTrechos(): array { return $this->trechos; }

    public function getExtensaoTotal(): Decimal
    {
        $total = Decimal::zero();
        foreach ($this->trechos as $t) {
            $total = $total->add($t[3]);
        }
        return $total;
    }

    public static function fromArray(array $d): self
    {
        $op = new self(
            isset($d['dataHoraEmissao']) ? $d['dataHoraEmissao'] : null,
            (int) (isset($d['codigoMunicipioOrigem']) ? $d['codigoMunicipioOrigem'] : 0),
            (string) (isset($d['ufMunicipioOrigem']) ? $d['ufMunicipioOrigem'] : ''),
            (string) (isset($d['cst']) ? $d['cst'] : ''),
            (string) (isset($d['cClassTrib']) ? $d['cClassTrib'] : ''),
            isset($d['baseCalculo']) ? $d['baseCalculo'] : null
        );
        foreach (isset($d['trechos']) ? $d['trechos'] : [] as $t) {
            $op->addTrecho((int) $t['numero'], (int) $t['municipio'], (string) $t['uf'], $t['extensao']);
        }
        return $op;
    }
}
