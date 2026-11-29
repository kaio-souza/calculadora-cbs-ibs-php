<?php

namespace CalculadoraCbsIbs\Requests\RegimeRegular;

use DateTimeImmutable;
use DateTimeInterface;
use CalculadoraCbsIbs\Enums\TipoEnteGovernamental;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Helpers\Validador;

/**
 * Operação do regime regular (OperacaoInput): CBS, IBS e Imposto Seletivo.
 *
 * Exemplo:
 *   $op = new Operacao('2027-03-10', 4314902);
 *   $op->setUf('RS')->addItem((new Item(1, '000', '000001', 1000))->setNcm('22030000'));
 */
final class Operacao
{
    use \CalculadoraCbsIbs\Requests\ItensRejeitados;

    /** @var string */
    private $id;
    /** @var string */
    private $versao;
    /** @var DateTimeImmutable */
    private $dataFatoGerador;
    /** @var int */
    private $municipio;
    /** @var string|null */
    private $uf;
    /** @var int|null */
    private $tpDoc;
    /** @var int|null */
    private $tpEnteGov;
    /** @var int|null */
    private $tpOperGov;
    /** @var Item[] */
    private $itens = [];

    /**
     * @param DateTimeInterface|string $dataFatoGerador data/hora do fato gerador (rege as vigências)
     * @param int $municipio código IBGE do município
     */
    public function __construct($dataFatoGerador, int $municipio, string $id = '1', string $versao = '1.0.0')
    {
        $this->dataFatoGerador = Validador::data($dataFatoGerador, 'dhFatoGerador');
        if ($municipio <= 0 || strlen((string) $municipio) !== 7) {
            throw new ValidacaoException("Código IBGE de município inválido: {$municipio}.", 'VAL-009', 'municipio');
        }
        $this->municipio = $municipio;
        $this->id = $id;
        $this->versao = $versao;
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
        return $this->dataFatoGerador;
    }

    /** Data no formato Y-m-d usada nas vigências. */
    public function getData(): string
    {
        return $this->dataFatoGerador->format('Y-m-d');
    }

    public function getMunicipio(): int
    {
        return $this->municipio;
    }

    /** @return string|null */
    public function getUf()
    {
        return $this->uf;
    }

    public function setUf(?string $uf = null): self
    {
        if ($uf !== null && !preg_match('/^[A-Za-z]{2}$/', trim($uf))) {
            throw new ValidacaoException("UF inválida: '{$uf}'.", 'VAL-009', 'uf');
        }
        $this->uf = $uf === null ? null : strtoupper(trim($uf));
        return $this;
    }

    /** @return int|null modelo do DF-e (55 NF-e, 65 NFC-e, 91 NFS-e...) */
    public function getTpDoc()
    {
        return $this->tpDoc;
    }

    public function setTpDoc(?int $tpDoc = null): self
    {
        $this->tpDoc = $tpDoc;
        return $this;
    }

    /** @return int|null */
    public function getTpEnteGov()
    {
        return $this->tpEnteGov;
    }

    /**
     * Compra governamental (gCompraGov).
     *
     * @param int|null $tpEnteGov {@see TipoEnteGovernamental}
     */
    public function setCompraGovernamental(?int $tpEnteGov = null, ?int $tpOperGov = null): self
    {
        $this->tpEnteGov = $tpEnteGov === null ? null : TipoEnteGovernamental::validar($tpEnteGov);
        $this->tpOperGov = $tpOperGov;
        return $this;
    }

    /** @return int|null */
    public function getTpOperGov()
    {
        return $this->tpOperGov;
    }

    public function addItem(Item $item): self
    {
        foreach ($this->itens as $existente) {
            if ($existente->getNumero() === $item->getNumero()) {
                throw new ValidacaoException("Número de item duplicado: {$item->getNumero()}.", 'REG-024', 'itens');
            }
        }
        $this->itens[] = $item;
        return $this;
    }

    /** @return Item[] */
    public function getItens(): array
    {
        return $this->itens;
    }

    /**
     * Monta a operação a partir do JSON (tolerante: itens inválidos viram
     * INCONSISTENCIA_ENTRADA no resultado em vez de exceção).
     *
     * Monta a operação a partir do JSON da API oficial (OperacaoInput).
     */
    public static function fromArray(array $d, bool $tolerante = false): self
    {
        $data = isset($d['dhFatoGerador']) ? $d['dhFatoGerador'] : (isset($d['dataHoraEmissao']) ? $d['dataHoraEmissao'] : null);
        $op = new self(
            $data,
            (int) (isset($d['municipio']) ? $d['municipio'] : 0),
            isset($d['id']) ? (string) $d['id'] : '1',
            isset($d['versao']) ? (string) $d['versao'] : '1.0.0'
        );
        $op->setUf(isset($d['uf']) ? (string) $d['uf'] : null);
        $op->setTpDoc(isset($d['tpDoc']) ? (int) $d['tpDoc'] : null);
        if (isset($d['gCompraGov']) && is_array($d['gCompraGov'])) {
            $op->setCompraGovernamental(
                isset($d['gCompraGov']['tpEnteGov']) ? (int) $d['gCompraGov']['tpEnteGov'] : null,
                isset($d['gCompraGov']['tpOperGov']) ? (int) $d['gCompraGov']['tpOperGov'] : null
            );
        } elseif (isset($d['tpEnteGov'])) {
            $op->setCompraGovernamental((int) $d['tpEnteGov']);
        }
        foreach (isset($d['itens']) ? $d['itens'] : [] as $i => $item) {
            try {
                $op->addItem(Item::fromArray($item));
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
