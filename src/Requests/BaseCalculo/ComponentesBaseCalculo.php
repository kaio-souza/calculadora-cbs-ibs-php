<?php

namespace CalculadoraCbsIbs\Requests\BaseCalculo;

/**
 * Componentes da base de cálculo unificada de NF-e/NFC-e (gComponentesBC).
 *
 *   $c = (new ComponentesBaseCalculo())->setVProd('1000')->setVFrete('10')->setVICMS('180');
 */
final class ComponentesBaseCalculo extends ConjuntoValores
{
    const SOMA = 'SOMA';
    const SUBTRAI = 'SUBTRAI';
    const BEM = 'BEM';
    const SERVICO = 'SERVICO';

    /**
     * Regras (ElementoBaseCalculo): [operação, bases (RG/IS/SN), natureza exclusiva, ano inicial, ano final, modelos].
     */
    const ELEMENTOS = [
        'vProd' => [self::SOMA, ['RG', 'IS', 'SN'], null, 2026, 2033, [55, 65]],
        'vFrete' => [self::SOMA, ['RG', 'IS', 'SN'], null, 2026, 2033, [55, 65]],
        'vSeg' => [self::SOMA, ['RG', 'IS', 'SN'], null, 2026, 2033, [55, 65]],
        'vOutro' => [self::SOMA, ['RG', 'IS', 'SN'], null, 2026, 2033, [55, 65]],
        'vII' => [self::SOMA, ['RG', 'IS'], self::BEM, 2026, 2033, [55]],
        'vIS' => [self::SOMA, ['RG', 'SN'], null, 2027, 2033, [55, 65]],
        'vDesc' => [self::SUBTRAI, ['RG', 'IS', 'SN'], null, 2026, 2033, [55, 65]],
        'vPIS' => [self::SUBTRAI, ['RG', 'IS'], null, 2026, 2026, [55, 65]],
        'vCOFINS' => [self::SUBTRAI, ['RG', 'IS'], null, 2026, 2026, [55, 65]],
        'vICMS' => [self::SUBTRAI, ['RG', 'IS'], self::BEM, 2026, 2032, [55, 65]],
        'vICMSUFDest' => [self::SUBTRAI, ['RG', 'IS'], self::BEM, 2026, 2032, [55]],
        'vFCP' => [self::SUBTRAI, ['RG', 'IS'], self::BEM, 2026, 2032, [55, 65]],
        'vFCPUFDest' => [self::SUBTRAI, ['RG', 'IS'], self::BEM, 2026, 2032, [55]],
        'vICMSMono' => [self::SUBTRAI, ['RG', 'IS'], self::BEM, 2026, 2032, [55, 65]],
        'vISSQN' => [self::SUBTRAI, ['RG', 'IS'], self::SERVICO, 2026, 2032, [55, 65]],
    ];

    const CAMPOS = ['vProd', 'vFrete', 'vSeg', 'vOutro', 'vII', 'vIS', 'vDesc', 'vPIS', 'vCOFINS', 'vICMS', 'vICMSUFDest', 'vFCP', 'vFCPUFDest', 'vICMSMono', 'vISSQN'];

    public function setVProd($v): self { return $this->definir('vProd', $v); }
    public function setVFrete($v): self { return $this->definir('vFrete', $v); }
    public function setVSeg($v): self { return $this->definir('vSeg', $v); }
    public function setVOutro($v): self { return $this->definir('vOutro', $v); }
    public function setVII($v): self { return $this->definir('vII', $v); }
    public function setVIS($v): self { return $this->definir('vIS', $v); }
    public function setVDesc($v): self { return $this->definir('vDesc', $v); }
    public function setVPIS($v): self { return $this->definir('vPIS', $v); }
    public function setVCOFINS($v): self { return $this->definir('vCOFINS', $v); }
    public function setVICMS($v): self { return $this->definir('vICMS', $v); }
    public function setVICMSUFDest($v): self { return $this->definir('vICMSUFDest', $v); }
    public function setVFCP($v): self { return $this->definir('vFCP', $v); }
    public function setVFCPUFDest($v): self { return $this->definir('vFCPUFDest', $v); }
    public function setVICMSMono($v): self { return $this->definir('vICMSMono', $v); }
    public function setVISSQN($v): self { return $this->definir('vISSQN', $v); }
}
