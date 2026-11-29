<?php

// Cenários dos testes oficiais de validação (validacoes/negocio e tpdoc).
// [arquivo, alterações no item 0 / na operação, código esperado ou 'OK'].
// Alterações: 'tpDoc', 'ncm', 'nbs', 'cst', 'cClassTrib', 'tr.cst', 'tr.cClassTrib'.

return [
    ['Teste_validacao_1_NcmNaoEncontradaException.json', [], 'REG-002'],
    ['Teste_validacao_2_NcmNaoVinculadaException.json', [], 'REG-011'],
    ['Teste_validacao_3_NbsNaoEncontradaException.json', [], 'REG-003'],
    ['Teste_validacao_4_NbsNaoVinculadaException.json', [], 'REG-012'],
    ['Teste_validacao_6_NcmNbsSimultaneasException.json', [], 'REG-001'],
    ['Teste_validacao_7_ClassificacaoTributariaNaoEncontradaException.json', [], 'REG-005'],
    ['Teste_validacao_8_ClassificacaoTributariaNaoVinculadaException.json', [], 'REG-006'],
    ['Teste_validacao_10_SituacaoTributariaNaoEncontradaException.json', [], 'REG-004'],
    ['Teste_validacao_12_IncompatibilidadeSuspensaoException.json', [], 'REG-010'],
    ['Teste_validacao_13_TributacaoRegularNaoInformadaException.json', [], 'REG-009'],
    ['Teste_validacao_15_ImpostoSeletivoNaoInformadoException.json', [], 'REG-013'],
    ['Teste_validacao_17_MunicipioNaoEncontradoException.json', [], 'REG-019'],
    ['Teste_validacao_18_UfNaoEncontradaException.json', [], 'REG-020'],
    ['Teste_validacao_19_MunicipioNaoPertencenteException.json', [], 'REG-018'],
    ['Teste_validacao_21_DataFatoGeradorNaoInformadaException.json', [], 'REG-021'],
    ['Teste_validacao_22_ErroFaltaImplementacaoException.json', [], 'CAL-007'],
    ['Teste_validacao_23_BaseCalculoNaoInformadaException.json', [], 'REG-025'],
    ['Teste_validacao_24_BaseCalculoInconsistenteException.json', [], 'REG-026'],
    ['Teste_validacao_25_BaseCalculoMenorBaseCalculoImpostoSeletivoException.json', [], 'REG-027'],
    ['Teste_validacao_26_TipoDfeNaoTratadoException.json', ['tpDoc' => 55], 'OK'],
    ['Teste_validacao_26_TipoDfeNaoTratadoException.json', ['tpDoc' => 77], 'REG-038'],
    ['Teste_validacao_26_TipoDfeNaoTratadoException.json', ['tpDoc' => 94], 'REG-038'],
    ['Teste_validacao_26_TipoDfeNaoTratadoException.json', ['tpDoc' => 96], 'REG-038'],
    // tpdoc_1: NF-e exige NCM do anexo
    ['tpdoc_nfe_200043.json', [], 'OK'],
    ['tpdoc_nfe_200043.json', ['ncm' => '24021000'], 'REG-011'],
    ['tpdoc_nfe_200043.json', ['ncm' => null, 'nbs' => '115012000'], 'REG-030'],
    ['tpdoc_nfe_200043.json', ['ncm' => null], 'REG-015'],
    // tpdoc_2: NFS-e mista
    ['tpdoc_nfse_200043.json', [], 'OK'],
    ['tpdoc_nfse_200043.json', ['nbs' => null, 'ncm' => '87100000'], 'OK'],
    ['tpdoc_nfse_200043.json', ['nbs' => null], 'REG-033'],
    ['tpdoc_nfse_200043.json', ['nbs' => '109052100'], 'REG-012'],
    // tpdoc_3: NFCom permissivo
    ['tpdoc_nfcom_200044.json', [], 'OK'],
    ['tpdoc_nfcom_200044.json', ['ncm' => '87100000'], 'OK'],
    ['tpdoc_nfcom_200044.json', ['ncm' => '24021000'], 'REG-011'],
    ['tpdoc_nfcom_200044.json', ['nbs' => '115012000'], 'OK'],
    ['tpdoc_nfcom_200044.json', ['nbs' => '109052100'], 'REG-012'],
    // tpdoc_4: classificação sem anexo
    ['tpdoc_sem_anexo_000001.json', [], 'OK'],
    ['tpdoc_sem_anexo_000001.json', ['ncm' => null], 'OK'],
    ['tpdoc_sem_anexo_000001.json', ['ncm' => null, 'nbs' => '109052100'], 'REG-030'],
    ['tpdoc_sem_anexo_000001.json', ['tpDoc' => 91, 'ncm' => null, 'nbs' => '109052100'], 'OK'],
    ['tpdoc_sem_anexo_000001.json', ['tpDoc' => null], 'OK'],
    ['tpdoc_sem_anexo_000001.json', ['tpDoc' => null, 'ncm' => null], 'OK'],
    ['tpdoc_sem_anexo_000001.json', ['tpDoc' => 99], 'REG-028'],
    // tpdoc_6: observabilidade (item 2 sem vínculo com NF-e)
    ['tpdoc_observabilidade_vinculo.json', [], 'REG-029'],
    // tpdoc_7: tributação regular
    ['tpdoc_tributacao_regular.json', [], 'OK'],
    ['tpdoc_tributacao_regular.json', ['tr.cClassTrib' => '200044'], 'REG-029'],
    ['tpdoc_tributacao_regular.json', ['ncm' => '24021000'], 'REG-011'],
    ['tpdoc_tributacao_regular.json', ['cst' => '000', 'cClassTrib' => '000001', 'ncm' => '24021000', 'tr.cst' => '200', 'tr.cClassTrib' => '200044'], 'REG-029'],
    // tpdoc_8: Imposto Seletivo por documento
    ['tpdoc_imposto_seletivo_2027.json', [], 'OK'],
    ['tpdoc_imposto_seletivo_2027.json', ['tpDoc' => 65], 'OK'],
    ['tpdoc_imposto_seletivo_2027.json', ['tpDoc' => 62], 'REG-032'],
    ['tpdoc_imposto_seletivo_superfluo_2026.json', [], 'REG-004'],
    ['tpdoc_imposto_seletivo_2027.json', ['tpDoc' => null], 'OK'],
    // tpdoc_10: NFS-e anexo IX
    ['tpdoc_nfse_515001.json', [], 'OK'],
    ['tpdoc_nfse_515001.json', ['nbs' => null, 'ncm' => '31010000'], 'REG-030'],
    ['tpdoc_nfse_515001.json', ['nbs' => null, 'ncm' => '31010000', 'cst' => '200', 'cClassTrib' => '200038'], 'REG-030'],
    ['tpdoc_nfse_515001.json', ['nbs' => null], 'REG-016'],
    ['tpdoc_nfse_515001.json', ['nbs' => '115012000'], 'REG-012'],
];
