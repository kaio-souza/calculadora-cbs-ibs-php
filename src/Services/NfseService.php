<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Entities\Nfse\IndicadorOperacao;
use CalculadoraCbsIbs\Entities\Nfse\SituacaoClassificacao;
use CalculadoraCbsIbs\Enums\LocalFornecimento;
use CalculadoraCbsIbs\Enums\LocalIncidencia;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;
use CalculadoraCbsIbs\Repositories\BaseDados;
use CalculadoraCbsIbs\Requests\BaseCalculo\BaseCalculoServicoNfse;

/**
 * Funcionalidades específicas da NFS-e (NfseService do regime regular):
 * base de cálculo de serviço, indicador de operação (cIndOp), locais de
 * fornecimento/incidência e pares CST/cClassTrib admitidos por NBS.
 */
class NfseService
{
    const ANO_INICIO_CBS_IBS = 2026;
    const ANO_EXTINCAO_PIS_COFINS = 2027;
    const ANO_EXTINCAO_ISS = 2033;
    const CCLASSTRIB_FALLBACK = '000001';

    /** @var BaseDados */
    private $base;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
    }

    public function baseCalculo(BaseCalculoServicoNfse $entrada): Decimal
    {
        $ano = $entrada->getAnoFatoGerador();
        if ($ano < self::ANO_INICIO_CBS_IBS) {
            throw new ValidacaoException('O ano do fato gerador deve ser ' . self::ANO_INICIO_CBS_IBS . ' ou superior', 'REG-024', 'anoFatoGerador');
        }
        foreach ([[['COFINS' => 'cofins', 'PIS' => 'pis'], self::ANO_EXTINCAO_PIS_COFINS], [['ISS' => 'iss'], self::ANO_EXTINCAO_ISS]] as $regra) {
            if ($ano < $regra[1]) {
                continue;
            }
            $informados = [];
            foreach ($regra[0] as $nome => $campo) {
                if (!$entrada->obterOuZero($campo)->isZero()) {
                    $informados[] = $nome;
                }
            }
            if ($informados) {
                throw new ValidacaoException("Os seguintes campos não podem ser informados a partir de {$regra[1]}: " . implode(', ', $informados), 'REG-024');
            }
        }
        $base = $entrada->getValorServico();
        foreach (BaseCalculoServicoNfse::NAO_INTEGRAM as $campo) {
            $base = $base->sub($entrada->obterOuZero($campo));
        }
        if ($base->isNegative()) {
            throw new ValidacaoException('Base de cálculo não pode ser negativa. Valores que não integram a base são maiores que o valor do serviço.', 'REG-024');
        }
        return $base;
    }

    /**
     * A combinação NBS x cClassTrib x cIndOp (x código de tributação nacional) existe na tabela oficial?
     *
     * @param string|null $cTribNac código de tributação nacional (LC 116) com 4 ou 6 dígitos
     */
    public function validarIndicadorOperacao(string $nbs, string $cClassTrib, string $cIndOp, ?string $cTribNac, string $data): bool
    {
        Validador::codigo($nbs, 'nbs', 9);
        Validador::codigo($cClassTrib, 'cClassTrib', 6);
        Validador::codigo($cIndOp, 'cIndOp', 6);
        if ($cTribNac !== null && !preg_match('/^(\d{4}|\d{6})$/', $cTribNac)) {
            throw new ValidacaoException('O campo cTribNac deve conter exatamente 4 ou 6 dígitos numéricos', 'VAL-009', 'cTribNac');
        }
        $tribNac = self::formatarCTribNac($cTribNac);
        $classificacoes = $this->base->tabela('CLASSIFICACAO_TRIBUTARIA');
        $indicadores = $this->base->tabela('INDICADOR_OPERACAO_IBS_CBS');
        foreach ($this->linhasNbs($nbs) as $c) {
            $ct = isset($classificacoes[$c['CNIL_CLTR_ID']]) ? $classificacoes[$c['CNIL_CLTR_ID']] : null;
            $io = isset($indicadores[$c['CNIL_IOIC_ID']]) ? $indicadores[$c['CNIL_IOIC_ID']] : null;
            if ($ct === null || $io === null || $ct['CLTR_CD'] !== $cClassTrib || (string) $io['IOIC_CD'] !== $cIndOp) {
                continue;
            }
            if ($tribNac !== null && $c['CNIL_LSLC_CD'] !== $tribNac) {
                continue;
            }
            if (self::vigente($c['CNIL_INICIO_VIGENCIA'], $c['CNIL_FIM_VIGENCIA'], $data)) {
                return true;
            }
        }
        return false;
    }

    /** Local de fornecimento e de incidência do cIndOp. */
    public function localOperacao(string $cIndOp, string $data): IndicadorOperacao
    {
        foreach ($this->base->tabela('INDICADOR_OPERACAO_IBS_CBS') as $io) {
            if ((string) $io['IOIC_CD'] === $cIndOp && self::vigente($io['IOIC_INICIO_VIGENCIA'], $io['IOIC_FIM_VIGENCIA'], $data)) {
                return IndicadorOperacao::fromRow($io);
            }
        }
        throw new ValidacaoException("Indicador de operação {$cIndOp} não encontrado em {$data}.", 'REG-024', 'cIndOp');
    }

    /**
     * Indicadores de operação vigentes; com NBS, só os vinculados a ela (se houver).
     *
     * @return IndicadorOperacao[]
     */
    public function indicadoresOperacao(string $data, ?string $nbs = null): array
    {
        $indicadores = $this->base->tabela('INDICADOR_OPERACAO_IBS_CBS');
        if ($nbs !== null && $nbs !== '') {
            if ($this->base->nbs($nbs, $data) === null) {
                throw new ValidacaoException("NBS {$nbs} não encontrada ou não vigente em {$data}.", 'REG-003', 'nbs');
            }
            $resultado = [];
            foreach ($this->linhasNbs($nbs) as $c) {
                $io = isset($indicadores[$c['CNIL_IOIC_ID']]) ? $indicadores[$c['CNIL_IOIC_ID']] : null;
                if ($io === null || $io['IOIC_TIPO_OPERACAO'] === null
                    || !self::vigente($io['IOIC_INICIO_VIGENCIA'], $io['IOIC_FIM_VIGENCIA'], $data)
                    || !self::vigente($c['CNIL_INICIO_VIGENCIA'], $c['CNIL_FIM_VIGENCIA'], $data)) {
                    continue;
                }
                $item = IndicadorOperacao::fromRow($io, $c);
                $resultado[json_encode($item->toArray())] = $item;
            }
            if ($resultado) {
                $resultado = array_values($resultado);
                usort($resultado, function (IndicadorOperacao $a, IndicadorOperacao $b) {
                    return strcmp($a->getCodigo(), $b->getCodigo());
                });
                return $resultado;
            }
        }
        $resultado = [];
        foreach ($indicadores as $io) {
            if ($io['IOIC_TIPO_OPERACAO'] !== null && self::vigente($io['IOIC_INICIO_VIGENCIA'], $io['IOIC_FIM_VIGENCIA'], $data)) {
                $resultado[] = IndicadorOperacao::fromRow($io);
            }
        }
        usort($resultado, function (IndicadorOperacao $a, IndicadorOperacao $b) {
            return strcmp($a->getCodigo(), $b->getCodigo());
        });
        return $resultado;
    }

    /** @return array<int, string> código => descrição */
    public function locaisFornecimento(?int $codigo = null): array
    {
        return self::filtrarLocais(LocalFornecimento::DESCRICOES, $codigo, 'LocalFornecimento');
    }

    /** @return array<int, string> código => descrição */
    public function locaisIncidencia(?int $codigo = null): array
    {
        return self::filtrarLocais(LocalIncidencia::DESCRICOES, $codigo, 'LocalIncidencia');
    }

    /**
     * Pares CST x cClassTrib admitidos para a NBS (fallback: 000001).
     *
     * @return SituacaoClassificacao[]
     */
    public function situacoesClassificacoesPorNbs(string $nbs, string $data): array
    {
        if ($this->base->nbs($nbs, $data) === null) {
            throw new ValidacaoException("NBS {$nbs} não encontrada ou não vigente em {$data}.", 'REG-003', 'nbs');
        }
        $classificacoes = $this->base->tabela('CLASSIFICACAO_TRIBUTARIA');
        $situacoes = $this->base->tabela('SITUACAO_TRIBUTARIA');
        $resultado = [];
        foreach ($this->linhasNbs($nbs) as $c) {
            $ct = isset($classificacoes[$c['CNIL_CLTR_ID']]) ? $classificacoes[$c['CNIL_CLTR_ID']] : null;
            $st = $ct !== null && isset($situacoes[$ct['CLTR_SITR_ID']]) ? $situacoes[$ct['CLTR_SITR_ID']] : null;
            if ($st === null || !self::vigente($c['CNIL_INICIO_VIGENCIA'], $c['CNIL_FIM_VIGENCIA'], $data)
                || !self::vigente($ct['CLTR_INICIO_VIGENCIA'], $ct['CLTR_FIM_VIGENCIA'], $data)
                || !self::vigente($st['SITR_INICIO_VIGENCIA'], $st['SITR_FIM_VIGENCIA'], $data)) {
                continue;
            }
            $resultado[$ct['CLTR_CD'] . '|' . $st['SITR_CD']] = new SituacaoClassificacao($st['SITR_CD'], $st['SITR_DESCRICAO'], $ct['CLTR_CD'], $ct['CLTR_DESCRICAO']);
        }
        ksort($resultado);
        if ($resultado) {
            return array_values($resultado);
        }
        foreach ($classificacoes as $ct) {
            $st = isset($situacoes[$ct['CLTR_SITR_ID']]) ? $situacoes[$ct['CLTR_SITR_ID']] : null;
            if ($ct['CLTR_CD'] === self::CCLASSTRIB_FALLBACK && $st !== null
                && self::vigente($ct['CLTR_INICIO_VIGENCIA'], $ct['CLTR_FIM_VIGENCIA'], $data)
                && self::vigente($st['SITR_INICIO_VIGENCIA'], $st['SITR_FIM_VIGENCIA'], $data)) {
                return [new SituacaoClassificacao($st['SITR_CD'], $st['SITR_DESCRICAO'], $ct['CLTR_CD'], $ct['CLTR_DESCRICAO'])];
            }
        }
        return [];
    }

    /** "0101" => "1.01"; "010101" => "1.01.01" (formato da lista da LC 116). */
    public static function formatarCTribNac(?string $cTribNac)
    {
        if ($cTribNac === null || $cTribNac === '') {
            return null;
        }
        $primeiro = (string) (int) substr($cTribNac, 0, 2);
        if (strlen($cTribNac) === 4) {
            return $primeiro . '.' . substr($cTribNac, 2, 2);
        }
        if (strlen($cTribNac) === 6) {
            return $primeiro . '.' . substr($cTribNac, 2, 2) . '.' . substr($cTribNac, 4, 2);
        }
        return null;
    }

    private function linhasNbs(string $nbs): array
    {
        return $this->base->linhasPor('CLASSIF_NBS_INDOP_LC', 'CNIL_NBS_CD', $nbs);
    }

    private static function vigente($inicio, $fim, string $data): bool
    {
        return substr((string) $inicio, 0, 10) <= $data && ($fim === null || substr((string) $fim, 0, 10) >= $data);
    }

    private static function filtrarLocais(array $locais, ?int $codigo, string $nome): array
    {
        if ($codigo === null) {
            return $locais;
        }
        if (!isset($locais[$codigo])) {
            throw new ValidacaoException("Código inválido para {$nome}: {$codigo}", 'REG-024', 'codigo');
        }
        return [$codigo => $locais[$codigo]];
    }
}
