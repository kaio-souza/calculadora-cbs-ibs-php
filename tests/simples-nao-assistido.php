<?php

/**
 * Porte de SimplesNacionalNaoAssistidoControllerTest (calculadora-rtc-simples-nacional).
 * Incluído por tests/run.php (usa $calc, igual(), verificar()).
 */

use CalculadoraCbsIbs\Exceptions\CalculadoraException;

function sn_par($cbs, $ibs)
{
    return array_filter(['pCBSSN' => $cbs, 'pIBSSN' => $ibs], function ($v) {
        return $v !== null;
    });
}

function sn_anexoComIss($cbs, $ibs, $sem)
{
    $a = sn_par($cbs, $ibs);
    if ($sem !== null) {
        $a['semRedistribuicaoISS'] = $sem;
    }
    return $a;
}

/** Linha padrão dos testes oficiais (fixture 5YPK4YVG em 202703). */
function sn_linha()
{
    return [
        'fatorR' => true, 'impedimentoSublimite' => false,
        'anexoI' => sn_par('1.1612', '0.0129'),
        'anexoII' => sn_par('1.1184', '0.0121'),
        'anexoIII' => sn_anexoComIss('2.2154', '0.0257', sn_par('1.99', '0.0231')),
        'anexoIV' => sn_anexoComIss('2.0119', '0.022', sn_par('1.85', '0.0202')),
        'anexoV' => sn_anexoComIss('3.2534', '0.0363', null),
    ];
}

function sn_item(array $campos = [])
{
    return array_merge(['numero' => 1, 'cClassTrib' => '000001', 'baseCalculo' => '10000.00'], $campos);
}

function sn_nfse($op, $regAp, $regApTrib, $aliquotas, $item)
{
    return array_filter(['id' => 'op-1', 'versao' => '3.0.0', 'data' => '2027-03-15', 'tpDoc' => '91',
        'opSimpNac' => $op, 'regApIBSCBSSN' => $regAp, 'regApTribSN' => $regApTrib, 'aliquotasEfetivas' => $aliquotas,
    ], function ($v) {
        return $v !== null;
    }) + ['itens' => [$item]];
}

function sn_crt($tpDoc, $crt, $tpRegime, $aliquotas, array $itens)
{
    return array_filter(['id' => 'op-1', 'versao' => '3.0.0', 'data' => '2027-03-15', 'tpDoc' => $tpDoc,
        'CRT' => $crt, 'tpRegimeIBSCBS' => $tpRegime, 'aliquotasEfetivas' => $aliquotas,
    ], function ($v) {
        return $v !== null;
    }) + ['itens' => $itens];
}

function sn_itemCrt($numero, $cAtivSN, $cClassTrib, $base)
{
    return array_filter(['numero' => $numero, 'cAtivSN' => $cAtivSN, 'cClassTrib' => $cClassTrib, 'baseCalculo' => $base, 'valorImpostoSeletivo' => '0.00'], function ($v) {
        return $v !== null;
    });
}

/** Resposta como array; erros globais em ['errors' => [code...]]. */
function sn_enviar(array $operacao)
{
    global $calc;
    try {
        return $calc->calcularSimplesNacionalNaoAssistidoDeArray($operacao)->toArray();
    } catch (CalculadoraException $e) {
        return ['errors' => [$e->toArray()]];
    }
}

function sn_padrao($cAtivSN, array $iss = [])
{
    return sn_enviar(sn_nfse('3', '1', '1', sn_linha(), sn_item(['cAtivSN' => $cAtivSN] + $iss)));
}

function sn_v(array $r, string $caminho)
{
    foreach (explode('/', trim($caminho, '/')) as $p) {
        if (!is_array($r) || !array_key_exists($p, $r)) {
            return null;
        }
        $r = $r[$p];
    }
    return $r;
}

// Tabela 3.2 (CRT)
foreach ([['1', null, 'SN_PLENO'], ['2', null, 'SN_SUBLIMITE'], ['1', '1', 'SOMENTE_RECEITA'], ['2', '1', 'SOMENTE_RECEITA'], ['3', '2', 'PENDENTE']] as $c) {
    $r = sn_enviar(sn_crt('55', $c[0], $c[1], sn_linha(), [sn_itemCrt(1, '01', '000001', '1000.00')]));
    igual(sn_v($r, 'oper/regimeApuracao'), $c[2], "NA 3.2 CRT {$c[0]}/{$c[1]}");
}
foreach ([['1', '2', 'VSN-018'], ['2', '2', 'VSN-018'], ['3', null, 'VSN-019'], ['3', '1', 'VSN-018'], ['4', null, 'VSN-019'], ['4', '1', 'VSN-018'], ['4', '2', 'VSN-018'], [null, null, 'VSN-016'], ['5', null, 'VSN-016'], ['1', '3', 'VSN-017']] as $c) {
    $r = sn_enviar(sn_crt('55', $c[0], $c[1], sn_linha(), [sn_itemCrt(1, '01', '000001', '1000.00')]));
    igual(sn_v($r, 'errors/0/code'), $c[2], "NA 3.2 erro CRT {$c[0]}/{$c[1]}");
}
$r = sn_enviar(sn_crt('55', '4', null, sn_linha(), [sn_itemCrt(1, '01', '000001', '1000.00')]));
igual(sn_v($r, 'errors/0/pointer'), '#/CRT', 'NA CRT 4 ponteiro');

// Tabela 3.3 (NFS-e)
foreach ([['3', '1', 'SN_PLENO'], ['3', '2', 'SN_SUBLIMITE'], ['3', '3', 'SOMENTE_RECEITA'], ['4', '1', 'PENDENTE'], ['4', '2', 'PENDENTE_SUBLIMITE'], ['4', '3', 'SOMENTE_RECEITA']] as $c) {
    $r = sn_enviar(sn_nfse($c[0], $c[1], '1', sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
    igual(sn_v($r, 'oper/regimeApuracao'), $c[2], "NA 3.3 opSimpNac {$c[0]}/{$c[1]}");
    igual(sn_v($r, 'oper/opSimpNac'), $c[0], "NA 3.3 oper/opSimpNac {$c[0]}");
}
foreach ([['1', null, null, 'VSN-019'], ['2', null, null, 'VSN-019'], ['1', '1', null, 'VSN-031'], ['2', '2', null, 'VSN-031'], ['1', '3', null, 'VSN-031'], ['3', null, '1', 'VSN-031'], ['4', null, '1', 'VSN-031'], ['3', '4', '1', 'VSN-031'], ['3', '1', null, 'VSN-032'], ['4', '1', null, 'VSN-032'], ['1', null, '1', 'VSN-032'], ['3', '1', '4', 'VSN-032'], [null, '1', '1', 'VSN-030'], ['5', '1', '1', 'VSN-030']] as $c) {
    $r = sn_enviar(sn_nfse($c[0], $c[1], $c[2], sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
    igual(sn_v($r, 'errors/0/code'), $c[3], "NA 3.3 erro {$c[0]}/{$c[1]}/{$c[2]}");
}

// VSN-033
$op = sn_nfse('3', '1', '1', sn_linha(), sn_item(['cAtivSN' => '07']));
$op['CRT'] = '1';
$r = sn_enviar($op);
igual(sn_v($r, 'errors/0/code'), 'VSN-033', 'NA VSN-033 CRT na NFS-e');
igual(sn_v($r, 'errors/0/pointer'), '#/CRT', 'NA VSN-033 ponteiro');
$op = sn_crt('55', '1', null, sn_linha(), [sn_itemCrt(1, '01', '000001', '100.00')]);
$op['opSimpNac'] = '3';
igual(sn_v(sn_enviar($op), 'errors/0/code'), 'VSN-033', 'NA VSN-033 opSimpNac na NF-e');

// Somente receita
$r = sn_enviar(sn_crt('55', '1', '1', null, [sn_itemCrt(1, null, '000001', '1000.00'), sn_itemCrt(2, '01', '410001', '500.00')]));
igual(sn_v($r, 'oper/regimeApuracao'), 'SOMENTE_RECEITA', 'NA somente receita regime');
verificar(!isset($r['resolucaoAliquotas']), 'NA somente receita sem resolução');
igual(sn_v($r, 'objetos/0/estadoItem'), 'NAO_CALCULADO', 'NA somente receita item 1');
igual(sn_v($r, 'objetos/0/tribCalc/vRBSNitem'), '1000.00', 'NA somente receita vRBSNitem');
verificar(sn_v($r, 'objetos/0/tribCalc/vBC') === null, 'NA somente receita sem vBC');
igual(sn_v($r, 'objetos/1/tribCalc/vRBSNitem'), '0.00', 'NA somente receita item 2');
igual(sn_v($r, 'total/vRBSNtot'), '1000.00', 'NA somente receita total');
verificar(sn_v($r, 'total/vCBSSNtot') === null, 'NA somente receita sem vCBSSNtot');
$r = sn_enviar(sn_nfse('4', '3', '1', null, sn_item(['cAtivSN' => '07'])));
igual(sn_v($r, 'objetos/0/tribCalc/vRBSNitem'), '10000.00', 'NA somente receita NFS-e');

// VSN-039 / VSN-040
$r = sn_enviar(sn_nfse('3', '1', '1', null, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'errors/0/code'), 'VSN-039', 'NA VSN-039');
igual(sn_v($r, 'errors/0/pointer'), '#/aliquotasEfetivas', 'NA VSN-039 ponteiro');
$semFatorR = sn_linha();
unset($semFatorR['fatorR']);
$r = sn_enviar(sn_nfse('3', '1', '1', $semFatorR, sn_item(['cAtivSN' => '09', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'objetos/0/erros/0/code'), 'VSN-040', 'NA VSN-040');
igual(sn_v($r, 'objetos/0/erros/0/pointer'), '#/aliquotasEfetivas/fatorR', 'NA VSN-040 ponteiro');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/motivo'), 'FATOR_R_AUSENTE', 'NA FATOR_R_AUSENTE');
$r = sn_enviar(sn_nfse('3', '1', '1', $semFatorR, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'objetos/0/estadoItem'), 'CALCULADO', 'NA sem fatorR com atividade 07');

// Linha parcial / inválida
$r = sn_enviar(sn_nfse('3', '1', '1', ['fatorR' => false, 'anexoIII' => sn_anexoComIss('2.2154', '0.0257', sn_par('1.99', '0.0231'))], sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'objetos/0/estadoItem'), 'CALCULADO', 'NA linha só com anexo III');
$inv = sn_linha();
$inv['anexoV'] = sn_anexoComIss('3,25', '-0.03', null);
$r = sn_enviar(sn_nfse('3', '1', '1', $inv, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'errors/0/code'), 'VSN-005', 'NA alíquota inválida VSN-005');
igual(sn_v($r, 'errors/0/pointer'), '#/aliquotasEfetivas/anexoV/pCBSSN', 'NA alíquota inválida ponteiro');

// VSN-004/006 com ponteiro na linha
$semCbs = sn_linha();
$semCbs['anexoIII'] = sn_anexoComIss('2.2154', '0.0257', sn_par(null, '0.0231'));
$r = sn_enviar(sn_nfse('3', '1', '1', $semCbs, sn_item(['cAtivSN' => '07', 'tribISSQN' => '2'])));
igual(sn_v($r, 'objetos/0/erros/0/code'), 'VSN-004', 'NA VSN-004');
igual(sn_v($r, 'objetos/0/erros/0/pointer'), '#/aliquotasEfetivas/anexoIII/semRedistribuicaoISS/pCBSSN', 'NA VSN-004 ponteiro');
$semIbs = sn_linha();
$semIbs['anexoIII'] = sn_anexoComIss('2.2154', null, sn_par('1.99', '0.0231'));
$r = sn_enviar(sn_nfse('3', '1', '1', $semIbs, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'objetos/0/erros/0/code'), 'VSN-006', 'NA VSN-006');
igual(sn_v($r, 'objetos/0/erros/0/pointer'), '#/aliquotasEfetivas/anexoIII/pIBSSN', 'NA VSN-006 ponteiro');
$r = sn_enviar(sn_nfse('3', '2', '1', $semIbs, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'objetos/0/estadoItem'), 'CALCULADO', 'NA sublimite não exige pIBSSN');

// Regras de escolha do par
$r = sn_padrao('01');
igual(sn_v($r, 'objetos/0/estadoItem'), 'NAO_CALCULADO', 'NA regra 1 estado');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'DOCUMENTO', 'NA regra 1 DOCUMENTO');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/motivo'), 'ATIVIDADE_INADMISSIVEL_NO_DOCUMENTO', 'NA regra 1 motivo');
$r = sn_enviar(sn_nfse('3', '1', '1', sn_linha(), sn_item(['cAtivSN' => '90', 'cClassTrib' => '200019'])));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/tipoAliquota'), 'SEM_ALIQUOTA', 'NA regra 2 tipo');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ATIVIDADE_NAO_TRIBUTADA', 'NA regra 2 regra');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '0', 'NA regra 2 pCBSSN');
igual(sn_v($r, 'objetos/0/estadoItem'), 'CALCULADO', 'NA regra 2 estado');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '0.00', 'NA regra 2 vCBSSN');
$r = sn_enviar(sn_crt('55', '1', null, sn_linha(), [sn_itemCrt(1, '90', '410001', '100.00')]));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/tipoAliquota'), 'SEM_ALIQUOTA', 'NA regra 2 NF-e');
$r = sn_enviar(sn_crt('55', '1', null, sn_linha(), [sn_itemCrt(1, '01', '000001', '1000.00'), sn_itemCrt(2, '03', '000001', '500.00')]));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/tipoAliquota'), 'PAR_UNICO', 'NA regra 3 tipo');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ANEXO_SEM_ISS', 'NA regra 3 regra');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/anexoAplicado'), 'I', 'NA regra 3 anexo');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '1.1612', 'NA regra 3 pCBSSN');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '11.61', 'NA regra 3 vCBSSN');
igual(sn_v($r, 'objetos/0/tribCalc/vIBSSN'), '0.13', 'NA regra 3 vIBSSN');
igual(sn_v($r, 'resolucaoAliquotas/itens/1/anexoAplicado'), 'II', 'NA regra 3 anexo II');
foreach ([['1', '2'], ['1', '3'], ['2', '2']] as $c) {
    $r = sn_enviar(sn_nfse('3', $c[0], $c[1], sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
    igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISS_FORA_DO_SIMPLES', "NA regra 4 {$c[0]}/{$c[1]}");
    igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '1.99', "NA regra 4 pCBSSN {$c[0]}/{$c[1]}");
    igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '199.00', "NA regra 4 vCBSSN {$c[0]}/{$c[1]}");
}
$imp = sn_linha();
$imp['impedimentoSublimite'] = true;
$r = sn_enviar(sn_nfse('3', '2', '2', $imp, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISS_FORA_DO_SIMPLES', 'NA regra 4 impedimento');
verificar(sn_v($r, 'resolucaoAliquotas/indSublimite') === true, 'NA indSublimite');
verificar(sn_v($r, 'resolucaoAliquotas/avisos') === [], 'NA sem avisos quando coerente');
$r = sn_enviar(sn_crt('57', '2', null, sn_linha(), [sn_itemCrt(1, '05', '000001', '1000.00')]));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISS_FORA_DO_SIMPLES', 'NA regra 4 CT-e CRT 2');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '19.90', 'NA regra 4 CT-e vCBSSN');
verificar(sn_v($r, 'objetos/0/tribCalc/vIBSSN') === null, 'NA regra 4 CT-e sem IBS');
$r = sn_padrao('11');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ATIVIDADE_SEM_ISS', 'NA regra 5 NFS-e');
$r = sn_enviar(sn_crt('62', '1', null, sn_linha(), [sn_itemCrt(1, '06', '000001', '1000.00')]));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ATIVIDADE_SEM_ISS', 'NA regra 5 NFCom');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '1.99', 'NA regra 5 NFCom pCBSSN');
foreach (['2', '3', '4'] as $t) {
    $r = sn_padrao('14', ['tribISSQN' => $t]);
    igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISS_NAO_INCIDE', "NA regra 6 tribISSQN {$t}");
    igual(sn_v($r, 'resolucaoAliquotas/itens/0/anexoAplicado'), 'IV', "NA regra 6 anexo {$t}");
    igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '1.85', "NA regra 6 pCBSSN {$t}");
}
$r = sn_padrao('12', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'tpBM' => '1']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISENCAO_MUNICIPAL', 'NA regra 7');
foreach (['2', '3'] as $t) {
    $r = sn_padrao('07', ['tribISSQN' => '1', 'tpRetISSQN' => $t]);
    igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISS_RETIDO', "NA regra 8 tpRet {$t}");
}
$r = sn_padrao('13', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'tpBM' => '2']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'PADRAO', 'NA regra 9');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/tipoAliquota'), 'COM_REDISTRIBUICAO', 'NA regra 9 tipo');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '2.0119', 'NA regra 9 pCBSSN');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/motivo'), 'RESOLVIDA', 'NA regra 9 motivo');

// Par sem ausente, fator R, avisos de ISS
$l = sn_linha();
$l['fatorR'] = false;
$r = sn_enviar(sn_nfse('3', '1', '1', $l, sn_item(['cAtivSN' => '09', 'tribISSQN' => '2'])));
igual(sn_v($r, 'resolucaoAliquotas/itens/0/anexoAplicado'), 'V', 'NA par sem ausente anexo V');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '3.2534', 'NA par sem ausente pCBSSN');
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/itens/0/avisos/0'), 'Par sem redistribuição do ISS ausente') !== false, 'NA aviso par sem ausente');
$r = sn_padrao('09', ['tribISSQN' => '1', 'tpRetISSQN' => '1']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/anexoAplicado'), 'III', 'NA fator R => anexo III');
$it = sn_itemCrt(1, '01', '000001', '1000.00') + ['tribISSQN' => '2', 'tpRetISSQN' => '2'];
$r = sn_enviar(sn_crt('55', '1', null, sn_linha(), [$it]));
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/itens/0/avisos/0'), 'tribISSQN, tpRetISSQN') !== false, 'NA campos ISS desconsiderados na NF-e');
igual(sn_v(sn_padrao('07'), 'objetos/0/erros/0/code'), 'VSN-036', 'NA VSN-036');
igual(sn_v(sn_padrao('07'), 'objetos/0/erros/0/pointer'), '#/itens/0/tribISSQN', 'NA VSN-036 ponteiro');
igual(sn_v(sn_padrao('07', ['tribISSQN' => '1']), 'objetos/0/erros/0/code'), 'VSN-037', 'NA VSN-037');
igual(sn_v(sn_padrao('12', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'tpBM' => '7']), 'objetos/0/erros/0/code'), 'VSN-038', 'NA VSN-038');
$r = sn_padrao('07', ['tribISSQN' => '2', 'tpRetISSQN' => '2']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISS_NAO_INCIDE', 'NA E0580 regra');
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/itens/0/avisos/0'), 'E0580') !== false, 'NA aviso E0580');
$r = sn_padrao('07', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'tpBM' => '1']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'PADRAO', 'NA E0536 regra');
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/itens/0/avisos/0'), 'E0536') !== false, 'NA aviso E0536');
$r = sn_padrao('12', ['tribISSQN' => '1', 'tpRetISSQN' => '2', 'tpBM' => '1']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/regraAliquota'), 'ISENCAO_MUNICIPAL', 'NA E0594 regra');
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/itens/0/avisos/0'), 'E0594') !== false, 'NA aviso E0594');

// Documento NFS-e: 1 item, sem IS, alíquota com 2 casas
$op = sn_nfse('3', '1', '1', sn_linha(), sn_item(['cAtivSN' => '07']));
$op['itens'] = [sn_item(['cAtivSN' => '07']), sn_item(['numero' => 2, 'cAtivSN' => '07'])];
igual(sn_v(sn_enviar($op), 'errors/0/code'), 'VSN-034', 'NA VSN-034');
$r = sn_padrao('07', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'valorImpostoSeletivo' => '5.00']);
igual(sn_v($r, 'objetos/0/erros/0/code'), 'VSN-035', 'NA VSN-035');
$r = sn_padrao('07', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'valorImpostoSeletivo' => '0.00']);
igual(sn_v($r, 'objetos/0/estadoItem'), 'CALCULADO', 'NA IS zero na NFS-e');
verificar(sn_v($r, 'objetos/0/tribCalc/IS') === null && sn_v($r, 'total/totalIs') === null, 'NA sem grupo IS');
$r = sn_padrao('07', ['tribISSQN' => '1', 'tpRetISSQN' => '1']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '2.2154', 'NA NFS-e resolução integral');
igual(sn_v($r, 'objetos/0/tribCalc/pCBSSN'), '2.22', 'NA NFS-e pCBSSN 2 casas');
igual(sn_v($r, 'objetos/0/tribCalc/pIBSSN'), '0.03', 'NA NFS-e pIBSSN 2 casas');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '222.00', 'NA NFS-e vCBSSN');
igual(sn_v($r, 'objetos/0/tribCalc/vIBSSN'), '3.00', 'NA NFS-e vIBSSN');
igual(sn_v($r, 'objetos/0/tribCalc/totalItem'), '225.00', 'NA NFS-e totalItem');
verificar(strpos((string) sn_v($r, 'objetos/0/tribCalc/memoriaCalculo/cbs'), '2,22%') !== false, 'NA NFS-e memória 2,22%');
$op = sn_nfse('3', '1', '1', sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1']));
$op['tpEnteGov'] = '1';
$r = sn_enviar($op);
igual(sn_v($r, 'objetos/0/tribCalc/pCBSSN'), '2.24', 'NA NFS-e compra gov. União');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '224.00', 'NA NFS-e compra gov. vCBSSN');
igual(sn_v($r, 'objetos/0/tribCalc/vIBSSN'), '0.00', 'NA NFS-e compra gov. vIBSSN');
$l = sn_linha();
$l['anexoI'] = sn_par('1.16123456789', '0.0129');
$r = sn_enviar(sn_crt('55', '1', null, $l, [sn_itemCrt(1, '01', '000001', '10000.00')]));
igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '116.12', 'NA CRT precisão integral vCBSSN');
igual(sn_v($r, 'objetos/0/tribCalc/pCBSSN'), '1.1612', 'NA CRT pCBSSN publicado');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/pCBSSN'), '1.16123456789', 'NA CRT pCBSSN integral na resolução');

// tpRBSN e regimes pendentes
foreach ([['200019', '0', '0.00'], ['410008', '2', '10000.00'], ['200001', '3', '10000.00']] as $c) {
    $r = sn_padrao('07', ['tribISSQN' => '1', 'tpRetISSQN' => '1', 'cClassTrib' => $c[0]]);
    igual(sn_v($r, 'objetos/0/tribCalc/tpRBSN'), $c[1], "NA tpRBSN {$c[0]}");
    igual(sn_v($r, 'objetos/0/tribCalc/vRBSNitem'), $c[2], "NA vRBSNitem {$c[0]}");
    igual(sn_v($r, 'objetos/0/tribCalc/vCBSSN'), '0.00', "NA vCBSSN zero {$c[0]}");
}
$r = sn_enviar(sn_crt('55', '1', null, sn_linha(), [sn_itemCrt(1, '01', '550001', '1000.00')]));
igual(sn_v($r, 'objetos/0/tribCalc/tpRBSN'), '4', 'NA tpRBSN 4');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSPendSusp'), '11.61', 'NA tpRBSN 4 pendente/suspenso');
$r = sn_enviar(sn_nfse('4', '1', '1', sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'objetos/0/tribCalc/vCBSPendSusp'), '222.00', 'NA PENDENTE vCBSPendSusp');
igual(sn_v($r, 'objetos/0/tribCalc/vIBSPendSusp'), '3.00', 'NA PENDENTE vIBSPendSusp');
igual(sn_v($r, 'objetos/0/tribCalc/totalItem'), '0.00', 'NA PENDENTE totalItem');
$r = sn_enviar(sn_nfse('4', '2', '2', sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(sn_v($r, 'oper/regimeApuracao'), 'PENDENTE_SUBLIMITE', 'NA PENDENTE_SUBLIMITE');
verificar(sn_v($r, 'objetos/0/tribCalc/pIBSSN') === null, 'NA PENDENTE_SUBLIMITE sem IBS');
igual(sn_v($r, 'objetos/0/tribCalc/vCBSPendSusp'), '199.00', 'NA PENDENTE_SUBLIMITE vCBSPendSusp');

// Avisos e saída
$r = sn_enviar(sn_nfse('3', '2', '1', sn_linha(), sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
igual(count((array) sn_v($r, 'resolucaoAliquotas/avisos')), 2, 'NA dois avisos');
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/avisos/0'), 'SN_SUBLIMITE') !== false, 'NA aviso SN_SUBLIMITE');
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/avisos/1'), 'incoerente') !== false, 'NA aviso incoerente');
$imp = sn_linha();
$imp['impedimentoSublimite'] = true;
$imp['anexoIII'] = sn_anexoComIss('2.2154', null, sn_par('1.99', null));
$r = sn_enviar(sn_nfse('3', '1', '1', $imp, sn_item(['cAtivSN' => '07', 'tribISSQN' => '1', 'tpRetISSQN' => '1'])));
verificar(strpos((string) sn_v($r, 'resolucaoAliquotas/avisos/0'), 'SN_PLENO') !== false, 'NA aviso SN_PLENO');
igual(sn_v($r, 'objetos/0/erros/0/code'), 'VSN-006', 'NA VSN-006 com impedimento');
$r = sn_padrao('7', ['tribISSQN' => '1', 'tpRetISSQN' => '1']);
igual(sn_v($r, 'resolucaoAliquotas/itens/0/cAtivSN'), '07', 'NA cAtivSN normalizado');
igual(implode(',', array_keys($r)), 'oper,resolucaoAliquotas,objetos,total', 'NA ordem dos blocos da resposta');
$r = sn_enviar(sn_crt('55', '1', null, sn_linha(), [sn_itemCrt(1, '01', '620001', '100.00')]));
igual(sn_v($r, 'objetos/0/estadoItem'), 'NAO_IMPLEMENTADO', 'NA item não implementado');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/motivo'), 'ITEM_NAO_IMPLEMENTADO', 'NA motivo ITEM_NAO_IMPLEMENTADO');
$r = sn_enviar(sn_crt('55', '1', null, sn_linha(), [sn_itemCrt(1, '77', '000001', '100.00')]));
igual(sn_v($r, 'objetos/0/estadoItem'), 'NAO_CALCULADO', 'NA cAtivSN desconhecido');
igual(sn_v($r, 'resolucaoAliquotas/itens/0/motivo'), 'ATIVIDADE_DESCONHECIDA', 'NA motivo ATIVIDADE_DESCONHECIDA');
for ($n = 30; $n <= 40; $n++) {
    verificar(\CalculadoraCbsIbs\Helpers\CatalogoErros::descrever("VSN-0{$n}") !== null, "Catálogo VSN-0{$n}");
}
