# Calculadora CBS/IBS em PHP

Biblioteca PHP que calcula os novos tributos da **Reforma Tributária do Consumo** (Lei Complementar 214/2025), usando as mesmas regras e tabelas oficiais das calculadoras publicadas pela Receita Federal.

- Funciona em **PHP 7.1 ou mais novo**, sem banco de dados e sem extensões especiais.
- Não precisa instalar nem chamar a API da Receita: as tabelas oficiais já vêm dentro da biblioteca.
- Os resultados foram conferidos contra os testes oficiais da Receita (mais de 5.300 verificações, 0 diferenças).

---

## Sumário

1. [Em uma frase: o que ela faz?](#1-em-uma-frase-o-que-ela-faz)
2. [Instalação](#2-instalação)
3. [Antes de começar: os termos que você vai ver](#3-antes-de-começar-os-termos-que-você-vai-ver)
4. [Seu primeiro cálculo, passo a passo](#4-seu-primeiro-cálculo-passo-a-passo)
5. [Não sei qual código usar — como descobrir?](#5-não-sei-qual-código-usar--como-descobrir)
6. [Qual método eu uso?](#6-qual-método-eu-uso)
7. [Entendendo o resultado e os erros](#7-entendendo-o-resultado-e-os-erros)
8. [Simples Nacional](#8-simples-nacional)
9. [Outras funções](#9-outras-funções)
10. [Perguntas frequentes](#10-perguntas-frequentes)
11. [Para mantenedores](#11-para-mantenedores)

---

## 1. Em uma frase: o que ela faz?

Você informa **o que foi vendido** (produto ou serviço), **por quanto**, **onde** e **quando**, e a biblioteca devolve **quanto de cada tributo novo** incide:

| Tributo | Quem cobra | Em português claro |
|---|---|---|
| **CBS** | União | Contribuição que substitui PIS e COFINS |
| **IBS** | Estados e municípios | Imposto que substitui ICMS e ISS. Aparece dividido em **IBS UF** (parte do estado) e **IBS Mun** (parte do município) |
| **IS** (Imposto Seletivo) | União | "Imposto do pecado": só incide em alguns produtos (cigarro, bebida alcoólica, etc.) a partir de 2027 |

> **Linha do tempo:** em **2026** é o "ano de teste" — CBS de 0,9% e IBS de 0,1%, e a biblioteca já sabe essas alíquotas. A partir de **2027** a CBS passa a valer de verdade e **você precisa informar as alíquotas** (veja [alíquotas nominais](#termos)).

---

## 2. Instalação

```bash
composer require kaio-souza/calculadora-cbs-ibs-php
```

Em todos os exemplos, comece criando a calculadora:

```php
require 'vendor/autoload.php';

use CalculadoraCbsIbs\CalculadoraCbsIbs;

$calc = new CalculadoraCbsIbs();
```

---

<a id="termos"></a>
## 3. Antes de começar: os termos que você vai ver

Não precisa decorar. Volte aqui quando aparecer uma sigla.

### Dados da operação (a "nota" como um todo)

| Termo | O que é | Onde encontro | Exemplo |
|---|---|---|---|
| **Data do fato gerador** | Quando a venda/serviço aconteceu. Define quais regras e alíquotas valem | Normalmente a data de emissão da nota | `'2027-03-10'` ou `'2027-03-10T10:00:00-03:00'` |
| **Município (código IBGE)** | Número de 7 dígitos que identifica a cidade onde incide o tributo | No cadastro do cliente/empresa, ou pela lib: [como descobrir](#descobrir-municipio) | `4314902` = Porto Alegre |
| **UF** | Sigla do estado (opcional; se informada, a lib confere com o município) | — | `'RS'` |
| **tpDoc** (modelo do documento) | Que tipo de nota fiscal é (opcional). Se informado, a lib confere se o código do item é permitido naquele documento | Fixo por tipo de nota | `55` = NF-e, `65` = NFC-e, `91` = NFS-e, `57` = CT-e |
| **Compra governamental** | Quando quem compra é um órgão público (União, estado ou município). Muda a distribuição dos tributos | Você sabe quem é o comprador | `TipoEnteGovernamental::ESTADO` |

### Dados de cada item (cada produto/serviço da nota)

| Termo | O que é | Onde encontro | Exemplo |
|---|---|---|---|
| **Base de cálculo** | O valor sobre o qual o tributo é calculado. Em geral: valor do produto + frete + seguro + outras despesas − desconto | Valores da nota | `'1000.00'` |
| **NCM** | Código de **mercadoria** (8 dígitos). Diz o que é o produto | Cadastro de produtos / nota de compra do fornecedor | `'22030000'` = cerveja |
| **NBS** | Código de **serviço** (9 dígitos). É o "NCM dos serviços" | Cadastro de serviços / contador | `'101011100'` |
| **CST** | Código de Situação Tributária (3 dígitos). Diz a **situação geral**: tributado integralmente, com redução, isento, suspenso... | Definido pelo contador junto com o cClassTrib | `'000'` = tributação integral |
| **cClassTrib** | Classificação Tributária (6 dígitos). É o **detalhe** dentro do CST: qual regra específica se aplica (ex.: "redução de 60% para alimentos") | Tabela oficial de cClassTrib publicada no Portal da NF-e, ou pela lib: [como descobrir](#descobrir-cclasstrib) | `'000001'` = tributação integral |
| **Alíquotas nominais** | Percentuais de CBS, IBS UF e IBS Mun. **Obrigatórias a partir de 2027** e **proibidas em 2026** (em 2026 a lib usa as alíquotas de teste) | Definidas em lei pela União, estado e município | `new AliquotasNominais('8.8', '8.7', '0.1')` |
| **Quantidade / unidade** | Só importam para o Imposto Seletivo "por unidade" (ex.: R$ por maço de cigarro) | Nota fiscal | `1`, `'UN'` |

> **Dica:** o primeiro dígito do CST e o começo do cClassTrib andam juntos. CST `000` combina com cClassTrib `000xxx`; CST `200` com `200xxx`, e assim por diante. Se misturar, a lib avisa com o erro `REG-006`.

### Glossário de outras siglas

| Sigla | Significado |
|---|---|
| DF-e | Documento Fiscal Eletrônico (NF-e, NFC-e, NFS-e, CT-e, BP-e...) |
| NF-e / NFC-e | Nota de venda de mercadoria / nota do consumidor (cupom) |
| NFS-e | Nota de serviço |
| CRT | Código de Regime Tributário da empresa (1 = Simples Nacional, 2 = Simples com excesso de sublimite, 3 = regime normal, 4 = MEI) |
| cAtivSN | Código da atividade da empresa no Simples Nacional (2 dígitos) |
| pCBSSN / pIBSSN | Alíquotas efetivas de CBS/IBS da empresa do Simples (calculadas sobre o faturamento — o contador informa) |
| Diferimento | O tributo é "empurrado" para a etapa seguinte da cadeia (aparece como `vDif`) |
| Redução de alíquota | A lei manda cobrar só parte da alíquota (ex.: 60% de redução) — aparece em `gRed` |

---

## 4. Seu primeiro cálculo, passo a passo

Cenário: uma empresa de Porto Alegre vende R$ 1.000,00 de arroz em 10/03/2027, com tributação integral.

```php
require 'vendor/autoload.php';

use CalculadoraCbsIbs\CalculadoraCbsIbs;
use CalculadoraCbsIbs\Requests\RegimeRegular\Operacao;
use CalculadoraCbsIbs\Requests\RegimeRegular\Item;
use CalculadoraCbsIbs\Requests\RegimeRegular\AliquotasNominais;

$calc = new CalculadoraCbsIbs();

// PASSO 1 — A operação: QUANDO e ONDE
$operacao = new Operacao(
    '2027-03-10',   // data do fato gerador
    4314902         // código IBGE do município (Porto Alegre)
);
$operacao->setUf('RS');      // opcional
$operacao->setTpDoc(55);     // opcional: é uma NF-e

// PASSO 2 — O item: O QUE e QUANTO
$item = new Item(
    1,          // número do item na nota (1, 2, 3...)
    '000',      // CST: tributação integral
    '000001',   // cClassTrib: tributação integral
    '1000.00'   // base de cálculo (use texto para não perder centavos)
);
$item->setNcm('10063011');   // NCM do arroz

// PASSO 3 — As alíquotas (obrigatórias a partir de 2027)
$item->setAliquotasNominais(new AliquotasNominais(
    '8.8',   // CBS (%)
    '8.7',   // IBS estadual (%)
    '0.1'    // IBS municipal (%)
));

$operacao->addItem($item);

// PASSO 4 — Calcular
$resultado = $calc->calcularRegimeRegular($operacao);

// PASSO 5 — Ler o resultado
$itemCalculado = $resultado->getItem(1);

if ($itemCalculado->isCalculado()) {
    $tributos = $itemCalculado->getIbsCbs();
    echo 'Base de cálculo: ', $tributos->getBaseCalculo(), PHP_EOL;       // 1000.00
    echo 'CBS:             ', $tributos->getCbs()->getValor(), PHP_EOL;   // 88.00
    echo 'IBS estadual:    ', $tributos->getIbsUf()->getValor(), PHP_EOL; // 87.00
    echo 'IBS municipal:   ', $tributos->getIbsMun()->getValor(), PHP_EOL; // 1.00
    echo 'IBS total:       ', $tributos->getValorIbs(), PHP_EOL;          // 88.00
    echo 'Explicação:      ', $tributos->getMemoriaCalculo()['cbs'], PHP_EOL;
} else {
    foreach ($itemCalculado->getErros() as $erro) {
        echo 'Problema: ', $erro->getMessage(), PHP_EOL;
    }
}

// Totais da nota inteira
echo 'Total CBS: ', $resultado->getTotalCbs(), PHP_EOL;
echo 'Total IBS: ', $resultado->getTotalIbs(), PHP_EOL;
```

**Por que passar valores como texto (`'1000.00'`)?** Números com vírgula em PHP (`float`) perdem precisão em centavos. A biblioteca aceita `int`, `float` ou texto, mas texto é o mais seguro. Todos os valores devolvidos são objetos `Decimal`: use `echo $valor` ou `(string) $valor` para obter o texto (ex.: `"88.00"`).

**Em 2026** o mesmo exemplo funciona **sem** o passo 3 (e informar alíquotas em 2026 dá erro): a lib usa as alíquotas de teste (CBS 0,9% e IBS 0,1%).

---

## 5. Não sei qual código usar — como descobrir?

A própria biblioteca consulta as tabelas oficiais. Exemplos:

<a id="descobrir-cclasstrib"></a>
### Quais CST e cClassTrib existem?

```php
$dados = $calc->dadosAbertos();

// Todos os CST com seus cClassTrib, só os permitidos na NF-e, em 2027
foreach ($dados->cstsComClassificacoesCbsIbs('2027-01-01', 'NFe') as $cst) {
    echo $cst['codigo'], ' - ', $cst['descricao'], PHP_EOL;
    foreach ($cst['classificacoesTributarias'] as $c) {
        echo '    ', $c['codigo'], ' - ', $c['descricao'], PHP_EOL;
    }
}

// Detalhes de um cClassTrib específico (tipo de alíquota, percentuais de redução...)
print_r($dados->classificacaoCbsIbs('200003', '2027-01-01'));
```

<a id="descobrir-municipio"></a>
### Qual o código IBGE da minha cidade?

```php
foreach ($calc->dadosAbertos()->municipiosPorUf('RS') as $m) {
    echo $m['codigo'], ' - ', $m['nome'], PHP_EOL;   // 4314902 - Porto Alegre ...
}
```

### Este NCM existe? Tem Imposto Seletivo?

```php
$ncm = $calc->dadosAbertos()->ncm('22030000', '2027-01-01');
echo $ncm['subitem'];                                  // descrição do produto
var_dump($ncm['tributadoPeloImpostoSeletivo']);        // true = precisa informar o IS
```

### Para este cClassTrib, preciso informar NCM ou NBS?

```php
$r = $calc->dadosAbertos()->nomenclatura('NFe', '200003', '2027-01-01');
echo $r['nomenclatura'];   // NCM, NBS, MISTO (qualquer um) ou SEM (não precisa)
```

---

## 6. Qual método eu uso?

| Minha situação | Use | Seção |
|---|---|---|
| Empresa do **regime normal** (lucro real/presumido) emitindo nota | `calcularRegimeRegular()` | [4](#4-seu-primeiro-cálculo-passo-a-passo) |
| Empresa do **Simples Nacional** e o contador já me deu as alíquotas efetivas (pCBSSN/pIBSSN) | `calcularSimplesNacional()` | [8](#8-simples-nacional) |
| Empresa do **Simples Nacional** e tenho a tabela de alíquotas por anexo | `calcularSimplesNacionalNaoAssistido()` | [8](#8-simples-nacional) |
| **MEI** | Não se aplica: o MEI fica fora deste cálculo (a lib devolve erro `VSN-019`) | — |
| Quero só **calcular a base** a partir de produto, frete, desconto, ICMS... | `calcularBaseUnificada()` | [9](#9-outras-funções) |
| **Pedágio** dividido entre cidades | `calcularPedagio()` | [9](#9-outras-funções) |
| Gerar o **XML** dos grupos de tributo para a nota | `gerarXml()` | [9](#9-outras-funções) |
| Já tenho o **JSON no formato da API da Receita** | `calcularRegimeRegularDeArray()` e similares | [10](#10-perguntas-frequentes) |

---

## 7. Entendendo o resultado e os erros

Cada item volta com um **estado**:

| Estado | Significado | O que fazer |
|---|---|---|
| `CALCULADO` | Deu certo | Ler os valores |
| `NAO_CALCULADO` | Não é erro: o item não gera tributo naquele caso (ex.: Simples sem código de atividade) | Ver `getMotivo()` |
| `INCONSISTENCIA_ENTRADA` | Algum dado do item está errado ou incompatível | Ver `getErros()` |
| `NAO_IMPLEMENTADO` | A regra existe na lei, mas a Receita ainda não liberou o cálculo (ex.: combustíveis) | Calcular por fora por enquanto |
| `FALHA_TECNICA` | Erro inesperado | Reportar |

Um item com problema **não impede** os outros itens de serem calculados.

Cada erro traz:

```php
foreach ($resultado->getItem(1)->getErros() as $erro) {
    echo $erro->getCodigo();    // ex.: REG-006 (código oficial da Receita)
    echo $erro->getTitulo();    // ex.: "Classificação tributária não vinculada à situação tributária"
    echo $erro->getPonteiro();  // ex.: #/itens/0/cClassTrib (qual campo)
    echo $erro->getMessage();   // explicação em português
}
```

Erros que valem para a **nota toda** (município inexistente, data inválida...) e dados **mal formatados** na montagem (ex.: CST com 2 dígitos) lançam exceção:

```php
use CalculadoraCbsIbs\Exceptions\CalculadoraException;

try {
    $resultado = $calc->calcularRegimeRegular($operacao);
} catch (CalculadoraException $e) {
    echo $e->getCodigo(), ': ', $e->getMessage();
}
```

Erros mais comuns:

| Código | Quer dizer | Como resolver |
|---|---|---|
| `REG-005` | cClassTrib não existe naquela data | Confira o código ([seção 5](#descobrir-cclasstrib)) e a data |
| `REG-006` | CST e cClassTrib não combinam | Use o cClassTrib do mesmo "grupo" do CST |
| `REG-011` / `REG-012` | NCM/NBS não pertence àquele cClassTrib | O benefício escolhido não vale para esse produto/serviço |
| `REG-013` | Produto tem Imposto Seletivo e o grupo não foi informado | Use `setImpostoSeletivo(...)` |
| `REG-036` | Informou alíquotas em 2026 | Remova as alíquotas (2026 usa as de teste) |
| `REG-037` | Não informou alíquotas a partir de 2027 | Use `setAliquotasNominais(...)` |
| `REG-019` | Município não encontrado | Confira o código IBGE ([seção 5](#descobrir-municipio)) |

A lista completa dos códigos e títulos oficiais fica em `CalculadoraCbsIbs\Helpers\CatalogoErros::todos()`.

---

## 8. Simples Nacional

Empresas do Simples pagam CBS/IBS por **alíquotas efetivas** calculadas sobre o faturamento. O contador costuma fornecer esses percentuais.

### Opção A — já tenho as alíquotas do item

```php
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimples;
use CalculadoraCbsIbs\Requests\SimplesNacional\ItemSimples;
use CalculadoraCbsIbs\Enums\RegimeSimplesNacional;

$operacao = new OperacaoSimples(
    '2027-03-15',                          // data
    55,                                    // modelo da nota (55 = NF-e)
    RegimeSimplesNacional::CRT_SIMPLES     // empresa do Simples (CRT 1)
);

$item = new ItemSimples(1, '000001', '950.00');  // número, cClassTrib, valor (sem o IS)
$item->setCAtivSN('01');                          // atividade: revenda de mercadorias
$item->setAliquotas('2.75', '1.25');              // pCBSSN, pIBSSN (%)
$operacao->addItem($item);

$resultado = $calc->calcularSimplesNacional($operacao);
$t = $resultado->getItem(1)->getTributos();
echo $t->getValorCbs(), ' ', $t->getValorIbs();   // 26.12 11.88
```

### Opção B — tenho a tabela de alíquotas por anexo (cálculo "não assistido")

Aqui você informa uma vez as alíquotas de cada **anexo** do Simples, e a biblioteca escolhe sozinha qual usar em cada item, pela atividade, pelo fator "r" e pela situação do ISS.

```php
use CalculadoraCbsIbs\Requests\SimplesNacional\OperacaoSimplesNaoAssistida;
use CalculadoraCbsIbs\Requests\SimplesNacional\AliquotasEfetivas;
use CalculadoraCbsIbs\Requests\SimplesNacional\ItemSimples;

$aliquotas = new AliquotasEfetivas(true);        // true = fator "r" >= 28%
$aliquotas->setAnexo('I', '1.1612', '0.0129');   // anexo, pCBSSN, pIBSSN
$aliquotas->setAnexo('III', '2.2154', '0.0257', '1.99', '0.0231'); // + par "sem redistribuição do ISS"

$operacao = new OperacaoSimplesNaoAssistida('2027-03-15', 91);  // 91 = NFS-e
$operacao->setRegimeNfse(3, 1, 1);    // optante ME/EPP, IBS+CBS pelo Simples, ISS no Simples
$operacao->setAliquotasEfetivas($aliquotas);

$item = new ItemSimples(1, '000001', '10000.00');
$item->setCAtivSN('07');              // atividade de serviço com ISS
$item->setIss('1', '2');              // ISS tributável, retido pelo tomador
$operacao->addItem($item);

$resultado = $calc->calcularSimplesNacionalNaoAssistido($operacao);
$escolha = $resultado->getResolucaoItens()[0];
echo $escolha->getAnexo(), ' ', $escolha->getRegra();   // III ISS_RETIDO
```

Quais atividades (`cAtivSN`) existem e em quais notas valem:

```php
foreach ($calc->consultarAtividadesSimplesNacional('2027-01-01') as $a) {
    echo $a['codigo'], ' - ', $a['descricao'], PHP_EOL;
}
```

---

## 9. Outras funções

<details>
<summary><b>Imposto Seletivo, tributação regular (suspensão) e compra governamental</b></summary>

```php
use CalculadoraCbsIbs\Requests\RegimeRegular\ImpostoSeletivo;
use CalculadoraCbsIbs\Requests\RegimeRegular\TributacaoRegular;
use CalculadoraCbsIbs\Enums\TipoEnteGovernamental;

// Produto com Imposto Seletivo (ex.: cigarro)
$item->setImpostoSeletivo((new ImpostoSeletivo('000', '000001', '200.00'))
    ->setQuantidade(1)->setUnidade('VN'));

// cClassTrib de suspensão/diferimento pede a tributação "normal" correspondente
$item->setTributacaoRegular(new TributacaoRegular('200', '200043'));

// Venda para órgão público
$operacao->setCompraGovernamental(TipoEnteGovernamental::ESTADO);
```
</details>

<details>
<summary><b>Calcular a base a partir dos valores da nota</b></summary>

```php
use CalculadoraCbsIbs\Requests\BaseCalculo\ComponentesBaseCalculo;

$componentes = (new ComponentesBaseCalculo())
    ->setVProd('1000.00')   // valor dos produtos
    ->setVFrete('10.00')    // frete
    ->setVDesc('0')         // desconto
    ->setVPIS('9.25')       // PIS (só em 2026)
    ->setVCOFINS('46.25');  // COFINS (só em 2026)

$base = $calc->calcularBaseUnificada($componentes, 2026, ComponentesBaseCalculo::BEM, 55);
echo $base->getBaseRG();    // base da CBS/IBS
echo $base->getBaseIS();    // base do Imposto Seletivo

// Ou deixe o item calcular sozinho (a baseCalculo pode ficar nula):
$item->setComponentesBaseCalculo($componentes);
```

Também há `calcularBaseNfse()` (notas de serviço), `calcularBaseCibs()` e `calcularBaseImpostoSeletivo()`.
</details>

<details>
<summary><b>NFS-e: base do serviço e indicador de operação</b></summary>

```php
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoServicoNfse;

$base = $calc->calcularBaseServicoNfse(
    (new BaseCalculoServicoNfse(2026, '100.00'))->definir('iss', '5.00')
);

$nfse = $calc->nfse();
$nfse->localOperacao('100301', '2026-01-01');   // onde o tributo incide
$nfse->indicadoresOperacao('2026-01-01', '115021000');
$nfse->validarIndicadorOperacao('115021000', '000001', '100301', '0101', '2026-06-01');
```
</details>

<details>
<summary><b>Pedágio dividido entre municípios</b></summary>

```php
use CalculadoraCbsIbs\Requests\Pedagio\OperacaoPedagio;
use CalculadoraCbsIbs\Enums\Tributo;

$pedagio = (new OperacaoPedagio('2026-10-20T10:00:00-03:00', 3550308, 'SP', '000', '000001', '200.00'))
    ->addTrecho(1, 3550308, 'SP', 10)    // trecho, município, UF, extensão (km)
    ->addTrecho(2, 3509502, 'SP', 13);

$r = $calc->calcularPedagio($pedagio);
echo $r->getTotal(Tributo::CBS);
echo $r->getValorTrecho(1, Tributo::CBS);
```
</details>

<details>
<summary><b>XML para a nota fiscal</b></summary>

```php
$resultado = $calc->calcularRegimeRegular($operacao);   // resultado do regime regular (seção 4)
$xml = $calc->gerarXml($resultado, 'nfe');   // nfe, nfce, cte, cte-simplificado, bpe, bpe-tm, nf3e
$calc->validarXml($xml, 'nfe');              // confere com o XSD oficial (precisa da extensão ext-dom)
```

O XML gerado contém os grupos de tributação (IS, IBSCBS, totais, compra governamental) no leiaute oficial, para você encaixar na sua nota.
</details>

<details>
<summary><b>Todas as consultas de tabelas ("dados abertos")</b></summary>

```php
$d = $calc->dadosAbertos();
$d->ufs();                                     // estados
$d->municipiosPorUf('SP');                     // municípios
$d->cstsComClassificacoesCbsIbs('2027-01-01'); // CST + cClassTrib
$d->classificacoesCbsIbs('2027-01-01');        // cClassTrib com detalhes
$d->classificacaoImpostoSeletivo('000001', '2027-01-01');
$d->ncm('22030000', '2027-01-01');  $d->nbs('101011100', '2027-01-01');
$d->nbsAplicaveis('200028', '2027-01-01');     // NBS permitidas no cClassTrib
$d->fundamentacoesLegais('2027-01-01');        // artigo de lei de cada cClassTrib
$d->aliquota(\CalculadoraCbsIbs\Enums\Tributo::CBS, '2026-06-01');
$d->tiposDfeAgrupados();                       // tipos de nota
$calc->versaoBaseDados();                      // versão das tabelas embarcadas
```

Os retornos têm o mesmo formato JSON dos endpoints `/dados-abertos` da API oficial.
</details>

---

## 10. Perguntas frequentes

**Já uso a API da Receita e tenho o JSON pronto. Preciso reescrever tudo?**
Não. Passe o mesmo array:

```php
$resultado = $calc->calcularRegimeRegularDeArray(json_decode($json, true));
echo $resultado->toJson();   // saída no mesmo formato da API
```

Também existem `calcularSimplesNacionalDeArray()` e `calcularSimplesNacionalNaoAssistidoDeArray()`. Nesses métodos, um item com dado mal formatado vira `INCONSISTENCIA_ENTRADA`, como na API; passe `false` como segundo argumento se preferir receber exceção.

**Os valores batem com a calculadora oficial?**
Sim. As fórmulas vêm das tabelas oficiais, o arredondamento é o mesmo (bancário, "meio para o par") e os testes do projeto comparam com os casos de teste da própria Receita.

**Preciso de internet ou de banco de dados?**
Não. Tudo roda localmente.

**As tabelas mudam. Como atualizo?**
Atualize a biblioteca pelo Composer (`composer update`). Novas versões trazem as tabelas mais recentes da Receita; para conferir a versão em uso, chame `$calc->versaoBaseDados()`.

**Por que deu `NAO_IMPLEMENTADO`?**
Alguns tratamentos (combustíveis e "ajustes") ainda não têm cálculo liberado nem na calculadora oficial.

**Funciona no PHP 5?**
Não. O mínimo é o PHP 7.1.

---

## 11. Para mantenedores

**Testes:** `composer test` compara a biblioteca com os casos de teste oficiais dos repositórios Java da Receita. São mais de 5.300 verificações, cobrindo o regime regular, o Simples (clássico e não assistido), validações, bases, NFS-e, pedágio, dados abertos e XML. O CI roda do PHP 7.1 ao 8.5.

**Atualizar as tabelas oficiais** (requer `sqlite3` e `python3`):

```bash
git clone https://github.com/ReceitaFederal/calculadora-rtc-regime-regular /tmp/rtc
bin/gerar-banco.sh /tmp/rtc     # regera src/Resources/dados e src/Resources/xml
composer test
```

**Como funciona por dentro:**
- As fórmulas não ficam no código: vêm da tabela `TRATAMENTO_TRIBUTARIO` e são avaliadas por um avaliador aritmético próprio.
- Todos os valores usam `Helpers\Decimal`, com precisão arbitrária e arredondamento HALF_EVEN; nunca `float`.
- O XML é gerado em PHP puro, na ordem de elementos dos XSDs oficiais, que ficam pré-compilados.

**Limitações:**
- Monofasia de combustíveis e tratamentos de "ajuste" não são calculados: a calculadora oficial também não os calcula.
- Validar XML exige `ext-dom`.
- O Simples "assistido" (com consulta a uma tabela da Receita) não existe no repositório público.
- O PDF da NFS-e (DANFSe) é outro projeto da Receita e não faz parte desta biblioteca.

**Licença:** MIT. As tabelas, os XSDs e o catálogo de erros vêm dos repositórios públicos da Receita Federal (licença MIT).
