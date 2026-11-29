<?php

namespace CalculadoraCbsIbs\Responses\Pedagio;

use CalculadoraCbsIbs\Enums\Tributo;
use CalculadoraCbsIbs\Helpers\Arredondamento;
use CalculadoraCbsIbs\Helpers\Decimal;
use CalculadoraCbsIbs\Responses\Serializavel;

/**
 * Resultado do pedágio: parcela de cada tributo por trecho e totais.
 */
final class ResultadoPedagio extends Serializavel
{
    const CHAVES = [Tributo::CBS => 'cbs', Tributo::IBS_UF => 'ibsEstadual', Tributo::IBS_MUN => 'ibsMunicipal'];

    /** @var array */
    private $dados;

    /** @internal */
    public function __construct(array $dados)
    {
        $this->dados = $dados;
    }

    /** Números dos trechos, na ordem. @return int[] */
    public function getNumerosTrechos(): array
    {
        return array_column($this->dados['trechos'], 'numero');
    }

    /** Valor do tributo no trecho. */
    public function getValorTrecho(int $numeroTrecho, int $tributo): Decimal
    {
        return $this->trecho($numeroTrecho)[self::CHAVES[$tributo]]['tributoCalculado'];
    }

    /** Alíquota efetiva (%) do tributo no trecho (alíquota × extensão do trecho ÷ extensão total). */
    public function getAliquotaEfetivaTrecho(int $numeroTrecho, int $tributo): Decimal
    {
        return $this->trecho($numeroTrecho)[self::CHAVES[$tributo]]['aliquotaEfetiva'];
    }

    public function getTotal(int $tributo): Decimal
    {
        return $this->dados['total'][self::CHAVES[$tributo] . 'Total']['valorTributo'];
    }

    public function getExtensaoTotal(): Decimal
    {
        return $this->dados['extensaoTotal'];
    }

    private function trecho(int $numero): array
    {
        foreach ($this->dados['trechos'] as $t) {
            if ($t['numero'] === $numero) {
                return $t;
            }
        }
        throw new \OutOfBoundsException("Trecho {$numero} inexistente.");
    }

    public function toArray(): array
    {
        $converter = function ($v) use (&$converter) {
            if ($v instanceof Decimal) {
                return (string) $v;
            }
            return is_array($v) ? array_map($converter, $v) : $v;
        };
        $saida = $converter($this->dados);
        foreach ($saida['trechos'] as $i => $t) {
            foreach (self::CHAVES as $chave) {
                $saida['trechos'][$i][$chave]['tributoCalculado'] = Arredondamento::formatarMoeda($this->dados['trechos'][$i][$chave]['tributoCalculado']);
                $saida['trechos'][$i][$chave]['aliquotaEfetiva'] = Arredondamento::formatarAliquota($this->dados['trechos'][$i][$chave]['aliquotaEfetiva']);
                $saida['trechos'][$i][$chave]['aliquota'] = Arredondamento::formatarAliquota($this->dados['trechos'][$i][$chave]['aliquota']);
            }
        }
        foreach ($saida['total'] as $k => $tot) {
            foreach ($tot as $campo => $valor) {
                $saida['total'][$k][$campo] = Arredondamento::formatarMoeda($this->dados['total'][$k][$campo]);
            }
        }
        return $saida;
    }
}
