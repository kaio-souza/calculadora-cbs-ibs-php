<?php

namespace CalculadoraCbsIbs\Enums;

/**
 * Código de Regime Tributário (CRT) e regime IBS/CBS aceitos no cálculo do
 * Simples Nacional (vocabulário CRT da tabela ENQUADRAMENTO_REGIME_SIMPLES_NACIONAL).
 */
final class RegimeSimplesNacional
{
    /** Simples Nacional */
    const CRT_SIMPLES = 1;
    /** Simples Nacional - excesso de sublimite de receita bruta */
    const CRT_SIMPLES_EXCESSO_SUBLIMITE = 2;
    /** Regime normal (opção pelo Simples pendente, com tpRegimeIBSCBS = 2) */
    const CRT_REGIME_NORMAL = 3;
    /** MEI - fora do escopo do cálculo oficial */
    const CRT_MEI = 4;

    /** Regime regular do IBS/CBS (somente receita, sem cálculo) */
    const TP_REGIME_REGULAR = 1;
    /** Regime do Simples Nacional para IBS/CBS */
    const TP_REGIME_SIMPLES = 2;

    private function __construct()
    {
    }
}
