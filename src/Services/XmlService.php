<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Exceptions\CalculoException;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Responses\RegimeRegular\ResultadoOperacao;

/**
 * Geração e validação dos grupos de tributação (IBS/CBS/IS) no leiaute de cada
 * DF-e (XmlService/XMLController do regime regular).
 *
 * A geração é em PHP puro: a ordem dos elementos vem dos XSDs oficiais,
 * pré-compilados em src/Resources/xml/<documento>.php (bin/compilar-xsd.py).
 * A validação contra XSD usa ext-dom (DOMDocument::schemaValidate).
 */
class XmlService
{
    const NFE = 'nfe';
    const NFCE = 'nfce';
    const NFSE = 'nfse';
    const CTE = 'cte';
    const CTE_SIMPLIFICADO = 'cte-simplificado';
    const BPE = 'bpe';
    const BPE_TM = 'bpe-tm';
    const NF3E = 'nf3e';

    const GRUPO = 'grupo';
    const NOTA = 'nota';

    /** Documento => [descrição, versão do leiaute, gera XML, valida XML]. */
    const DOCUMENTOS = [
        self::NFE => ['NFe', 'v1.36', true, true],
        self::NFCE => ['NFCe', 'v1.36', true, true],
        self::NFSE => ['NFSe', 'v1.01.03 - NT004', false, true],
        self::CTE => ['CTe', 'v1.14a', true, true],
        self::CTE_SIMPLIFICADO => ['CTe Simplificado', 'v1.14a', true, true],
        self::BPE => ['BPe', 'v1.14a', true, true],
        self::BPE_TM => ['BPeTM', 'v1.14a', true, true],
        self::NF3E => ['NF3E', 'v1.14a', true, true],
    ];

    /** @var string */
    private $diretorio;
    /** @var array<string, array> */
    private $mapas = [];

    public function __construct(?string $diretorio = null)
    {
        $this->diretorio = rtrim($diretorio ?: __DIR__ . '/../Resources/xml', '/\\');
    }

    /** Documentos que admitem geração. @return string[] */
    public static function documentosGeracao(): array
    {
        return array_keys(array_filter(self::DOCUMENTOS, function ($d) {
            return $d[2];
        }));
    }

    /** Documentos que admitem validação. @return string[] */
    public static function documentosValidacao(): array
    {
        return array_keys(array_filter(self::DOCUMENTOS, function ($d) {
            return $d[3];
        }));
    }

    /**
     * Gera o XML dos grupos de tributação do documento a partir do resultado do cálculo.
     *
     * @param ResultadoOperacao|array $roc resultado do cálculo ou ROC no formato JSON da API
     */
    public function gerar($roc, string $documento): string
    {
        if (!isset(self::DOCUMENTOS[$documento]) || !self::DOCUMENTOS[$documento][2]) {
            throw new ValidacaoException("Tipo de documento não suportado para geração de XML: {$documento}. Aceitos: " . implode(', ', self::documentosGeracao()) . '.', 'REG-024', 'tipo');
        }
        if ($roc instanceof ResultadoOperacao) {
            $roc = $roc->toArray();
        }
        if (!is_array($roc)) {
            throw new ValidacaoException('gerarXml espera o resultado de calcularRegimeRegular() (ResultadoOperacao) ou o ROC em array.', 'REG-024', 'roc');
        }
        $objetos = [];
        foreach (isset($roc['objetos']) ? $roc['objetos'] : [] as $objeto) {
            if (isset($objeto['tribCalc'])) {
                $objetos[] = $objeto;
            }
        }
        if (!$objetos) {
            throw new ValidacaoException('ROC deve conter ao menos um objeto calculado.', 'REG-024', 'objetos');
        }
        $total = isset($roc['total']['tribCalc']) ? $roc['total']['tribCalc'] : null;
        $ide = isset($roc['oper']['gCompraGov']) ? ['gCompraGov' => $roc['oper']['gCompraGov']] : null;
        $unico = in_array($documento, [self::CTE, self::CTE_SIMPLIFICADO, self::BPE, self::BPE_TM], true);
        if ($unico && count($objetos) > 1) {
            throw new ValidacaoException("O documento {$documento} admite apenas um item no ROC.", 'REG-024', 'objetos');
        }
        if (!$unico && $total === null) {
            throw new ValidacaoException('Total do ROC não informado.', 'REG-024', 'total');
        }

        switch ($documento) {
            case self::NFE:
            case self::NFCE:
                $dados = [
                    'ide' => $documento === self::NFE ? $ide : null,
                    'det' => array_map(function ($o) {
                        return ['@nItem' => (string) $o['nObj'], 'imposto' => $o['tribCalc']];
                    }, $objetos),
                    'total' => $total,
                ];
                break;
            case self::CTE:
            case self::CTE_SIMPLIFICADO:
            case self::BPE:
                $dados = ['ide' => $ide, 'imp' => ['IBSCBS' => $objetos[0]['tribCalc']['IBSCBS']]];
                break;
            case self::BPE_TM:
                $dados = [
                    'ide' => $ide,
                    'detBPeTM' => [['det' => [['@nViagem' => (string) $objetos[0]['nObj'], 'imp' => $objetos[0]['tribCalc']]]]],
                    'total' => $total,
                ];
                break;
            default: // NF3e
                $dados = [
                    'ide' => $ide,
                    'NFdet' => [['det' => array_map(function ($o) {
                        return ['@nItem' => (string) $o['nObj'], 'detItem' => ['imposto' => $o['tribCalc']]];
                    }, $objetos)]],
                    'total' => $total,
                ];
        }
        $mapa = $this->mapa($documento);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= $this->elemento($mapa, $mapa['raiz'], $mapa['tipoRaiz'], $dados, 0, $mapa['namespace']);
        return $xml;
    }

    /**
     * Valida o XML contra o XSD oficial (subtipo 'grupo' = só os grupos de
     * tributação; 'nota' = documento completo). Requer ext-dom.
     *
     * @throws ValidacaoException com a linha/coluna do primeiro erro
     */
    public function validar(string $xml, string $documento, string $subtipo = self::GRUPO): bool
    {
        if (!isset(self::DOCUMENTOS[$documento]) || !self::DOCUMENTOS[$documento][3]) {
            throw new ValidacaoException("Tipo de documento não suportado para validação: {$documento}.", 'REG-024', 'tipo');
        }
        if (!in_array($subtipo, [self::GRUPO, self::NOTA], true)) {
            throw new ValidacaoException("Subtipo inválido: {$subtipo} (grupo ou nota).", 'REG-024', 'subtipo');
        }
        if (!class_exists('DOMDocument')) {
            throw new CalculoException('A validação de XML requer a extensão ext-dom do PHP.', 'CAL-999');
        }
        $xsd = $this->diretorio . "/xsd/{$documento}/{$subtipo}.xsd";
        $anterior = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $dom = new \DOMDocument();
            if (!@$dom->loadXML($xml)) {
                throw $this->erroXml('XML mal formado');
            }
            if (!$dom->schemaValidate($xsd)) {
                throw $this->erroXml('XML inválido');
            }
            return true;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($anterior);
        }
    }

    private function erroXml(string $padrao): ValidacaoException
    {
        $erros = libxml_get_errors();
        if (!$erros) {
            return new ValidacaoException($padrao, 'REG-024', 'xml');
        }
        $e = $erros[0];
        return new ValidacaoException(sprintf('Erro na linha %d, coluna %d: %s', $e->line, $e->column, trim($e->message)), 'REG-024', 'xml');
    }

    private function mapa(string $documento): array
    {
        if (!isset($this->mapas[$documento])) {
            $this->mapas[$documento] = require $this->diretorio . "/{$documento}.php";
        }
        return $this->mapas[$documento];
    }

    private function elemento(array $mapa, string $nome, ?string $tipo, $valor, int $nivel, ?string $namespace = null): string
    {
        $pad = str_repeat('  ', $nivel);
        if ($tipo === null || !isset($mapa['tipos'][$tipo])) {
            if (is_array($valor)) {
                return '';
            }
            return $pad . '<' . $nome . '>' . self::escapar($valor) . '</' . $nome . ">\n";
        }
        $estrutura = $mapa['tipos'][$tipo];
        $atributos = $namespace !== null ? ' xmlns="' . $namespace . '"' : '';
        foreach ($estrutura['atributos'] as $atributo) {
            if (isset($valor['@' . $atributo])) {
                $atributos .= ' ' . $atributo . '="' . self::escapar($valor['@' . $atributo]) . '"';
            }
        }
        $conteudo = '';
        foreach ($estrutura['filhos'] as $filho) {
            list($nomeFilho, $tipoFilho) = $filho;
            if (!is_array($valor) || !array_key_exists($nomeFilho, $valor) || $valor[$nomeFilho] === null) {
                continue;
            }
            $v = $valor[$nomeFilho];
            $lista = is_array($v) && $v !== [] && array_keys($v) === range(0, count($v) - 1);
            foreach ($lista ? $v : [$v] as $item) {
                $conteudo .= $this->elemento($mapa, $nomeFilho, $tipoFilho, $item, $nivel + 1);
            }
        }
        if ($conteudo === '') {
            return $pad . '<' . $nome . $atributos . "/>\n";
        }
        return $pad . '<' . $nome . $atributos . ">\n" . $conteudo . $pad . '</' . $nome . ">\n";
    }

    private static function escapar($valor): string
    {
        if (is_bool($valor)) {
            $valor = $valor ? 'true' : 'false';
        }
        return htmlspecialchars((string) $valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
