<?php

// Gerado automaticamente por bin/gerar-dados.py - NÃO EDITAR.
// Tabela REGIME_APURACAO_SIMPLES_NACIONAL: 5 registro(s).

return [
    1 => ['RASN_ID' => 1, 'RASN_CD' => 'SN_PLENO', 'RASN_DESCRICAO' => 'Simples Nacional', 'RASN_IN_CALCULA_TRIBUTOS' => 1, 'RASN_IN_GERA_IBS' => 1, 'RASN_DESTINO_DEVIDO' => 'DEVIDO', 'RASN_DESTINO_PENDENTE_SUSPENSO' => 'PENDENTE_SUSPENSO', 'RASN_INICIO_VIGENCIA' => '2027-01-01', 'RASN_FIM_VIGENCIA' => null],
    2 => ['RASN_ID' => 2, 'RASN_CD' => 'SN_SUBLIMITE', 'RASN_DESCRICAO' => 'Simples Nacional - excesso de sublimite de receita bruta (IBS declarado pelo emitente no gIBSCBS, fora do evento)', 'RASN_IN_CALCULA_TRIBUTOS' => 1, 'RASN_IN_GERA_IBS' => 0, 'RASN_DESTINO_DEVIDO' => 'DEVIDO', 'RASN_DESTINO_PENDENTE_SUSPENSO' => 'PENDENTE_SUSPENSO', 'RASN_INICIO_VIGENCIA' => '2027-01-01', 'RASN_FIM_VIGENCIA' => null],
    3 => ['RASN_ID' => 3, 'RASN_CD' => 'PENDENTE', 'RASN_DESCRICAO' => 'Regime Normal com opção pelo Simples Nacional pendente (valores integralmente pendentes/suspensos; exportação indireta resulta em tudo zero - literal nas fórmulas P32/P33 da NT)', 'RASN_IN_CALCULA_TRIBUTOS' => 1, 'RASN_IN_GERA_IBS' => 1, 'RASN_DESTINO_DEVIDO' => 'PENDENTE_SUSPENSO', 'RASN_DESTINO_PENDENTE_SUSPENSO' => 'ZERO', 'RASN_INICIO_VIGENCIA' => '2027-01-01', 'RASN_FIM_VIGENCIA' => null],
    4 => ['RASN_ID' => 4, 'RASN_CD' => 'PENDENTE_SUBLIMITE', 'RASN_DESCRICAO' => 'Opção pelo Simples Nacional pendente, só a CBS pelo Simples (hipótese: CBS integralmente pendente/suspensa; IBS fora do evento)', 'RASN_IN_CALCULA_TRIBUTOS' => 1, 'RASN_IN_GERA_IBS' => 0, 'RASN_DESTINO_DEVIDO' => 'PENDENTE_SUSPENSO', 'RASN_DESTINO_PENDENTE_SUSPENSO' => 'ZERO', 'RASN_INICIO_VIGENCIA' => '2027-01-01', 'RASN_FIM_VIGENCIA' => null],
    5 => ['RASN_ID' => 5, 'RASN_CD' => 'SOMENTE_RECEITA', 'RASN_DESCRICAO' => 'Regime regular do IBS e da CBS: só a receita bruta, sem cálculo de tributos', 'RASN_IN_CALCULA_TRIBUTOS' => 0, 'RASN_IN_GERA_IBS' => null, 'RASN_DESTINO_DEVIDO' => null, 'RASN_DESTINO_PENDENTE_SUSPENSO' => null, 'RASN_INICIO_VIGENCIA' => '2027-01-01', 'RASN_FIM_VIGENCIA' => null],
];
