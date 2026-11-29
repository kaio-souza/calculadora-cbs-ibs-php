<?php

namespace CalculadoraCbsIbs\Services;

use CalculadoraCbsIbs\Entities\ClassificacaoTributaria;
use CalculadoraCbsIbs\Entities\TipoDfe;
use CalculadoraCbsIbs\Exceptions\ValidacaoException;
use CalculadoraCbsIbs\Repositories\BaseDados;

/**
 * Validação de NCM/NBS contra o cClassTrib e o tipo de documento
 * (ValidacaoNomenclaturaService, NomenclaturaService, NcmAplicavelService e
 * NbsAplicavelService do regime regular).
 */
class ValidacaoNomenclaturaService
{
    const PERMISSIVO = 'PERMISSIVO';
    const RIGIDO = 'RIGIDO';

    const NCM = 'NCM';
    const NBS = 'NBS';
    const MISTO = 'MISTO';
    const SEM = 'SEM';

    /** Classificações com regra fixa de nomenclatura (NCM na NF-e/NFC-e, NBS na NFS-e). */
    const CLASSIFICACOES_EXCECAO = ['200038', '515001'];
    const SIGLAS_NCM = ['NFSE', 'NFE', 'NFCE'];
    const SIGLAS_NBS = ['NFSE'];
    const TRIO_RIGIDO = ['NFE', 'NFCE', 'NFSE'];

    /** @var BaseDados */
    private $base;

    public function __construct(?BaseDados $base = null)
    {
        $this->base = $base ?: BaseDados::padrao();
    }

    /**
     * Valida com documento informado (tpDoc).
     */
    public function validarComDocumento(TipoDfe $tipoDfe, ClassificacaoTributaria $classificacao, ?string $ncm, ?string $nbs, string $data, string $tributos = 'CBS e IBS', string $modo = self::PERMISSIVO)
    {
        $sigla = $tipoDfe->getSiglaNormalizada();
        $codigo = $classificacao->getCodigo();
        switch ($this->determinarNomenclatura($sigla, $classificacao, $data)) {
            case self::NCM:
                if ($nbs !== null) {
                    throw $this->incompativel('NBS', $codigo, $tipoDfe);
                }
                $this->exigirCompleto(self::NCM, $ncm);
                $this->criticarContraAnexo(self::NCM, $ncm, $classificacao, $data, $tributos);
                return;
            case self::NBS:
                if ($ncm !== null) {
                    throw $this->incompativel('NCM', $codigo, $tipoDfe);
                }
                $this->exigirCompleto(self::NBS, $nbs);
                $this->criticarContraAnexo(self::NBS, $nbs, $classificacao, $data, $tributos);
                return;
            case self::MISTO:
                if ($ncm !== null) {
                    $this->exigirCompleto(self::NCM, $ncm);
                    $this->criticarContraAnexo(self::NCM, $ncm, $classificacao, $data, $tributos);
                } elseif ($nbs !== null) {
                    $this->exigirCompleto(self::NBS, $nbs);
                    $this->criticarContraAnexo(self::NBS, $nbs, $classificacao, $data, $tributos);
                } else {
                    throw new ValidacaoException("A classificação tributária {$codigo} exige NCM ou NBS no documento {$tipoDfe->getSigla()}.", 'REG-033', 'ncm');
                }
                return;
            default:
                if ($ncm === null && $nbs === null) {
                    return;
                }
                if (in_array($sigla, self::TRIO_RIGIDO, true)) {
                    if ($sigla === 'NFSE' && $ncm !== null) {
                        throw $this->incompativel('NCM', $codigo, $tipoDfe);
                    }
                    if ($sigla !== 'NFSE' && $nbs !== null) {
                        throw $this->incompativel('NBS', $codigo, $tipoDfe);
                    }
                    return;
                }
                if ($modo === self::RIGIDO) {
                    throw new ValidacaoException("A classificação tributária {$codigo} não admite NCM/NBS no documento {$tipoDfe->getSigla()}.", 'REG-031', $ncm !== null ? 'ncm' : 'nbs');
                }
                $ncm !== null
                    ? $this->validarAplicavel(self::NCM, $ncm, $classificacao, $data, $tributos)
                    : $this->validarAplicavel(self::NBS, $nbs, $classificacao, $data, $tributos);
        }
    }

    /**
     * Valida sem documento informado: crítica do NCM/NBS contra o anexo quando
     * a classificação possui anexo.
     */
    public function validarSemDocumento(ClassificacaoTributaria $classificacao, ?string $ncm, ?string $nbs, string $data, string $tributos = 'CBS e IBS')
    {
        if ($ncm === null && $nbs === null) {
            $this->validarAplicavel(self::NCM, null, $classificacao, $data, $tributos);
            $this->validarAplicavel(self::NBS, null, $classificacao, $data, $tributos);
            return;
        }
        if ($ncm !== null) {
            $this->validarAplicavel(self::NCM, $ncm, $classificacao, $data, $tributos);
        } else {
            $this->validarAplicavel(self::NBS, $nbs, $classificacao, $data, $tributos);
        }
    }

    /** NCM, NBS, MISTO ou SEM exigência para a combinação documento x classificação. */
    public function determinarNomenclatura(string $siglaNormalizada, ClassificacaoTributaria $classificacao, string $data): string
    {
        $compativel = false;
        foreach ($this->base->tabela('TIPO_DFE') as $linha) {
            if (strtoupper(str_replace([' ', '-', '_'], '', $linha['TPDF_SIGLA'])) === $siglaNormalizada
                && $this->base->classificacaoVinculadaAoTipoDfe($classificacao->getId(), (int) $linha['TPDF_ID'], $data)) {
                $compativel = true;
                break;
            }
        }
        if (!$compativel) {
            return self::SEM;
        }
        if (in_array($classificacao->getCodigo(), self::CLASSIFICACOES_EXCECAO, true)) {
            if ($siglaNormalizada === 'NFE' || $siglaNormalizada === 'NFCE') {
                return self::NCM;
            }
            return $siglaNormalizada === 'NFSE' ? self::NBS : self::SEM;
        }
        $ncm = $this->base->classificacaoPossuiAnexo(self::NCM, $classificacao->getId(), $data);
        $nbs = $this->base->classificacaoPossuiAnexo(self::NBS, $classificacao->getId(), $data);
        if (in_array($siglaNormalizada, self::SIGLAS_NCM, true) && !in_array($siglaNormalizada, self::SIGLAS_NBS, true)) {
            return $ncm ? self::NCM : self::SEM;
        }
        if (in_array($siglaNormalizada, self::SIGLAS_NBS, true)) {
            if ($ncm && $nbs) {
                return self::MISTO;
            }
            if ($ncm) {
                return self::NCM;
            }
            return $nbs ? self::NBS : self::SEM;
        }
        return self::SEM;
    }

    private function validarAplicavel(string $tipo, ?string $codigo, ClassificacaoTributaria $classificacao, string $data, string $tributos)
    {
        $tamanho = $tipo === self::NCM ? 8 : 9;
        $temAnexo = $this->base->classificacaoPossuiAnexo($tipo, $classificacao->getId(), $data);
        $completo = $codigo !== null && strlen($codigo) === $tamanho;
        if ($temAnexo && !$completo) {
            $this->exigirCompleto($tipo, $codigo);
        }
        if ($completo) {
            $this->criticarContraAnexo($tipo, $codigo, $classificacao, $data, $tributos);
        }
    }

    private function criticarContraAnexo(string $tipo, string $codigo, ClassificacaoTributaria $classificacao, string $data, string $tributos)
    {
        if (!$this->base->classificacaoPossuiAnexo($tipo, $classificacao->getId(), $data)) {
            return;
        }
        if (!$this->base->codigoAplicavelAoAnexo($tipo, $codigo, $classificacao->getId(), $data)) {
            throw new ValidacaoException(
                "{$tipo} {$codigo} não está vinculada à classificação tributária {$classificacao->getCodigo()} ({$tributos}).",
                $tipo === self::NCM ? 'REG-011' : 'REG-012',
                strtolower($tipo)
            );
        }
    }

    private function exigirCompleto(string $tipo, ?string $codigo)
    {
        $tamanho = $tipo === self::NCM ? 8 : 9;
        if ($codigo === null || strlen($codigo) !== $tamanho) {
            throw new ValidacaoException("Informe a {$tipo} completa ({$tamanho} dígitos) para esta classificação tributária.", $tipo === self::NCM ? 'REG-015' : 'REG-016', strtolower($tipo));
        }
    }

    private function incompativel(string $nomenclatura, string $codigo, TipoDfe $tipoDfe): ValidacaoException
    {
        return new ValidacaoException("{$nomenclatura} não é admitida para a classificação tributária {$codigo} no documento {$tipoDfe->getSigla()}.", 'REG-030', strtolower($nomenclatura));
    }
}
