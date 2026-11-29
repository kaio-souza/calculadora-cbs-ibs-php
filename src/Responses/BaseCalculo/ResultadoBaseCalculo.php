<?php

namespace CalculadoraCbsIbs\Responses\BaseCalculo;

use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado das bases de cálculo: baseRG (CBS/IBS regime geral), baseIS
 * (Imposto Seletivo) e baseSN (Simples Nacional), com avisos e erros
 * não impeditivos (componentes ignorados por vigência, ajustes inválidos...).
 */
final class ResultadoBaseCalculo extends Serializavel
{
    /** @var Decimal|null */
    private $baseRG;
    /** @var Decimal|null */
    private $baseIS;
    /** @var Decimal|null */
    private $baseSN;
    /** @var string[] */
    private $avisos;
    /** @var array[] [['codigo' => ..., 'mensagem' => ...]] */
    private $erros;

    public function __construct(?Decimal $baseRG, ?Decimal $baseIS, ?Decimal $baseSN, array $avisos = [], array $erros = [])
    {
        $this->baseRG = $baseRG;
        $this->baseIS = $baseIS;
        $this->baseSN = $baseSN;
        $this->avisos = $avisos;
        $this->erros = $erros;
    }

    /** Base de CBS/IBS (regime geral). @return Decimal|null */
    public function getBaseRG()
    {
        return $this->baseRG;
    }

    /** Base do Imposto Seletivo. @return Decimal|null */
    public function getBaseIS()
    {
        return $this->baseIS;
    }

    /** Base do Simples Nacional. @return Decimal|null */
    public function getBaseSN()
    {
        return $this->baseSN;
    }

    /** @return string[] */
    public function getAvisos(): array
    {
        return $this->avisos;
    }

    /** @return array[] */
    public function getErros(): array
    {
        return $this->erros;
    }

    public function toArray(): array
    {
        return self::semNulos([
            'baseRG' => self::moeda($this->baseRG),
            'baseIS' => self::moeda($this->baseIS),
            'baseSN' => self::moeda($this->baseSN),
            'avisos' => $this->avisos,
            'erros' => $this->erros,
        ]);
    }
}
