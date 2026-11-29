# Documentação - Calculadoras RTC (Regime Regular e Simples Nacional)

## 1. Visão geral

| Aspecto | Regime Regular | Simples Nacional |
|---|---|---|
| Repositório | `ReceitaFederal/calculadora-rtc-regime-regular` | `ReceitaFederal/calculadora-rtc-simples-nacional` |
| Objetivo | Calcular **CBS, IBS e Imposto Seletivo (IS)** nas operações do **regime geral** da Reforma Tributária do Consumo (LC 214/2025) | Calcular **CBS e IBS** nas operações do **Simples Nacional** (LC 214/2025, LC 123/2006, NT 2026.005) |
| Tipo de entrega | API REST Spring Boot (não é biblioteca Maven publicada) | API REST Spring Boot (não é biblioteca Maven publicada) |
| Licença | MIT | MIT |
| Stack | Java 25, Spring Boot 4.1.2, SQLite, Flyway, Springdoc OpenAPI, Caffeine | Java 25, Spring Boot 4.1.2, SQLite, Springdoc OpenAPI, Caffeine |
| Base local da API | `http://localhost:8080/api/calculadora` | `http://localhost:8082/api` |
| Swagger | `/api/swagger-ui.html` | `/api/swagger-ui.html` |

## 2. Campos gerais de entrada

### 2.1 Regime Regular - `POST /regime-geral` / `POST /observabilidade/regime-geral`

#### Operação (`OperacaoInput`)

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `id` | string | Sim | Identificador do ROC/operação. |
| `versao` | string | Sim | Versão do ROC/payload. |
| `dhFatoGerador` | datetime UTC (offset) | Sim, na prática | Data/hora do fato gerador. Usado para vigências e regras por data. `dataHoraEmissao` está obsoleto. |
| `municipio` | integer | Sim | Código IBGE do município. |
| `uf` | string(2) | Não | Sigla da UF; pode ser inferida pelo município. |
| `tpDoc` | integer | Não | Tipo do DF-e (ex.: 55 NF-e, 65 NFC-e). Quando informado, valida existência/vigência, vínculo cClassTrib x tipo DFe e nomenclatura por documento. |
| `gCompraGov` | objeto | Não | Dados de compra governamental. |
| `itens` | array | Sim | Itens da operação. |

`gCompraGov`:

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `tpEnteGov` | enum | Sim, se grupo informado | Tipo de ente governamental. Usado em regras/redutores de compra governamental. |
| `tpOperGov` | enum | Não | Tipo de operação governamental. |

#### Item (`ItemOperacaoInput`)

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `numero` | integer | Sim | Número do item. |
| `ncm` | string | Condicional | Código NCM. Não pode vir junto com NBS em regra geral; exigência depende de cClassTrib/tipo DFe. |
| `nbs` | string | Condicional | Código NBS. |
| `cst` | string(3 dígitos) | Sim | Código de Situação Tributária. |
| `cClassTrib` | string(6 dígitos) | Sim | Código de Classificação Tributária. |
| `baseCalculo` | decimal(13,2) | Condicional | Base de cálculo CBS/IBS. Obrigatória sem IS e sem `gComponentesBC`; pode ser derivada/validada quando há IS ou componentes. |
| `quantidade` | decimal(11,4) | Não | Quantidade. Default operacional pode ser aplicado. |
| `unidade` | string | Não | Unidade de medida. |
| `impostoSeletivo` | objeto | Condicional | Dados do IS; obrigatório quando classificação/exigência requer. |
| `tributacaoRegular` | objeto | Condicional | CST/cClassTrib da tributação regular em cenários de desoneração/suspensão. |
| `gComponentesBC` | objeto | Não | Componentes para calcular/validar base unificada. |
| `aliquotasNominais` | objeto | Condicional por ano | Obrigatório a partir de 2027; proibido antes de 2027. |

`impostoSeletivo`:

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `cst` | string(3) | Sim | CST do IS. |
| `cClassTrib` | string(6) | Sim | Classificação tributária do IS. |
| `baseCalculo` | decimal(13,2) | Sim | Base de cálculo do IS. |
| `quantidade` | decimal(11,4) | Não | Quantidade para ad rem. |
| `unidade` | string | Não | Unidade. |
| `impostoInformado` | decimal(13,2) | Não | IS informado pelo contribuinte; ausente tratado como zero. |

`tributacaoRegular`:

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `cst` | string(3) | Sim | CST da tributação regular. |
| `cClassTrib` | string(6) | Sim | cClassTrib da tributação regular. |

`aliquotasNominais`:

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `cbs` | decimal % | Sim, quando grupo informado | Alíquota nominal CBS. |
| `ibsEstadual` | decimal % | Sim, quando grupo informado | Alíquota nominal IBS UF. |
| `ibsMunicipal` | decimal % | Sim, quando grupo informado | Alíquota nominal IBS município. |
| `impostoSeletivo.adValorem` | decimal % | Condicional | Alíquota ad valorem do IS. |
| `impostoSeletivo.adRem` | decimal | Condicional | Alíquota específica/ad rem do IS. |

`gComponentesBC` (base unificada):

| Campo | Descrição |
|---|---|
| `vProd`, `vFrete`, `vSeg`, `vOutro`, `vII`, `vIS`, `vDesc` | Componentes de soma/subtração conforme regra. |
| `vPIS`, `vCOFINS` | Componentes com vigência 2026. |
| `vICMS`, `vICMSUFDest`, `vFCP`, `vFCPUFDest`, `vICMSMono` | Componentes com vigência 2026-2032. |
| `vISSQN` | Vigente 2026-2032, apenas serviço. |

### 2.2 Simples Nacional - `POST /calculadora/observabilidade/simples-nacional`

#### Operação (`OperacaoSimplesInput`)

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `id` | string | Sim | Identificador da operação. |
| `versao` | string | Sim | Versão do payload. |
| `data` | string `YYYY-MM-DD` | Sim | Data do fato gerador; rege vigências. |
| `tpDoc` | string/int textual | Sim | Tipo de documento fiscal. Suporte é parametrizado em banco por vigência. |
| `CRT` | string | Sim | Código de Regime Tributário: 1,2,3,4. MEI (4) e combinações fora de escopo são rejeitadas. |
| `tpRegimeIBSCBS` | string | Condicional | Regime IBS/CBS; coerência com CRT (ex.: CRT 3 + tpRegimeIBSCBS 2). |
| `tpEnteGov` | string | Não | Ente governamental adquirente (1 União, 2 Estado, 3 DF, 4 Município). Global da operação. |
| `itens` | array | Sim | Itens da operação. |

#### Item (`ItemSimplesInput`)

| Campo | Tipo | Obrigatório | Descrição |
|---|---:|:---:|---|
| `numero` | integer | Sim | Número do item. |
| `cAtivSN` | string(2) | Condicional | Código oficial de atividade do Simples Nacional. Ausente/inválido/inadmissível pode levar a `NAO_CALCULADO`, sem erro. |
| `cClassTrib` | string(6) | Sim | Classificação tributária; resolve internamente o tipo de receita bruta (`tpRBSN`). |
| `ncm` | string | Condicional | NCM; validação depende de classificação/tipo DFe; não pode coexistir com NBS. |
| `nbs` | string | Condicional | NBS. |
| `baseCalculo` | string decimal(13v2) | Sim | Base de cálculo sem vIS (`vProd+vFrete+vSeg+vOutro-vDesc`). |
| `valorImpostoSeletivo` | string decimal(13v2) | Sim no contrato clássico | vIS já calculado; `"0.00"` quando não há. Repasse/uso conforme parametrização. |
| `pIBSSN` | string decimal | Condicional | Alíquota efetiva IBS em pontos percentuais. Exigida quando o cálculo a usa. |
| `pCBSSN` | string decimal | Condicional | Alíquota efetiva CBS em pontos percentuais. Exigida quando o cálculo a usa. |

#### Observação: endpoints mais novos do Simples

O código do SN também tem contratos não assistido/assistido (`OperacaoSimplesNaoAssistidaInput`, `ItemSimplesUnificadoInput`), com campos como `opSimpNac`, `regApIBSCBSSN`, `regApTribSN`, `aliquotasEfetivas`, `tribISSQN`, `tpRetISSQN`, `tpBM`. O README público atual destaca principalmente o endpoint de observabilidade clássico e consultas de atividades; os contratos completos devem ser conferidos no Swagger/OpenAPI da versão executada.

## 3. O que é compartilhado entre as duas

### 3.1 Compartilhado conceitualmente

- **Domínio regulatório**: Reforma Tributária do Consumo (LC 214/2025).
- **Tributos comuns**: CBS e IBS.
- **Classificação fiscal**: uso de CST/cClassTrib e validações de vigência/compatibilidade.
- **Modelo de execução**: API REST, observabilidade por item, respostas com estado por item e totalização.
- **Padrão de erro**: ProblemDetail/RFC 7807, códigos catalogados, ponteiro para campo.
- **Dados de referência locais**: SQLite somente leitura, consultado em runtime.
- **Infra**: Java 25, Spring Boot 4.x, Caffeine, Springdoc, Actuator/Prometheus.

### 3.2 Compartilhado operacionalmente (base de dados)

- O Simples Nacional **reutiliza o banco gerado pelo Regime Regular**. O README do SN diz: copiar a pasta `flyway/` do repo `calculadora-rtc-regime-regular` e gerar `./calculadora/db/calculadora-pro.db`.
- A base contém tabelas de referência tributária usadas pelos cálculos, como UF, município, NBS, NCM, tributo, fundamentação legal, tratamento tributário, situação tributária, classificação tributária, vínculos NCM/NBS/cClassTrib, alíquotas e tabelas de vigência.
- O acesso em runtime é `jdbc:sqlite:file:.../calculadora-pro.db?mode=ro...`.

### 3.3 Não compartilhado / diferenças importantes

| Tema | Regime Regular | Simples Nacional |
|---|---|---|
| Imposto Seletivo | Calcula IS. | Não calcula IS como tributo próprio do regime; recebe `valorImpostoSeletivo` como repasse/parâmetro do item. |
| Catálogo de erros | `REG-*`, `CAL-*`, `VAL-*`. | `VSN-*`. |
| Base de cálculo | Pode ser informada, derivada de IS ou calculada por componentes (`gComponentesBC`/base unificada). | Base informada como `vProd+vFrete+vSeg+vOutro-vDesc`, sem vIS; regras específicas por tpDoc/contrato. |
| Alíquotas | `aliquotasNominais` obrigatórias a partir de 2027; antes de 2027 proibidas; referências em 2026. | Alíquotas efetivas do Simples (`pIBSSN`/`pCBSSN`) ou linha `aliquotasEfetivas`, conforme endpoint/contrato. |
| XML DF-e | Gera/valida grupos XML de DF-e. | Sem endpoints de geração/validação XML no README. |
| Dados abertos | Endpoints para CST, cClassTrib, fundamentações, NCM, NBS, alíquotas UF/União/município. | Endpoints de atividades do Simples Nacional e versão/status. |
| Regras específicas | Tratamento tributário por expressões, desoneração/tributação regular, monofasia, compra gov, IS. | CRT/tpRegimeIBSCBS/opSimpNac, cAtivSN, tpRBSN, fator R, ISS na escolha do par, transição compra gov, regimes que geram somente receita. |

## 4. Origem dos dados usados no cálculo

### 4.1 Dados que vêm no request

- Identificação da operação/item, data do fato gerador, localização, tipo de documento.
- Classificação fiscal do item: CST, cClassTrib, NCM/NBS.
- Valores econômicos: base, quantidade, unidade, componentes, valor IS informado.
- Alíquotas informadas pelo usuário quando exigidas pelo regime/data/contrato.
- Campos de regime específicos: compra governamental, tributação regular, CRT, atividade Simples, ISS etc.

### 4.2 Dados que vêm do banco SQLite local

- **Cadastros e classificações**: UF, município, NCM, NBS, CST, cClassTrib, fundamentações legais.
- **Regras tributárias**: tratamento tributário, vínculos tratamento/classificação, indicadores de redução/diferimento/desoneração/ajuste, expressões de cálculo.
- **Alíquotas e referências**: alíquotas padrão/referência, ad valorem/ad rem, reduções, tabelas por vigência.
- **Aplicabilidade**: vínculos NCM/NBS aplicáveis, exceções, vigências, vínculo com tipo de DFe.
- **Simples Nacional**: tabelas específicas do regime (tipo receita bruta, regimes de apuração, enquadramento, atividades, transição compra gov, situações ISS/par de alíquota, tipo DFe cálculo Simples etc.).
- **Versão da base**: tabela de versão da base de dados.

### 4.3 Dados embutidos no código

- **Catálogo de erros**: enums Java. Regime Regular: `ProblemType` + `CodigoValidacao`. Simples Nacional: `CodigoValidacaoSimples`/mecanismo equivalente.
- **Regras fixas de orquestração**: validações, precedências, fluxo de cálculo, política de arredondamento, serialização.
- **Fórmulas fixas do SN**: implementadas no serviço de cálculo puro; parâmetros variáveis vêm de tabelas.
- **Fórmulas do regime regular**: armazenadas como expressões em `TRATAMENTO_TRIBUTARIO` e avaliadas em runtime por JEXL, com sandbox.

### 4.4 O que não é consultado externamente em runtime

- Os dados de cálculo e tabelas de referência são lidos do SQLite local `mode=ro`.
- O endpoint `/dados-abertos/*` do regime regular expõe dados da base local.
- Existe configuração externa apenas para comparação de versão no perfil offline (`versao.url`); não é fonte das regras de cálculo.

## 5. Como funciona o cálculo - Regime Regular

### 5.1 Fluxo alto nível

1. **Recebe a operação** (`OperacaoInput`) e identifica a data do fato gerador (`dhFatoGerador`).
2. **Validações globais**: data, UF/município, tipo de documento fiscal (se informado), estrutura da operação.
3. **Para cada item**:
   - Ajusta NCM zero quando permitido pelo tipo de DFe.
   - Resolve base de cálculo: usa `baseCalculo`, deriva de IS, ou calcula/valida com `gComponentesBC`.
   - Valida nomenclaturas (NCM/NBS), CST, cClassTrib, vínculos e vigências.
   - Valida regra de `aliquotasNominais` por ano (antes de 2027 proibido; a partir de 2027 obrigatório).
   - Resolve tratamento tributário CBS/IBS e, quando aplicável, IS e tributação regular/desoneração.
   - Calcula IS, CBS, IBS UF e IBS municipal.
   - Gera memória de cálculo.
4. **Totaliza** itens calculados/simulados.
5. **Observabilidade**: retorna estado por item e erros sem derrubar toda a operação; no endpoint normal, falha na primeira inconsistência.

### 5.2 Cálculo de base unificada

Quando `gComponentesBC` é informado, o `BaseCalculoUnificadaService` calcula:

- `baseRG` - base do regime geral/IBS-CBS.
- `baseIS` - base do Imposto Seletivo.
- `baseSN` - base do Simples Nacional (serviço de apoio à composição).

Regras:

- Cada componente tem operação `SOMA` ou `SUBTRAI`.
- A vigência do componente depende do ano, natureza e tipo de documento.
- Componentes fora da vigência são ignorados com aviso.
- O cálculo interno usa somas exatas; o endpoint de base unificada publica com 2 casas.

### 5.3 Cálculo de CBS/IBS

O cálculo CBS/IBS é orientado por **tratamento tributário** parametrizado no banco. O serviço `CalculoCbsIbsService`:

- Busca tratamento/classificação/situação tributária vigente.
- Obtém alíquotas aplicáveis: padrão/referência, ad valorem, ad rem, redução, diferimento, etc.
- Resolve variáveis da operação/item.
- Avalia expressões aritméticas do tratamento (JEXL sandbox) para:
  - alíquota;
  - alíquota efetiva;
  - base de cálculo;
  - tributo calculado;
  - tributo devido;
  - percentual/valor de diferimento.
- Aplica política numérica ADR003:
  - base publicada com 2 casas;
  - alíquota/efetiva publicada com 4 casas;
  - valor do tributo = arredondamento fiscal sobre base publicada x alíquota publicada;
  - diferimento calcula valor diferido e valor devido com o mesmo critério.

Também considera cenários específicos, quando aplicáveis: tributação regular, desoneração/suspensão, compra governamental, monofasia, crédito presumido, transferência/ajuste/estorno conforme estrutura de saída.

### 5.4 Cálculo do Imposto Seletivo

O `CalculoImpostoSeletivoService`:

- Usa o tratamento tributário do IS.
- Resolve alíquotas ad valorem/ad rem.
- Avalia expressões de base e tributo.
- Publica base e valor com 2 casas; alíquotas com 4 casas.
- O IS calculado/publicado entra na composição da base de CBS/IBS quando aplicável.

### 5.5 Saída e observabilidade

- O endpoint normal retorna resultado da operação ou erro 422.
- O endpoint de observabilidade retorna HTTP 200 com estado por item:
  - `CALCULADO`
  - `CALCULO_SIMULADO`
  - `INCONSISTENCIA_ENTRADA`
  - `NAO_IMPLEMENTADO`
  - `FALHA_TECNICA`
- Totais somam apenas itens calculados/simulados.
- `GET /observabilidade/erros?codigo=...` descreve códigos `REG/CAL/VAL`.

## 6. Como funciona o cálculo - Simples Nacional

### 6.1 Fluxo alto nível

1. **Valida campos globais e escopo**: id, versão, data, tpDoc suportado/vigente, CRT, tpRegimeIBSCBS, tpEnteGov, itens.
2. **Resolve regime de apuração** na tabela de enquadramento/matriz de regime pela data do fato gerador. Sem parametrização vigente: erro global `VSN-026`.
3. **Resolve fator de transição de compra governamental** quando `tpEnteGov` for 2,3 ou 4. Sem vigência: erro global `VSN-025`.
4. **Processa itens em paralelo** (virtual threads).
5. **Para cada item**:
   - Validação prioritária: cClassTrib com tratamento não implementado/ajuste => `NAO_IMPLEMENTADO` (`VSN-027`), sem cálculo.
   - Valida base e valor IS conforme contrato/documento.
   - Valida nomenclatura NCM/NBS estrutural e de aplicabilidade.
   - Resolve `tpRBSN` (tipo de receita bruta) pelo `cClassTrib`.
   - Valida `cAtivSN` contra catálogo/vigência/tpDoc; inválido pode gerar `NAO_CALCULADO` sem erro.
   - Resolve alíquotas efetivas (`pIBSSN/pCBSSN` ou linha de alíquotas, conforme endpoint).
   - Aplica cálculo puro.
6. **Totaliza** itens com `tribCalc` (incluindo `NAO_CALCULADO` apenas para `vRBSNtot`, conforme regra do totalizador).

### 6.2 Motor de cálculo puro

O `SimplesNacionalCalculoService` é descrito no código como serviço puro: recebe insumos já resolvidos e não acessa banco. Ele aplica três eixos:

1. **Tipo de receita bruta (`tpRBSN`)**  
   Define se receita compõe, fator de tributação, se é pendente/suspenso, se exige alíquota e descrição oficial. A receita bruta do item pode ser zero ou base, com regra parametrizada para inclusão do vIS por vigência.

2. **Matriz de regime**  
   Decide se calcula tributos, se gera IBS, e destino dos valores (devido x pendente/suspenso). Ex.: regime somente receita, CRT 2 sem geração de IBS neste endpoint, CRT 3 com pendências/suspensões conforme parametrização.

3. **Transformação de alíquotas por compra governamental**  
   Para entes 2/3/4, aplica pipeline sobre pIBSSN/pCBSSN usando fator de transição vigente. Pode haver redutor/deslocamento CBS->IBS conforme regras parametrizadas.

### 6.3 Fórmulas e política numérica

- Aritmética interna exata; arredondamento fiscal no valor publicado.
- Valores monetários do item: arredondados uma vez a 2 casas.
- Alíquotas: entram com precisão informada; cálculo pode usar precisão integral ou casas definidas pelo documento; saída usa formato definido (ex.: 3v2-4).
- `vBC` é apresentado como `vRBSNitem x fatorReceita` arredondado, mas o tributo segue a regra do serviço (cálculo sobre base/fator conforme implementação).
- Total do item soma valores fiscais devidos e, quando aplicável, IS repassado.
- `NAO_CALCULADO`: não é erro; retorna motivo e tributos parciais conforme contrato (ex.: `vRBSNitem`, `tpRBSN`).

### 6.4 Saída e observabilidade

- Resposta contém operação, itens e total; pode conter `resolucaoAliquotas` nos contratos novos.
- Estados por item incluem `CALCULADO`, `NAO_CALCULADO`, `NAO_IMPLEMENTADO`, `INCONSISTENCIA_ENTRADA`, `FALHA_TECNICA` (conforme enum do domínio).
- Erros são `VSN-*` com `pointer` JSON Pointer.
- `GET /calculadora/observabilidade/simples-nacional/erros?codigo=VSN-xxx` retorna descrição do erro.

## 7. Tabelas/áreas de dados mais relevantes

### 7.1 Regime Regular

| Área | Exemplos |
|---|---|
| Identificação geográfica | UF, município. |
| Nomenclaturas | NCM, NBS, vínculos NCM/NBS aplicáveis. |
| Classificação tributária | CST, cClassTrib, tratamento tributário, tratamento por classificação, fundamentação legal. |
| Alíquotas | alíquota padrão, referência, ad valorem, ad rem, redução, redutor compra gov, transferência CBS. |
| Documento fiscal | tipo DFe, vínculo tipo DFe x classificação, componentes base unificada. |
| Controle | versão da base de dados, migrações Flyway. |

### 7.2 Simples Nacional

| Área | Exemplos |
|---|---|
| Base compartilhada | mesmas tabelas de referência do regime regular (geradas pelos scripts Flyway do repo RR). |
| Regime Simples | tipo receita bruta, regime de apuração, enquadramento de regime, tipo DFe cálculo Simples. |
| Atividades | catálogo de atividades do Simples, vínculo atividade x tipo DFe, elegibilidade para CBS. |
| Alíquotas efetivas | tabelas/estruturas de linha de alíquotas por anexo, par com/sem redistribuição ISS, fator R, sublimite. |
| Compra governamental | transição de alíquota compra gov. |

## 8. Resumo prático para integração

- Use **Regime Regular** quando a operação for do regime geral e envolver CBS/IBS/IS, DF-e, base unificada e tabelas abertas.
- Use **Simples Nacional** quando a operação for de optante/hipótese do Simples Nacional e o cálculo for CBS/IBS com regras de CRT, atividade, tpRBSN e alíquotas efetivas do Simples.
- As duas APIs podem parecer semelhantes por fora, mas **não têm o mesmo contrato de entrada nem o mesmo motor de regra**.
- Antes de integrar, valide o Swagger da versão implantada: os repositórios evoluem e o contrato real pode incluir campos/endpoints além do resumo do README.
