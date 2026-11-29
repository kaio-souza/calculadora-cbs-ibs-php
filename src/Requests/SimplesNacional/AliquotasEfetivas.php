<?php

namespace CalculadoraCbsIbs\Requests\SimplesNacional;

use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Linha de alíquotas efetivas do contribuinte no período (aliquotasEfetivas do
 * cálculo não assistido): pCBSSN/pIBSSN por anexo; nos anexos III a V também o
 * par sem redistribuição do ISS.
 *
 *   $linha = (new AliquotasEfetivas(false))
 *       ->setAnexo('I', '1.6839', '0.4521')
 *       ->setAnexo('III', '2.10', '0.80', '2.50', '0.95');
 */
final class AliquotasEfetivas
{
    const ANEXOS = ['I', 'II', 'III', 'IV', 'V'];
    const ANEXOS_COM_ISS = ['III', 'IV', 'V'];

    /** @var bool|null true = fator "r" >= 28% (Anexo III); false = Anexo V */
    private $fatorR;
    /** @var bool */
    private $impedimentoSublimite;
    /** @var array<string, array{par: array, sem: ?array}> */
    private $anexos = [];

    public function __construct(?bool $fatorR = null, bool $impedimentoSublimite = false)
    {
        $this->fatorR = $fatorR;
        $this->impedimentoSublimite = $impedimentoSublimite;
    }

    /**
     * @param Decimal|string|int|float|null $pCBSSN
     * @param Decimal|string|int|float|null $pIBSSN
     * @param Decimal|string|int|float|null $semRedistribuicaoPCBSSN par sem redistribuição do ISS (anexos III a V)
     * @param Decimal|string|int|float|null $semRedistribuicaoPIBSSN
     */
    public function setAnexo(string $anexo, $pCBSSN, $pIBSSN = null, $semRedistribuicaoPCBSSN = null, $semRedistribuicaoPIBSSN = null): self
    {
        $anexo = strtoupper(trim($anexo));
        if (!in_array($anexo, self::ANEXOS, true)) {
            throw new ValidacaoException("Anexo inválido: '{$anexo}' (I a V).", 'VAL-009', 'aliquotasEfetivas');
        }
        $caminho = "aliquotasEfetivas/anexo{$anexo}";
        $sem = null;
        if ($semRedistribuicaoPCBSSN !== null || $semRedistribuicaoPIBSSN !== null) {
            if (!in_array($anexo, self::ANEXOS_COM_ISS, true)) {
                throw new ValidacaoException("O anexo {$anexo} não tem par sem redistribuição do ISS.", 'VAL-009', $caminho);
            }
            $sem = [self::aliquota($semRedistribuicaoPCBSSN, "{$caminho}/semRedistribuicaoISS/pCBSSN", 'VSN-005'), self::aliquota($semRedistribuicaoPIBSSN, "{$caminho}/semRedistribuicaoISS/pIBSSN", 'VSN-007')];
        }
        $this->anexos[$anexo] = [
            'par' => [self::aliquota($pCBSSN, "{$caminho}/pCBSSN", 'VSN-005'), self::aliquota($pIBSSN, "{$caminho}/pIBSSN", 'VSN-007')],
            'sem' => $sem,
        ];
        return $this;
    }

    /** @return bool|null */
    public function getFatorR()
    {
        return $this->fatorR;
    }

    public function isImpedimentoSublimite(): bool
    {
        return $this->impedimentoSublimite;
    }

    /**
     * Par [pCBSSN, pIBSSN] do anexo; nulo quando o anexo não foi informado.
     *
     * @return array|null
     */
    public function getPar(string $anexo)
    {
        return isset($this->anexos[$anexo]) ? $this->anexos[$anexo]['par'] : null;
    }

    /** @return array|null par sem redistribuição do ISS */
    public function getParSemRedistribuicao(string $anexo)
    {
        return isset($this->anexos[$anexo]) ? $this->anexos[$anexo]['sem'] : null;
    }

    public function possuiAnexo(string $anexo): bool
    {
        return isset($this->anexos[$anexo]);
    }

    private static function aliquota($valor, string $campo, string $codigo)
    {
        try {
            return Validador::decimal($valor, $campo, false, 3, 34);
        } catch (ValidacaoException $e) {
            throw new ValidacaoException($e->getMessage(), $codigo, $campo);
        }
    }

    public static function fromArray(array $d): self
    {
        $linha = new self(isset($d['fatorR']) ? (bool) $d['fatorR'] : null, !empty($d['impedimentoSublimite']));
        foreach (self::ANEXOS as $anexo) {
            $chave = 'anexo' . $anexo;
            if (!isset($d[$chave]) || !is_array($d[$chave])) {
                continue;
            }
            $a = $d[$chave];
            $sem = isset($a['semRedistribuicaoISS']) && is_array($a['semRedistribuicaoISS']) ? $a['semRedistribuicaoISS'] : [];
            $semCbs = isset($sem['pCBSSN']) && trim((string) $sem['pCBSSN']) !== '' ? $sem['pCBSSN'] : null;
            $semIbs = isset($sem['pIBSSN']) && trim((string) $sem['pIBSSN']) !== '' ? $sem['pIBSSN'] : null;
            $linha->setAnexo($anexo, isset($a['pCBSSN']) ? $a['pCBSSN'] : null, isset($a['pIBSSN']) ? $a['pIBSSN'] : null, $semCbs, $semIbs);
        }
        return $linha;
    }
}
