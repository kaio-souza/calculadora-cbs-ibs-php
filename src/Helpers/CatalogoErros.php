<?php

namespace CalculadoraCbsIbs\Helpers;

/**
 * Catálogo oficial de erros (equivalente a GET /observabilidade/erros?codigo=...
 * do regime regular e /simples-nacional/erros?codigo=... do Simples).
 *
 * Códigos: REG-xxx (regras de negócio), CAL-xxx (cálculo), VAL-xxx (formato),
 * VSN-xxx (Simples Nacional).
 */
final class CatalogoErros
{
    /** @var array|null */
    private static $catalogo;

    private function __construct()
    {
    }

    /**
     * @return array|null ['titulo' => ..., 'descricao' => ..., 'campo' => ..., 'estado' => ...]
     */
    public static function descrever(string $codigo)
    {
        $catalogo = self::todos();
        return isset($catalogo[$codigo]) ? $catalogo[$codigo] : null;
    }

    public static function todos(): array
    {
        if (self::$catalogo === null) {
            self::$catalogo = require __DIR__ . '/../Resources/catalogo-erros.php';
        }
        return self::$catalogo;
    }
}
