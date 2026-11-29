# Documentação - Gerador DANFSe (`calculadora-rtc-gerador-danfse`)

## 1. Visão geral

| Aspecto | Detalhe |
|---|---|
| Repositório | `ReceitaFederal/calculadora-rtc-gerador-danfse` |
| Objetivo | Gerar o **DANFSe em PDF** a partir do **XML bruto de uma NFS-e nacional** |
| Tipo de entrega | Serviço HTTP em Go + artefato WebAssembly (WASM) para navegador |
| Linguagem / runtime | Go 1.27+ |
| Framework HTTP | Echo v5 |
| Geração de PDF | Biblioteca `folio` (renderização direta, sem HTML/navegador) |
| Documentação API | Swagger em `/api/swagger-ui/index.html` |
| Porta padrão | `8080` (`SERVER_PORT`) |

O serviço **não calcula tributos**. Ele recebe o XML da NFS-e já existente, valida/prepara os dados, enriquece informações de localidade e renderiza o documento auxiliar DANFSe em PDF.

## 2. Endpoints e contratos

### 2.1 Geração de PDF

- **Método/rota**: `POST /api/danfse`
- **Consumes**: `application/xml`
- **Produces**: `application/pdf` em sucesso; `application/json` em erro
- **Body**: XML completo da NFS-e nacional, com elemento raiz `NFSe`.

#### Parâmetros de query

| Parâmetro | Tipo | Padrão | Descrição |
|---|---:|:---:|---|
| `stc` | string/enum `0,1,2` | `0` | Situação da nota: `0`=Válida, `1`=Substituída, `2`=Cancelada. Controla a marca d'água. |
| `canhoto` | bool | `true` | Exibe canhoto/recibo no PDF. Ausente ou `true` habilita; `false` oculta. |

#### Exemplo

```bash
curl -X POST "http://localhost:8080/api/danfse?stc=0&canhoto=true" \
  -H "Content-Type: application/xml" \
  --data-binary @nfse.xml \
  -o danfse.pdf
```

#### Respostas

| Status | Conteúdo | Observação |
|---:|---|---|
| `200` | arquivo PDF (`danfse.pdf`) | `Content-Disposition: attachment; filename="danfse.pdf"` |
| `400` | `ErroResponse` JSON | Entrada inválida detectada, XML vazio, parâmetros inválidos, falha de preparação/renderização tratada como `400` no fluxo atual |
| `5xx` | `ErroResponse` genérico | Tratado pelo handler centralizado; mensagem interna não é exposta |

`ErroResponse`:

```json
{
  "sucesso": false,
  "mensagem": "Mensagem informativa",
  "content": {}
}
```

### 2.2 Health checks

| Endpoint | Sucesso | Falha | Uso |
|---|---|---|---|
| `GET /health/live` | `200 {"status":"ok"}` | - | Processo de pé; não checa dependências externas nem gera PDF |
| `GET /health/ready` | `200 {"status":"ok"}` | `503 {"status":"unavailable"}` | Pronto para receber tráfego; readiness fica `false` antes do graceful shutdown |

## 3. Dados de entrada usados pelo gerador

### 3.1 Fonte principal

A fonte principal é o **XML da NFS-e** (`NFSe/infNFSe/...`). O parser usa `encoding/xml` para popular `models.NFSe` e estruturas associadas.

Campos relevantes extraídos (visão funcional, não exaustiva):

| Grupo | Campos principais usados |
|---|---|
| Identificação NFSe | `infNFSe/@Id`, `nNFSe`, `dhProc`, `cStat`, `ambGer`, `cLocIncid`, `qrcode` (recalculado) |
| DPS | `DPS/infDPS/@Id`, `nDPS`, `serie`, `dhEmi`, `dCompet`, `tpEmit`, `tpAmb` |
| Emitente/Prestador | CNPJ/CPF/NIF, IM, nome/fantasia, telefone, email, endereço, regime tributário Simples Nacional |
| Tomador | identificação, contato, endereço nacional/exterior |
| Intermediário | identificação, contato, endereço |
| Destinatário | dentro de `DPS/infDPS/IBSCBS/dest` quando presente |
| Serviço | `cServ` (cTribNac, cTribMun, xDescServ, cNBS), local prestação, obra, evento, informações complementares, itens de pedido |
| Valores | valores do serviço, descontos, deduções/reduções, tributos municipais/federais, totais |
| IBS/CBS | CST/cClassTrib, localidade de incidência, bases, alíquotas, valores UF/Mun/CBS, totais |
| Substituição | `subst/chSubstda` |

### 3.2 Dados auxiliares embutidos

- **Catálogo de localidades**: `internal/domain/localidade/localidades_generated.go`, gerado por `cmd/gen-localidades` a partir de JSON. Fornece resolução de município/UF por código IBGE.
- **Labels e layout**: constantes no renderer para textos fixos do DANFSe.
- **Assets**: logo embutida em `internal/renderer/assets/logo-nfse.png`.
- **Regras de apresentação**: mapeamentos de enums/códigos para descrições legíveis em `internal/domain/presentation/danfse_format.go`.

### 3.3 Dados não usados como fonte de cálculo tributário

O serviço não consulta banco externo, não chama APIs da Receita para cálculo e não recalcula CBS/IBS/ISS como calculadora fiscal. Ele formata/exibe valores presentes no XML e calcula apenas campos de apresentação/apoio derivados, como exclusões/reduções de BC para exibição e truncamentos de texto.

## 4. Como funciona a geração do PDF

### 4.1 Fluxo HTTP

1. **Entrada HTTP** (`DanfseController.GerarPdf`):
   - Lê `stc` (`0/1/2`, default `0`).
   - Lê `canhoto` (`true/false`, default `true`).
   - Lê body bruto como XML; rejeita body vazio.
2. **Serviço de aplicação** (`ServicoGeracaoPdfDanfseDireto.Executar`):
   - prepara NFSe;
   - mapeia para documento de apresentação;
   - aplica `Canhoto.Visivel`;
   - renderiza PDF.
3. **Resposta**: PDF binário com `Content-Type: application/pdf`.

### 4.2 Preparação do XML/NFSe (`ServicoPreparacaoDanfse`)

1. **Marca d'água por situação**: `CANCELADA`, `SUBSTITUÍDA` ou vazia.
2. **Validações de entrada**:
   - XML vazio -> erro.
   - Tamanho acima do limite -> erro (`MaxXMLInputSize` padrão 5 MiB; configurável no HTTP até 32 MiB).
   - Sanitiza `&` não escapado com `SanitizarAmpersand`, preservando entidades XML válidas.
   - Revalida tamanho após sanitização.
   - Rejeita `DOCTYPE`/`ENTITY` antes do unmarshal (`ErrXMLContainsDTD`).
3. **Unmarshal** para `models.NFSe`.
4. **Validações mínimas**:
   - raiz deve ser `NFSe`;
   - `infNFSe/@Id` não pode ser vazio.
5. **QR Code/consulta pública**:
   - monta URL fixa: `https://www.nfse.gov.br/ConsultaPublica/?tpc=1&chave=<Id sem NFS>`.
6. **Enriquecimento de municípios**:
   - resolve nome/UF por código IBGE para local de incidência, emitente, tomador, destinatário, intermediário, localidade IBS/CBS e local de prestação.
   - códigos inválidos ou não encontrados geram log e deixam campo sem enriquecimento correspondente.
7. **Cálculos de apoio para exibição**:
   - `VExclusoesReducoesBC = vDescIncond + vISSQN + vCalcDR + vCalcReeRepRes(IBSCBS) + vPis + vCofins` (quando presentes).
8. **Textos complementares e limites**:
   - monta descrição e informações complementares;
   - preserva originais (`TextoDescServOriginal`, `TextoComplOriginal`);
   - aplica truncamento com reticências respeitando limites (descrição ~1300, info compl. ~2000, regra especial preservando linha de totais de tributos).

### 4.3 Mapeamento para documento de apresentação (`ServicoApresentacaoDanfse`)

Converte `models.NFSe` em `presentation.DocumentoDanfse`, um DTO puro de apresentação, sem dependência de Folio/XML. Inclui:

- cabeçalho, acesso/chave QR, emitente, tomador, destinatário, intermediário;
- serviço prestado;
- tributações municipal/federal/IBS-CBS;
- totais;
- informações complementares;
- canhoto.

Aplica formatação brasileira (datas, moeda, percentual, CPF/CNPJ, CEP, telefone), mapeamentos de códigos (`tpEmit`, `cStat`, finalidade, Simples Nacional, ISSQN, retenções etc.) e regras de supressão/mensagens quando partes não estão presentes.

### 4.4 Renderização PDF (`renderer.Renderer`)

- Usa `folio` para criar documento A4.
- Embute logo NFSe.
- Desenha marca d'água quando aplicável.
- Monta layout de página única com seções fixas/ajustáveis (cabeçalho, chave/QR, partes, serviço, tributações, totais, informações complementares, canhoto).
- Faz truncamento/medição de linhas para caber no layout.
- Escreve PDF em modo determinístico (`Deterministic: true`).

## 5. Segurança e validação da entrada

| Controle | Comportamento |
|---|---|
| Limite de tamanho | Padrão 5 MiB (`MaxXMLInputSize`); HTTP configurável por `XML_MAX_SIZE_BYTES`, teto 32 MiB (`MaxXMLInputSizeLimit`) |
| Body limit HTTP | Aplicado no router Echo com o mesmo limite configurado |
| Sanitização `&` | `SanitizarAmpersand` escapa `&` não entidade, mantendo compatibilidade com XML legado |
| Rejeição DTD/ENTITY | `RejectDTDAndEntities` bloqueia declarações `DOCTYPE`/`ENTITY` antes do parse |
| Validação estrutural mínima | Raiz `NFSe` e `infNFSe/@Id` obrigatório |
| Correlação/logs | `X-Request-ID` do cliente é descartado; servidor gera ID próprio; logs não incluem XML/PDF/query/auth/fiscais |
| Erros 5xx | Mensagem genérica, sem vazar `err.Error()` |

## 6. Configuração

| Variável | Padrão | Descrição |
|---|---:|---|
| `SERVER_PORT` | `8080` | Porta HTTP |
| `LOG_LEVEL` | `info` | `debug`, `info`, `warn`, `error` |
| `XML_MAX_SIZE_BYTES` | `5242880` | Limite do XML em bytes; rejeita zero/negativo/não numérico/>32 MiB |

Telemetria OTel é opt-in por variáveis `OTEL_*`:

| Variável | Padrão | Efeito |
|---|---:|---|
| `OTEL_SDK_DISABLED` | `true` | `false` habilita SDK OTel |
| `OTEL_SERVICE_NAME` | `danfse-service` | Nome do serviço |
| `OTEL_TRACES_EXPORTER` | `otlp` | `otlp` ou `none` |
| `OTEL_METRICS_EXPORTER` | `otlp` | `otlp` ou `none` |
| `OTEL_EXPORTER_OTLP_ENDPOINT` | `http://localhost:4318` | Endpoint OTLP HTTP/protobuf |
| `OTEL_EXPORTER_OTLP_TRACES_ENDPOINT` | base + `/v1/traces` | Endpoint específico de traces |
| `OTEL_EXPORTER_OTLP_METRICS_ENDPOINT` | base + `/v1/metrics` | Endpoint específico de métricas |
| `OTEL_EXPORTER_OTLP_HEADERS` | - | Headers separados por vírgula |
| `OTEL_EXPORTER_OTLP_TIMEOUT` | `10000` | Timeout em ms |

Configuração OTel inválida com SDK habilitado falha o startup; falhas de exportação são assíncronas e não derrubam requisições.

## 7. Observabilidade e operação

- **Logs**: JSON estruturado em stderr, via `slog` + `echo` RequestLogger. Um evento de conclusão por requisição (`request_completed`) com `request_id`, `method`, `route`, `status`, `duration`, e opcionalmente `trace_id/span_id/error_type`.
- **Health probes**: `/health/live` e `/health/ready`. Probes são logados em nível debug com `kind=probe`.
- **Graceful shutdown**: ao receber SIGINT/SIGTERM, marca readiness como não pronta, aguarda requisições em voo com timeout, encerra HTTP e faz flush bounded da telemetria.
- **OTel opcional**: instrumentação HTTP/tracing/métricas OTLP HTTP/protobuf; exclui `/health/*`.

## 8. Arquitetura interna

### 8.1 Camadas principais

| Camada | Responsabilidade | Principais arquivos/pacotes |
|---|---|---|
| Entrada HTTP | bootstrap, rotas, middleware, health, erros, Swagger | `cmd/danfse/main.go`, `internal/controller/*` |
| Composição | wiring manual de dependências | `internal/app/application.go`, `internal/app/pdf_application.go` |
| Serviço | preparação, apresentação e orquestração de geração | `internal/service/*` |
| Domínio | modelos XML, enums, apresentação, localidades, utils | `internal/domain/*` |
| Renderização | layout e desenho direto do PDF | `internal/renderer/*` |
| Config/telemetria | env, OTel | `internal/config/*`, `internal/telemetry/*` |
| WASM | entrada navegador, API JS `danfseWasm` | `cmd/danfse-wasm/main.go` |

### 8.2 Decisões arquiteturais (ADRs)

- **ADR001**: arquitetura modular e composição explícita, sem container de DI.
- **ADR002**: catálogo de localidades gerado e mantido em memória.
- **ADR003**: renderização direta de PDF com Folio, sem HTML/navegador.
- **ADR004**: interface HTTP com Echo e tratamento centralizado de erros.
- **ADR005**: núcleo compartilhado entre HTTP e WebAssembly.
- **ADR006**: validação/proteção da entrada XML (tamanho, DTD/ENTITY, sanitização de `&`).
- **ADR007**: observabilidade com logs JSON, health checks e OTel opcional.

## 9. WebAssembly (WASM)

O build WASM expõe um objeto global `danfseWasm`:

```js
globalThis.danfseWasm = {
  ready: boolean,
  error: string,
  gerarPdf: (requestJson: string) => { pdf: base64, size: number } | { error: string }
}
```

Contrato de entrada (`JSON.stringify`):

```json
{
  "xml": "<NFSe>...</NFSe>",
  "stc": 0,
  "canhoto": true
}
```

Regras WASM:
- `xml` obrigatório.
- limite de entrada: 5 MiB (`MaxXMLInputSize`).
- `stc` válido: 0,1,2.
- `canhoto` default `true`.
- reutiliza renderer/apresentador; resolve municípios pelo catálogo gerado.

Build:

```bash
task build-wasm
```

Gera `bin/danfse.wasm` e `bin/wasm_exec.js`.

## 10. Build, teste e execução

```bash
# executar
task run
# ou
go run ./cmd/danfse

# testes
task test
# ou
go test -race -count=1 ./...

# cobertura
task coverage

# build binário
task build

# swagger
task swagger

# docker
task docker
# ou
docker build -t danfse-go .
docker run -p 8080:8080 danfse-go:latest
```

## 11. Limites e observações importantes

- O serviço gera o DANFSe **a partir dos dados do XML**; não substitui validação fiscal/autorização da NFS-e.
- A classificação fina 4xx/5xx no fluxo de geração é apontada no README como melhoria futura; hoje muitas falhas do processamento retornam 400.
- O layout é otimizado para DANFSe de página única conforme implementação atual do renderer; mudanças visuais exigem ajuste manual no layout.
- O catálogo de localidades é gerado/embutido; para atualizar, usar `task generate-localidades`.
- Swagger/OpenAPI deve ser tratado como contrato da versão executada; regenerar com `task swagger` após mudanças de anotação.
