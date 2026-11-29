<?php

/**
 * Suíte de testes sem dependências (roda em PHP >= 7.1): php tests/run.php
 *
 * Compara a biblioteca com as saídas esperadas dos testes oficiais dos
 * repositórios ReceitaFederal/calculadora-rtc-regime-regular e
 * calculadora-rtc-simples-nacional (copiadas em tests/fixtures).
 */

require __DIR__ . '/../vendor/autoload.php';

use CalculadoraCbsIbs\CalculadoraCbsIbs;
use CalculadoraCbsIbs\Enums\EstadoItem;
use CalculadoraCbsIbs\Enums\RegimeSimplesNacional;
use CalculadoraCbsIbs\Enums\TipoEnteGovernamental;
use CalculadoraCbsIbs\Exceptions\CalculadoraException;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\AvaliadorExpressao;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Requests\RegimeRegular\AliquotasNominais;
use CalculadoraCbsIbs\Requests\RegimeRegular\Item;
use CalculadoraCbsIbs\Requests\RegimeRegular\Operacao;
use CalculadoraCbsIbs\Requests\SimplesNacional\ItemSimples;
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimples;

$ok = 0;
$falhas = [];

function verificar($condicao, $descricao)
{
    global $ok, $falhas;
    if ($condicao) {
        $ok++;
    } else {
        $falhas[] = $descricao;
    }
}

function igual($obtido, $esperado, $descricao)
{
    $iguais = $obtido !== null && is_numeric((string) $obtido) && is_numeric((string) $esperado)
        ? Decimal::of((string) $obtido)->equals((string) $esperado)
        : (string) $obtido === (string) $esperado;
    verificar($iguais, $descricao . ' (esperado ' . var_export($esperado, true) . ', obtido ' . var_export($obtido, true) . ')');
}

function achatar(array $dados, $prefixo = '')
{
    $saida = [];
    foreach ($dados as $chave => $valor) {
        if ($chave === 'memoriaCalculo') {
            continue;
        }
        $caminho = $prefixo === '' ? (string) $chave : $prefixo . '.' . $chave;
        if (is_array($valor)) {
            $saida += achatar($valor, $caminho);
        } else {
            $saida[$caminho] = $valor;
        }
    }
    return $saida;
}

function caminho($dados, $caminho)
{
    $caminho = preg_replace('/^\$\./', '', $caminho);
    foreach (explode('.', $caminho) as $parte) {
        if (preg_match('/^(\w+)\[(\d+)\]$/', $parte, $m)) {
            if (!isset($dados[$m[1]][(int) $m[2]])) {
                return [false, null];
            }
            $dados = $dados[$m[1]][(int) $m[2]];
        } else {
            if (!is_array($dados) || !array_key_exists($parte, $dados)) {
                return [false, null];
            }
            $dados = $dados[$parte];
        }
    }
    return [true, $dados];
}

$calc = new CalculadoraCbsIbs();

// ------------------------------------------------------------------ Decimal
igual(Decimal::of('0.1')->add('0.2'), '0.3', 'Decimal soma exata');
igual(Decimal::of('11.875')->setScale(2), '11.88', 'HALF_EVEN para cima (7 ímpar)');
igual(Decimal::of('26.125')->setScale(2), '26.12', 'HALF_EVEN para baixo (2 par)');
igual(Decimal::of('-2.5')->setScale(0), '-2', 'HALF_EVEN negativo');
igual(Decimal::of('1')->div('3')->setScale(10), '0.3333333333', 'Divisão 34 dígitos');
igual(Decimal::of('123456789012.345')->mul('987654321.0987'), '121932631137013046668.2634515', 'Multiplicação grande');
igual(AvaliadorExpressao::avaliar('aliquota*(1-percentualReducao)*(1-pRedutorCompraGov/100)', [
    'aliquota' => Decimal::of('0.009'), 'percentualReducao' => Decimal::of('0.6'), 'pRedutorCompraGov' => Decimal::zero(),
]), '0.0036', 'Avaliador de expressões');

// ------------------------------------------------------------------ Regime regular: saídas oficiais
foreach (glob(__DIR__ . '/fixtures/regime-regular/*_input.json') as $entrada) {
    $nome = basename($entrada, '_input.json');
    $saida = str_replace('_input.json', '_output_regime_geral.json', $entrada);
    $esperado = json_decode(file_get_contents($saida), true);
    $obtido = $calc->calcularRegimeRegularDeArray(json_decode(file_get_contents($entrada), true))->toArray();
    foreach ($esperado['objetos'] as $i => $objeto) {
        $e = achatar(isset($objeto['tribCalc']) ? $objeto['tribCalc'] : []);
        $o = achatar(isset($obtido['objetos'][$i]['tribCalc']) ? $obtido['objetos'][$i]['tribCalc'] : []);
        foreach ($e as $campo => $valor) {
            igual(isset($o[$campo]) ? $o[$campo] : null, $valor, "{$nome} item {$i} {$campo}");
        }
    }
}


// ------------------------------------------------------------------ Regime regular: cenários oficiais de validação
foreach (require __DIR__ . '/fixtures/regime-regular/cenarios-validacao.php' as $cenario) {
    list($arquivo, $alteracoes, $esperado) = $cenario;
    $dados = json_decode(file_get_contents(__DIR__ . '/fixtures/regime-regular/validacoes/' . $arquivo), true);
    foreach ($alteracoes as $campo => $valor) {
        if ($campo === 'tpDoc') {
            $dados['tpDoc'] = $valor;
        } elseif (strpos($campo, 'tr.') === 0) {
            $dados['itens'][0]['tributacaoRegular'][substr($campo, 3)] = $valor;
        } else {
            $dados['itens'][0][$campo] = $valor;
        }
    }
    try {
        $codigo = 'OK';
        foreach ($calc->calcularRegimeRegularDeArray($dados)->getItens() as $it) {
            if ($it->getErros()) {
                $codigo = $it->getErros()[0]->getCodigo();
                break;
            }
        }
    } catch (CalculadoraException $ex) {
        $codigo = $ex->getCodigo();
    }
    igual($codigo, $esperado, "Validação {$arquivo} " . json_encode($alteracoes));
}

// ------------------------------------------------------------------ Simples Nacional: asserções oficiais
$casos = json_decode(file_get_contents(__DIR__ . '/fixtures/simples-nacional/casos-oficiais.json'), true);
foreach ($casos as $caso) {
    try {
        $r = $calc->calcularSimplesNacionalDeArray($caso['payload'])->toArray();
        
        foreach ($r['objetos'] as &$objeto) {
            
            if (isset($objeto['erros'])) {
                foreach ($objeto['erros'] as &$erro) {
                    $erro['code'] = $erro['code'];
                }
                unset($erro);
            }
        }
        unset($objeto);
    } catch (CalculadoraException $ex) {
        $r = ['errors' => [['code' => $ex->getCodigo()]]];
    }
    foreach ($caso['exps'] as $exp) {
        list($path, $tipo, $valor) = $exp;
        list($existe, $obtido) = caminho($r, $path);
        $descricao = "SN {$caso['nome']}: {$path}";
        if ($tipo === 'doesNotExist') {
            verificar(!$existe, "{$descricao} não deveria existir");
        } elseif ($tipo === 'exists') {
            verificar($existe, "{$descricao} deveria existir");
        } else {
            igual($existe ? $obtido : null, trim(trim($valor), '"'), $descricao);
        }
    }
}


// ------------------------------------------------------------------ Bases de cálculo e NFS-e (testes oficiais)
foreach (['N1_base_unificada', 'T10_base_unificada'] as $caso) {
    $b = $calc->calcularBaseUnificadaDeArray(json_decode(file_get_contents(__DIR__ . "/fixtures/base-calculo/{$caso}.json"), true));
    igual($b->getBaseRG(), '954.50', "{$caso} baseRG");
    igual($b->getBaseIS(), '954.50', "{$caso} baseIS");
    igual($b->getBaseSN(), '1010.00', "{$caso} baseSN");
}
$b = $calc->calcularBaseNfse(\CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoNfse::fromArray(json_decode(file_get_contents(__DIR__ . '/fixtures/base-calculo/RG12_base_unificada_nfse.json'), true)));
igual($b->getBaseRG(), '333.32', 'RG12 base NFS-e locação');
$B = '\CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoServicoNfse';
igual($calc->calcularBaseServicoNfse($B::fromArray(['anoFatoGerador' => 2026, 'valorServico' => '100.00', 'descontoIncondicional' => '5', 'vCalcReeRepRes' => '6', 'vCalcDedRedIBSCBS' => '4', 'iss' => '5', 'pis' => '1.65', 'cofins' => '7.60'])), '70.75', 'NFS-e base serviço');
igual($calc->calcularBaseServicoNfse($B::fromArray(['anoFatoGerador' => 2033, 'valorServico' => '100.00', 'descontoIncondicional' => '5', 'vCalcReeRepRes' => '3', 'vCalcDedRedIBSCBS' => '2'])), '90.00', 'NFS-e base serviço 2033');
$local = $calc->nfse()->localOperacao('100301', '2026-01-01');
verificar($local->getCodigoLocalFornecimento() !== null && $local->getCodigoLocalIncidencia() !== null, 'NFS-e local de operação 100301');
verificar($calc->nfse()->validarIndicadorOperacao('115021000', '000001', '100301', '0101', '2026-06-01'), 'NFS-e combinação válida de cIndOp');
verificar(!$calc->nfse()->validarIndicadorOperacao('999999999', '999999', '999999', '9999', '2026-01-01'), 'NFS-e combinação inválida de cIndOp');

// ------------------------------------------------------------------ Simples Nacional não assistido (testes oficiais)
require __DIR__ . '/simples-nao-assistido.php';

// ------------------------------------------------------------------ Pedágio (T6 oficial)
$p = $calc->calcularPedagio(\CalculadoraCbsIbs\Requests\Pedagio\OperacaoPedagio::fromArray(json_decode(file_get_contents(__DIR__ . '/fixtures/base-calculo/T6_pedagio.json'), true)));
foreach ([[1, '0.55', '0.06', '0.2727'], [2, '0.71', '0.08', '0.3545'], [3, '0.54', '0.06', '0.2727']] as $c) {
    igual($p->getValorTrecho($c[0], 2), $c[1], "Pedágio trecho {$c[0]} CBS");
    igual($p->getValorTrecho($c[0], 3), $c[2], "Pedágio trecho {$c[0]} IBS UF");
    igual($p->getAliquotaEfetivaTrecho($c[0], 2), $c[3], "Pedágio trecho {$c[0]} alíquota efetiva");
}
igual($p->getTotal(2), '1.80', 'Pedágio total CBS');
igual($p->getTotal(3), '0.20', 'Pedágio total IBS UF');
igual($p->getTotal(4), '0.00', 'Pedágio total IBS Mun');

// ------------------------------------------------------------------ XML (testes oficiais de geração/validação)
$roc = json_decode(file_get_contents(__DIR__ . '/fixtures/xml/entrada.json'), true);
foreach (\CalculadoraCbsIbs\Services\XmlService::documentosGeracao() as $doc) {
    $gerado = $calc->gerarXml($roc, $doc);
    $esperado = file_get_contents(__DIR__ . "/fixtures/xml/{$doc}.xml");
    $normalizar = function ($x) {
        return trim(preg_replace('/[ \t]+$/m', '', str_replace("\r", '', $x)));
    };
    igual(md5($normalizar($gerado)), md5($normalizar($esperado)), "XML {$doc} idêntico ao oficial");
    if (class_exists('DOMDocument')) {
        verificar($calc->validarXml($gerado, $doc), "XML {$doc} válido no XSD");
    }
}
if (class_exists('DOMDocument')) {
    foreach (glob(__DIR__ . '/fixtures/xml/validos/*.xml') as $arquivo) {
        list($doc, $subtipo) = explode('__', basename($arquivo));
        verificar($calc->validarXml(file_get_contents($arquivo), $doc, $subtipo), 'XML oficial válido ' . basename($arquivo));
    }
} else {
    echo "(ext-dom ausente: validação XSD não executada)\n";
}
$xmlCalculado = $calc->gerarXml($calc->calcularRegimeRegularDeArray(json_decode(file_get_contents(__DIR__ . '/fixtures/regime-regular/cenario_02_estado_input.json'), true)), 'nfe');
verificar(strpos($xmlCalculado, '<gTribCompraGov>') !== false && strpos($xmlCalculado, '<tpEnteGov>2</tpEnteGov>') !== false, 'XML gerado a partir do cálculo (compra gov.)');

// ------------------------------------------------------------------ Dados abertos (testes oficiais)
$da = $calc->dadosAbertos();
foreach ([['NFe', '200001', 'SEM'], ['NFe', '200003', 'NCM'], ['NFSe', '200028', 'NBS'], ['NFSe', '200044', 'MISTO'], ['NFe', '200038', 'EXCECAO_NCM'], ['NFCe', '200038', 'EXCECAO_NCM'], ['NFSe', '200038', 'EXCECAO_NBS'], ['NFe', '515001', 'EXCECAO_NCM'], ['NFSe', '515001', 'EXCECAO_NBS']] as $c) {
    igual($da->nomenclatura($c[0], $c[1], '2027-01-01')['nomenclatura'], $c[2], "Nomenclatura {$c[0]} {$c[1]}");
}
igual(count($da->ufs()), 28, 'Dados abertos: UFs');
verificar(count($da->municipiosPorUf('RS')) > 400, 'Dados abertos: municípios RS');
$cbsIbs = $da->classificacaoCbsIbs('000001', '2027-01-01');
igual($cbsIbs['tipoReceitaBrutaSimplesNacional'], 1, 'Dados abertos: tpRBSN 000001');
verificar($cbsIbs['incompativelComSuspensao'] === false && $cbsIbs['exigeGrupoDesoneracao'] === false, 'Dados abertos: flags 000001');
igual($da->classificacaoCbsIbs('410002', '2026-08-07')['tipoReceitaBrutaSimplesNacional'], 0, 'Dados abertos: tpRBSN 410002');
foreach ([['999999', '2027-01-01'], ['000001', '1980-01-01']] as $c) {
    try {
        $da->classificacaoCbsIbs($c[0], $c[1]);
        verificar(false, "Dados abertos: {$c[0]} em {$c[1]} deveria não existir");
    } catch (CalculadoraException $e) {
        igual($e->getCodigo(), 'REG-005', "Dados abertos: {$c[0]} em {$c[1]} não encontrado");
    }
}
verificar(count($da->cstsComClassificacoesCbsIbs('2027-01-01', 'nf-e ')) > 0, 'Dados abertos: CSTs por sigla normalizada');
try {
    $da->cstsComClassificacoesCbsIbs('2027-01-01', 'XXXX');
    verificar(false, 'Sigla XXXX deveria falhar');
} catch (CalculadoraException $e) {
    verificar(true, 'Dados abertos: sigla inválida');
}
$codigos9999 = array_column($da->classificacoesPorAtores('2027-01-01', 9999), 'codigo');
$codigos27e28 = array_column($da->classificacoesPorAtores('2027-01-01', 27, 28), 'codigo');
verificar(in_array('000001', $codigos9999, true), 'Dados abertos: fornecedor inexistente mantém classificação sem restrição');
verificar(in_array('200054', $codigos27e28, true) && !in_array('200054', $codigos9999, true), 'Dados abertos: 200054 só para fornecedor 27/adquirente 28');
verificar(count($da->classificacoesPorAtores('2027-01-01', 27, 28)) < count($da->classificacoesCbsIbs('2027-01-01')), 'Dados abertos: filtro por atores');
verificar(count($da->tiposDfeAgrupados('2027-01-01')) === 5, 'Dados abertos: grupos de DF-e');
verificar(count($da->atoresAgrupados('2027-01-01', 'Fornecedor')) > 0, 'Dados abertos: atores por papel');
igual($da->ncm('24021000', '2027-01-01')['tributadoPeloImpostoSeletivo'] ? 'sim' : 'nao', 'sim', 'Dados abertos: NCM com IS');
verificar(count($da->fundamentacoesLegais('2027-01-01')) > 100, 'Dados abertos: fundamentações');
verificar($da->codigoAplicavel('NCM', '200003', '24021000', '2026-06-01')['valido'] === false, 'Dados abertos: NCM não aplicável');

// ------------------------------------------------------------------ modo tolerante (item inválido não derruba a operação)
$r = $calc->calcularRegimeRegularDeArray(['dhFatoGerador' => '2026-06-01', 'municipio' => 4314902, 'itens' => [
    ['numero' => 1, 'cst' => '000', 'cClassTrib' => '000001', 'baseCalculo' => 100, 'ncm' => '10063011'],
    ['numero' => 2, 'cst' => 'XX', 'cClassTrib' => '000001', 'baseCalculo' => 100],
]]);
igual($r->getItem(1)->getEstado(), 'CALCULADO', 'Tolerante: item válido calculado');
igual($r->getItem(2)->getEstado(), 'INCONSISTENCIA_ENTRADA', 'Tolerante: item inválido marcado');
igual($r->getItem(2)->getErros()[0]->getPonteiro(), '#/itens/1/cst', 'Tolerante: ponteiro do erro');
try {
    $calc->calcularRegimeRegularDeArray(['dhFatoGerador' => '2026-06-01', 'municipio' => 4314902, 'itens' => [['numero' => 1, 'cst' => 'XX', 'cClassTrib' => '000001', 'baseCalculo' => 1]]], false);
    verificar(false, 'Estrito deveria lançar exceção');
} catch (ValidacaoException $e) {
    igual($e->getCampo(), 'itens[0].cst', 'Estrito: exceção com campo');
}

// ------------------------------------------------------------------ uso por entidades
$op = (new Operacao('2026-06-10T10:00:00-03:00', 4314902))->setUf('RS');
$op->addItem((new Item(1, '000', '000001', '1000.00'))->setNcm('10063011'));
$r = $calc->calcularRegimeRegular($op);
$item = $r->getItem(1);
igual($item->getEstado(), EstadoItem::CALCULADO, 'Entidades: item calculado');
igual($item->getIbsCbs()->getCbs()->getValor(), '9.00', 'Entidades: CBS 0,9% em 2026');
igual($item->getIbsCbs()->getIbsUf()->getValor(), '1.00', 'Entidades: IBS UF 0,1% em 2026');
igual($r->getTotalIbs(), '1.00', 'Entidades: total IBS');

$op2027 = (new Operacao('2027-02-01', 3550308))->setCompraGovernamental(TipoEnteGovernamental::UNIAO);
$op2027->addItem((new Item(1, '000', '000001', 1000))->setNbs('101011100')->setAliquotasNominais(new AliquotasNominais('8.8', '8.7', '0.1')));
$r = $calc->calcularRegimeRegular($op2027);
$grupo = $r->getItem(1)->getIbsCbs();
igual($grupo->getCbs()->getReducao()->getAliquotaEfetiva(), '17.6', 'Compra gov. União: alíquota efetiva da CBS absorve a soma');
igual($grupo->getCompraGovernamental()->getAliquota(2), '8.8', 'Compra gov.: gTribCompraGov guarda a alíquota original');
igual($grupo->getCbs()->getValor(), '176.00', 'Compra gov. União: vCBS');

try {
    new Item(1, '00', '000001', 10);
    verificar(false, 'Entidade deveria rejeitar CST com 2 dígitos');
} catch (ValidacaoException $e) {
    verificar($e->getCampo() === 'cst', 'Entidade rejeita CST inválido');
}

$sn = new OperacaoSimples('2027-03-15', 55, RegimeSimplesNacional::CRT_SIMPLES);
$sn->addItem((new ItemSimples(1, '000001', '950.00'))->setCAtivSN('01')->setValorImpostoSeletivo('50.00')->setAliquotas('2.75', '1.25'));
$sn->addItem((new ItemSimples(2, '000001', '100.00')));
$rs = $calc->calcularSimplesNacional($sn);
igual($rs->getItem(1)->getTributos()->getValorCbs(), '26.12', 'SN entidades: vCBSSN');
igual($rs->getItem(1)->getTributos()->getValorIbs(), '11.88', 'SN entidades: vIBSSN');
igual($rs->getItem(2)->getEstado(), EstadoItem::NAO_CALCULADO, 'SN entidades: sem cAtivSN => NAO_CALCULADO');
igual($rs->getTotalReceitaBruta(), '1050.00', 'SN entidades: vRBSNtot inclui NAO_CALCULADO');

try {
    new OperacaoSimples('2027-03-15', 55, RegimeSimplesNacional::CRT_MEI);
    verificar(false, 'MEI deveria ser rejeitado');
} catch (ValidacaoException $e) {
    igual($e->getCodigo(), 'VSN-019', 'MEI fora do escopo');
}

// ------------------------------------------------------------------ resultado
echo "\n{$ok} verificações OK, " . count($falhas) . " falha(s).\n";
foreach (array_slice($falhas, 0, 50) as $f) {
    echo "  FALHA: {$f}\n";
}
exit($falhas ? 1 : 0);
