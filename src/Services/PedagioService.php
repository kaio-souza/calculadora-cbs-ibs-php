<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Arredondamento as A;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Repositories\BaseDados;
use CalculadoraCbsIbs\Requests\Pedagio\OperacaoPedagio;
use CalculadoraCbsIbs\Responses\Pedagio\ResultadoPedagio;

/**
 * CBS/IBS de pedágio rateados por trecho (PedagioService do regime regular).
 * Cada parcela = base × alíquota padrão do ente × extensão do trecho ÷ extensão
 * total; os centavos são distribuídos pelos maiores restos para que a soma das
 * parcelas seja o total arredondado.
 */
class PedagioService
{
    const CHAVES = [Tributo::CBS => 'cbs', Tributo::IBS_UF => 'ibsEstadual', Tributo::IBS_MUN => 'ibsMunicipal'];

    /** @var BaseDados */
    private $base;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
    }

    /**
     * Resultado por trecho e totais.
     */
    public function calcular(OperacaoPedagio $op): ResultadoPedagio
    {
        $data = $op->getData();
        if (!$op->getTrechos()) {
            throw new ValidacaoException('Informe ao menos um trecho.', 'VAL-003', 'trechos');
        }
        $this->validarMunicipio($op->getMunicipioOrigem(), $op->getUfOrigem(), 'codigoMunicipioOrigem');
        foreach ($op->getTrechos() as $t) {
            $this->validarMunicipio($t[1], $t[2], 'trechos.municipio');
        }
        $trechos = $op->getTrechos();
        usort($trechos, function ($a, $b) {
            return $a[0] <=> $b[0];
        });
        $extensaoTotal = $op->getExtensaoTotal();
        $base = $op->getBaseCalculo();
        $aliquotas = [];
        foreach ($trechos as $i => $t) {
            $codigoUf = $this->base->codigoUf($t[2]);
            foreach ([Tributo::CBS => [null, null], Tributo::IBS_UF => [$codigoUf, null], Tributo::IBS_MUN => [null, $t[1]]] as $tributo => $ente) {
                $valor = $this->base->aliquotaPadrao($tributo, $ente[0], $ente[1], $data);
                if ($valor === null) {
                    throw new ValidacaoException('Erro ao obter alíquotas', 'REG-024');
                }
                $aliquotas[$tributo][$i] = A::percentualParaFracao($valor);
            }
        }
        $resultadoTrechos = [];
        foreach ($trechos as $i => $t) {
            $resultadoTrechos[$i] = ['numero' => $t[0], 'municipio' => $t[1], 'uf' => $t[2], 'baseCalculo' => $base, 'extensaoTrecho' => $t[3]];
        }
        $total = [];
        foreach (self::CHAVES as $tributo => $chave) {
            $exatas = [];
            foreach ($trechos as $i => $t) {
                $exatas[$i] = $base->mul($aliquotas[$tributo][$i])->mul($t[3])->div($extensaoTotal);
            }
            $parcelas = A::ratearValorFiscal($exatas);
            $soma = Decimal::zero();
            foreach ($trechos as $i => $t) {
                $resultadoTrechos[$i][$chave] = [
                    'aliquota' => A::fracaoParaPercentual($aliquotas[$tributo][$i]),
                    'aliquotaEfetiva' => A::aliquotaPublicada(A::fracaoParaPercentual($aliquotas[$tributo][$i]->mul($t[3])->div($extensaoTotal))),
                    'tributoCalculado' => $parcelas[$i],
                ];
                $soma = $soma->add($parcelas[$i]);
            }
            $total[$chave . 'Total'] = ['baseCalculo' => $base, 'valorApurado' => $soma, 'valorDevido' => $soma, 'valorTributo' => $soma];
        }
        return new ResultadoPedagio([
            'dataHoraEmissao' => $op->getDataHoraEmissao()->format(DATE_ATOM),
            'municipioOrigem' => $op->getMunicipioOrigem(),
            'ufMunicipioOrigem' => $op->getUfOrigem(),
            'cst' => $op->getCst(),
            'cClassTrib' => $op->getCClassTrib(),
            'baseCalculo' => $base,
            'extensaoTotal' => $extensaoTotal,
            'trechos' => array_values($resultadoTrechos),
            'total' => $total,
        ]);
    }

    private function validarMunicipio(int $codigo, string $uf, string $campo)
    {
        $municipio = $this->base->municipio($codigo);
        if ($municipio === null) {
            throw new ValidacaoException("Município {$codigo} não encontrado.", 'REG-019', $campo);
        }
        if ($municipio->getSiglaUf() !== $uf) {
            throw new ValidacaoException("O município {$codigo} não pertence à UF {$uf}.", 'REG-018', $campo);
        }
    }
}
