<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Entities\SimplesNacional\AtividadeSimples;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Repositories\BaseDados;

/**
 * Consulta de atividades do Simples Nacional (GET /calculadora/simples-nacional/atividades):
 * disponibilidade pelos anexos configurados do contribuinte, modo do fator "r",
 * documentos admissíveis e compatibilidade com o cClassTrib.
 */
class AtividadeSimplesService
{
    const ANEXOS = ['I', 'II', 'III', 'IV', 'V'];
    /** modoFatorR */
    const NAO_APLICAVEL = 'NAO_APLICAVEL';
    const OPCIONAL = 'OPCIONAL';
    const OBRIGATORIO = 'OBRIGATORIO';
    const INDISPONIVEL = 'INDISPONIVEL';

    /** @var BaseDados */
    private $base;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
    }

    /**
     * @param string[]|null $anexosConfigurados anexos em que o contribuinte tem alíquota (nulo = todos)
     * @param int|null $tpDoc filtra admissibilidade no documento
     * @param string|null $cClassTrib verifica compatibilidade (atividade não tributável x tpRBSN)
     * @return array[] uma linha por atividade, no formato da API oficial
     */
    public function listar(string $data, ?array $anexosConfigurados = null, ?int $tpDoc = null, ?string $cClassTrib = null): array
    {
        if ($tpDoc !== null && !$this->base->linhasPor('TIPO_DFE', 'TPDF_TIPO', $tpDoc)) {
            throw new ValidacaoException("Tipo de documento fiscal desconhecido: '{$tpDoc}'. Não há linha na TIPO_DFE com TPDF_TIPO correspondente.", 'VAL-009', 'tpDoc');
        }
        $vedado = null;
        if ($cClassTrib !== null && trim($cClassTrib) !== '') {
            $vigentes = $this->base->classificacoesSimples(trim($cClassTrib), $data);
            if (!$vigentes) {
                throw new ValidacaoException("Código de classificação tributária desconhecido ou fora de vigência: '{$cClassTrib}'. Informe um cClassTrib do grupo da CBS vigente na data de referência.", 'VAL-009', 'cClassTrib');
            }
            $tipo = $this->base->tipoReceitaBruta((int) $vigentes[0]->getTpRBSN(), $data);
            if ($tipo === null) {
                throw new ValidacaoException("Não há parametrização de efeito vigente para o tipo de receita bruta do cClassTrib '{$cClassTrib}' na data de referência.", 'VAL-009', 'cClassTrib');
            }
            $vedado = $tipo->isVedadoNaoTributavel();
        }
        $resultado = [];
        $atividades = $this->base->atividadesSimples($data);
        usort($atividades, function (AtividadeSimples $a, AtividadeSimples $b) {
            return $a->getOrdem() <=> $b->getOrdem();
        });
        foreach ($atividades as $atividade) {
            $resultado[] = $this->linha($atividade, $data, $anexosConfigurados, $tpDoc, $vedado);
        }
        return $resultado;
    }

    /** @return array|null */
    public function buscar(string $codigo, string $data, ?int $tpDoc = null, ?string $cClassTrib = null)
    {
        foreach ($this->listar($data, null, $tpDoc, $cClassTrib) as $linha) {
            if ($linha['codigo'] === $codigo) {
                return $linha;
            }
        }
        return null;
    }

    private function linha(AtividadeSimples $atividade, string $data, ?array $configurados, ?int $tpDoc, ?bool $vedado): array
    {
        $sem = $atividade->getAnexoSemFatorR();
        $com = $atividade->getAnexoComFatorR();
        $configurados = $configurados === null ? self::ANEXOS : array_map('strtoupper', $configurados);
        $possiveis = array_values(array_filter(self::ANEXOS, function ($a) use ($sem, $com) {
            return $a === $sem || $a === $com;
        }));
        $faltantes = array_values(array_diff($possiveis, $configurados));
        $disponivelAnexos = !$possiveis || count($faltantes) < count($possiveis);
        if ($com === null) {
            $modo = self::NAO_APLICAVEL;
        } elseif (in_array($com, $configurados, true)) {
            $modo = in_array($sem, $configurados, true) ? self::OPCIONAL : self::OBRIGATORIO;
        } else {
            $modo = self::INDISPONIVEL;
        }
        $tpDocs = [];
        $tipos = $this->base->tabela('TIPO_DFE');
        foreach ($this->base->linhasPor('TIPO_DFE_ATIVIDADE_SIMPLES_NACIONAL', 'TDAS_ATSN_ID', $atividade->getId()) as $v) {
            $inicio = substr((string) $v['TDAS_INICIO_VIGENCIA'], 0, 10);
            $fim = $v['TDAS_FIM_VIGENCIA'];
            if ($inicio <= $data && ($fim === null || substr($fim, 0, 10) >= $data) && isset($tipos[$v['TDAS_TPDF_ID']])) {
                $tpDocs[] = (int) $tipos[$v['TDAS_TPDF_ID']]['TPDF_TIPO'];
            }
        }
        sort($tpDocs);
        $tpDocs = array_map('strval', $tpDocs);
        $admissivel = $tpDoc === null ? null : in_array((string) $tpDoc, $tpDocs, true);
        $compativel = $vedado === null ? null : !($vedado && $atividade->isNaoTributavel());
        return [
            'codigo' => $atividade->getCodigo(),
            'ordem' => $atividade->getOrdem(),
            'descricao' => $atividade->getDescricao(),
            'anexoSemFatorR' => $sem,
            'anexoComFatorR' => $com,
            'sujeitaFatorR' => $com !== null,
            'rotuloAnexo' => $atividade->getRotulo(),
            'rotuloCurtoAnexo' => $atividade->getRotuloCurto(),
            'disponivel' => $disponivelAnexos && $admissivel !== false && $compativel !== false,
            'anexosFaltantes' => $faltantes,
            'modoFatorR' => $modo,
            'tpDocsAdmissiveis' => $tpDocs,
            'admissivelNoDocumento' => $admissivel,
            'compativelComClassTrib' => $compativel,
        ];
    }
}
