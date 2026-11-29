<?php

namespace CalculadoraCbsIbs\Requests\SimplesNacional;

use DateTimeImmutable;
use DateTimeInterface;
use CalculadoraCbsIbs\Enums\RegimeSimplesNacional as R;
use CalculadoraCbsIbs\Enums\TipoEnteGovernamental;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Operação do Simples Nacional (OperacaoSimplesInput, endpoint clássico).
 *
 * Valida na construção as combinações de CRT x tpRegimeIBSCBS (NT 2026.005):
 *  - CRT 1 ou 2 sem tpRegimeIBSCBS            => Simples Nacional
 *  - CRT 3 com tpRegimeIBSCBS 2               => regime normal com opção pendente
 *  - CRT 4 (MEI) ou tpRegimeIBSCBS 1          => fora do escopo (use o regime regular)
 *
 * Exemplo:
 *   $op = new OperacaoSimples('2027-03-10', 55, RegimeSimplesNacional::CRT_SIMPLES);
 *   $op->addItem((new ItemSimples(1, '000001', 1000))->setCAtivSN('01')->setNcm('22030000')->setAliquotas('1.5', '0.5'));
 */
final class OperacaoSimples
{
    use \CalculadoraCbsIbs\Requests\ItensRejeitados;

    /** @var string */
    private $id;
    /** @var string */
    private $versao;
    /** @var DateTimeImmutable */
    private $data;
    /** @var int */
    private $tpDoc;
    /** @var int */
    private $crt;
    /** @var int|null */
    private $tpRegimeIBSCBS;
    /** @var int|null */
    private $tpEnteGov;
    /** @var ItemSimples[] */
    private $itens = [];

    /**
     * @param DateTimeInterface|string $data data do fato gerador (Y-m-d)
     * @param int $tpDoc modelo do documento (55, 65, 91...)
     * @param int $crt {@see RegimeSimplesNacional}
     */
    public function __construct($data, int $tpDoc, int $crt, ?int $tpRegimeIBSCBS = null, string $id = '1', string $versao = '1.0.0')
    {
        try {
            $this->data = Validador::data($data, 'data');
        } catch (ValidacaoException $e) {
            throw new ValidacaoException($e->getMessage(), 'VSN-012', 'data');
        }
        $this->tpDoc = $tpDoc;
        $this->validarRegime($crt, $tpRegimeIBSCBS);
        $this->crt = $crt;
        $this->tpRegimeIBSCBS = $tpRegimeIBSCBS;
        if (trim($id) === '' || trim($versao) === '') {
            throw new ValidacaoException('O identificador (id) e a versão (versao) da operação são obrigatórios.', 'VSN-013', trim($id) === '' ? 'id' : 'versao');
        }
        $this->id = $id;
        $this->versao = $versao;
    }

    private function validarRegime(int $crt, ?int $tpRegime)
    {
        if ($crt < 1 || $crt > 4) {
            throw new ValidacaoException("O Código de Regime Tributário (CRT) deve ser 1, 2, 3 ou 4, recebido: '{$crt}'.", 'VSN-016', 'CRT');
        }
        if ($tpRegime !== null && $tpRegime !== R::TP_REGIME_REGULAR && $tpRegime !== R::TP_REGIME_SIMPLES) {
            throw new ValidacaoException("Tipo de regime de apuração do IBS/CBS inválido, recebido: '{$tpRegime}' (esperado 1 ou 2).", 'VSN-017', 'tpRegimeIBSCBS');
        }
        if ($crt === R::CRT_MEI && $tpRegime !== null) {
            throw new ValidacaoException('CRT=4 (MEI) não admite tpRegimeIBSCBS algum (regra C21a-30 da NT 2026.005).', 'VSN-018', 'tpRegimeIBSCBS');
        }
        if (($crt === 1 || $crt === 2) && $tpRegime === R::TP_REGIME_SIMPLES) {
            throw new ValidacaoException("CRT={$crt} não admite tpRegimeIBSCBS=2 (regra C21a-10 da NT 2026.005).", 'VSN-018', 'tpRegimeIBSCBS');
        }
        if ($crt === R::CRT_REGIME_NORMAL && $tpRegime === R::TP_REGIME_REGULAR) {
            throw new ValidacaoException('CRT=3 não admite tpRegimeIBSCBS=1 (regra C21a-20 da NT 2026.005).', 'VSN-018', 'tpRegimeIBSCBS');
        }
        if ($crt === R::CRT_MEI) {
            throw new ValidacaoException('Operação fora do escopo do cálculo do Simples Nacional: MEI (CRT=4) está fora do Evento de Tributação do Simples Nacional.', 'VSN-019', 'CRT');
        }
        if ($tpRegime === R::TP_REGIME_REGULAR) {
            throw new ValidacaoException('Operação fora do escopo do cálculo do Simples Nacional: optante pelo regime regular do IBS/CBS (tpRegimeIBSCBS=1) deve usar o cálculo do regime regular.', 'VSN-019', 'tpRegimeIBSCBS');
        }
        if ($crt === R::CRT_REGIME_NORMAL && $tpRegime === null) {
            throw new ValidacaoException('Operação fora do escopo do cálculo do Simples Nacional: CRT=3 sem tpRegimeIBSCBS=2 (regime normal puro) não é Simples Nacional.', 'VSN-019', 'CRT');
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getVersao(): string
    {
        return $this->versao;
    }

    public function getDataFatoGerador(): DateTimeImmutable
    {
        return $this->data;
    }

    /** Data no formato Y-m-d usada nas vigências. */
    public function getData(): string
    {
        return $this->data->format('Y-m-d');
    }

    public function getTpDoc(): int
    {
        return $this->tpDoc;
    }

    public function getCrt(): int
    {
        return $this->crt;
    }

    /** @return int|null */
    public function getTpRegimeIBSCBS()
    {
        return $this->tpRegimeIBSCBS;
    }

    /** @return int|null */
    public function getTpEnteGov()
    {
        return $this->tpEnteGov;
    }

    /** Ente governamental adquirente (1 União, 2 Estado, 3 DF, 4 Município). */
    public function setTpEnteGov(?int $tpEnteGov): self
    {
        if ($tpEnteGov !== null) {
            try {
                TipoEnteGovernamental::validar($tpEnteGov, TipoEnteGovernamental::MUNICIPIO);
            } catch (ValidacaoException $e) {
                throw new ValidacaoException($e->getMessage(), 'VSN-024', 'tpEnteGov');
            }
        }
        $this->tpEnteGov = $tpEnteGov;
        return $this;
    }

    public function addItem(ItemSimples $item): self
    {
        $this->itens[] = $item;
        return $this;
    }

    /** @return ItemSimples[] */
    public function getItens(): array
    {
        return $this->itens;
    }

    /**
     * Monta a operação a partir do JSON (tolerante: itens inválidos viram
     * INCONSISTENCIA_ENTRADA no resultado em vez de exceção).
     *
     * Monta a operação a partir do JSON da API oficial (OperacaoSimplesInput).
     */
    public static function fromArray(array $d, bool $tolerante = false): self
    {
        $inteiro = function ($chave) use ($d) {
            return isset($d[$chave]) && trim((string) $d[$chave]) !== '' ? (int) $d[$chave] : null;
        };
        if ($inteiro('tpDoc') === null) {
            throw new ValidacaoException('O tipo de documento fiscal (tpDoc) é obrigatório e não foi informado.', 'VSN-014', 'tpDoc');
        }
        if ($inteiro('CRT') === null) {
            throw new ValidacaoException('O Código de Regime Tributário (CRT) é obrigatório.', 'VSN-016', 'CRT');
        }
        $op = new self(
            isset($d['data']) ? $d['data'] : null,
            $inteiro('tpDoc'),
            $inteiro('CRT'),
            $inteiro('tpRegimeIBSCBS'),
            isset($d['id']) ? (string) $d['id'] : '',
            isset($d['versao']) ? (string) $d['versao'] : ''
        );
        $op->setTpEnteGov($inteiro('tpEnteGov'));
        foreach (isset($d['itens']) ? $d['itens'] : [] as $i => $item) {
            try {
                $op->addItem(ItemSimples::fromArray($item));
            } catch (ValidacaoException $e) {
                $erro = $e->comCampo("itens[{$i}]." . $e->getCampo());
                if (!$tolerante) {
                    throw $erro;
                }
                $numero = is_array($item) && isset($item['numero']) && is_numeric($item['numero']) ? (int) $item['numero'] : $i + 1;
                $op->rejeitarItem($numero, $erro, is_array($item) ? $item : []);
            }
        }
        return $op;
    }
}
