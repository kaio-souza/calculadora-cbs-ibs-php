<?php

// Gerado por bin/compilar-xsd.py a partir de xml/nfe/grupo.xsd - NÃO EDITAR.

return [
    'namespace' => 'http://www.portalfiscal.inf.br/nfe',
    'raiz' => 'infNFe',
    'tipoRaiz' => '_raiz_infNFe',
    'tipos' => [
        '_anon2_ide' => [
            'filhos' => [
                ['gCompraGov', 'TCompraGov'],
            ],
            'atributos' => [],
        ],
        'TCompraGov' => [
            'filhos' => [
                ['tpEnteGov', null],
                ['pRedutor', null],
                ['tpOperGov', null],
            ],
            'atributos' => [],
        ],
        '_anon3_det' => [
            'filhos' => [
                ['imposto', '_anon4_imposto'],
            ],
            'atributos' => ['nItem'],
        ],
        '_anon4_imposto' => [
            'filhos' => [
                ['IS', 'TIS'],
                ['IBSCBS', 'TTribNFe'],
            ],
            'atributos' => [],
        ],
        'TIS' => [
            'filhos' => [
                ['CSTIS', null],
                ['cClassTribIS', null],
                ['vBCIS', null],
                ['pIS', null],
                ['pISEspec', null],
                ['uTrib', null],
                ['qTrib', null],
                ['vIS', null],
            ],
            'atributos' => [],
        ],
        'TTribNFe' => [
            'filhos' => [
                ['CST', null],
                ['cClassTrib', null],
                ['indDoacao', null],
                ['gIBSCBS', 'TCIBS'],
                ['gIBSCBSMono', 'TMonofasia'],
                ['gTransfCred', 'TTransfCred'],
                ['gAjusteCompet', 'TAjusteCompet'],
                ['gEstornoCred', 'TEstornoCred'],
                ['gCredPresOper', 'TCredPresOper'],
                ['gCredPresIBSZFM', 'TCredPresIBSZFM'],
            ],
            'atributos' => [],
        ],
        'TCIBS' => [
            'filhos' => [
                ['vBC', null],
                ['gIBSUF', '_anon5_gIBSUF'],
                ['gIBSMun', '_anon6_gIBSMun'],
                ['vIBS', null],
                ['gCBS', '_anon7_gCBS'],
                ['gTribRegular', 'TTribRegular'],
                ['gTribCompraGov', 'TTribCompraGov'],
            ],
            'atributos' => [],
        ],
        '_anon5_gIBSUF' => [
            'filhos' => [
                ['pIBSUF', null],
                ['gDif', 'TDif'],
                ['gDevTrib', 'TDevTrib'],
                ['gRed', 'TRed'],
                ['vIBSUF', null],
            ],
            'atributos' => [],
        ],
        'TDif' => [
            'filhos' => [
                ['pDif', null],
                ['vDif', null],
            ],
            'atributos' => [],
        ],
        'TDevTrib' => [
            'filhos' => [
                ['vDevTrib', null],
            ],
            'atributos' => [],
        ],
        'TRed' => [
            'filhos' => [
                ['pRedAliq', null],
                ['pAliqEfet', null],
            ],
            'atributos' => [],
        ],
        '_anon6_gIBSMun' => [
            'filhos' => [
                ['pIBSMun', null],
                ['gDif', 'TDif'],
                ['gDevTrib', 'TDevTrib'],
                ['gRed', 'TRed'],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon7_gCBS' => [
            'filhos' => [
                ['pCBS', null],
                ['gDif', 'TDif'],
                ['gDevTrib', 'TDevTrib'],
                ['gRed', 'TRed'],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        'TTribRegular' => [
            'filhos' => [
                ['CSTReg', null],
                ['cClassTribReg', null],
                ['pAliqEfetRegIBSUF', null],
                ['vTribRegIBSUF', null],
                ['pAliqEfetRegIBSMun', null],
                ['vTribRegIBSMun', null],
                ['pAliqEfetRegCBS', null],
                ['vTribRegCBS', null],
            ],
            'atributos' => [],
        ],
        'TTribCompraGov' => [
            'filhos' => [
                ['pAliqIBSUF', null],
                ['vTribIBSUF', null],
                ['pAliqIBSMun', null],
                ['vTribIBSMun', null],
                ['pAliqCBS', null],
                ['vTribCBS', null],
            ],
            'atributos' => [],
        ],
        'TMonofasia' => [
            'filhos' => [
                ['gMonoPadrao', '_anon8_gMonoPadrao'],
                ['gMonoReten', '_anon9_gMonoReten'],
                ['gMonoRet', '_anon10_gMonoRet'],
                ['gMonoDif', '_anon11_gMonoDif'],
                ['vTotIBSMonoItem', null],
                ['vTotCBSMonoItem', null],
            ],
            'atributos' => [],
        ],
        '_anon8_gMonoPadrao' => [
            'filhos' => [
                ['qBCMono', null],
                ['adRemIBS', null],
                ['adRemCBS', null],
                ['vIBSMono', null],
                ['vCBSMono', null],
            ],
            'atributos' => [],
        ],
        '_anon9_gMonoReten' => [
            'filhos' => [
                ['qBCMonoReten', null],
                ['adRemIBSReten', null],
                ['vIBSMonoReten', null],
                ['adRemCBSReten', null],
                ['vCBSMonoReten', null],
            ],
            'atributos' => [],
        ],
        '_anon10_gMonoRet' => [
            'filhos' => [
                ['qBCMonoRet', null],
                ['adRemIBSRet', null],
                ['vIBSMonoRet', null],
                ['adRemCBSRet', null],
                ['vCBSMonoRet', null],
            ],
            'atributos' => [],
        ],
        '_anon11_gMonoDif' => [
            'filhos' => [
                ['pDifIBS', null],
                ['vIBSMonoDif', null],
                ['pDifCBS', null],
                ['vCBSMonoDif', null],
            ],
            'atributos' => [],
        ],
        'TTransfCred' => [
            'filhos' => [
                ['vIBS', null],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        'TAjusteCompet' => [
            'filhos' => [
                ['competApur', null],
                ['vIBS', null],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        'TEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        'TCredPresOper' => [
            'filhos' => [
                ['vBCCredPres', null],
                ['cCredPres', null],
                ['gIBSCredPres', 'TCredPres'],
                ['gCBSCredPres', 'TCredPres'],
            ],
            'atributos' => [],
        ],
        'TCredPres' => [
            'filhos' => [
                ['pCredPres', null],
                ['vCredPres', null],
                ['vCredPresCondSus', null],
            ],
            'atributos' => [],
        ],
        'TCredPresIBSZFM' => [
            'filhos' => [
                ['competApur', null],
                ['tpCredPresIBSZFM', null],
                ['vCredPresIBSZFM', null],
            ],
            'atributos' => [],
        ],
        '_anon12_total' => [
            'filhos' => [
                ['ISTot', 'TISTot'],
                ['IBSCBSTot', 'TIBSCBSMonoTot'],
            ],
            'atributos' => [],
        ],
        'TISTot' => [
            'filhos' => [
                ['vIS', null],
            ],
            'atributos' => [],
        ],
        'TIBSCBSMonoTot' => [
            'filhos' => [
                ['vBCIBSCBS', null],
                ['gIBS', '_anon13_gIBS'],
                ['gCBS', '_anon16_gCBS'],
                ['gMono', '_anon17_gMono'],
                ['gEstornoCred', '_anon18_gEstornoCred'],
            ],
            'atributos' => [],
        ],
        '_anon13_gIBS' => [
            'filhos' => [
                ['gIBSUF', '_anon14_gIBSUF'],
                ['gIBSMun', '_anon15_gIBSMun'],
                ['vIBS', null],
                ['vCredPres', null],
                ['vCredPresCondSus', null],
            ],
            'atributos' => [],
        ],
        '_anon14_gIBSUF' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSUF', null],
            ],
            'atributos' => [],
        ],
        '_anon15_gIBSMun' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon16_gCBS' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vCBS', null],
                ['vCredPres', null],
                ['vCredPresCondSus', null],
            ],
            'atributos' => [],
        ],
        '_anon17_gMono' => [
            'filhos' => [
                ['vIBSMono', null],
                ['vCBSMono', null],
                ['vIBSMonoReten', null],
                ['vCBSMonoReten', null],
                ['vIBSMonoRet', null],
                ['vCBSMonoRet', null],
            ],
            'atributos' => [],
        ],
        '_anon18_gEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        '_raiz_infNFe' => [
            'filhos' => [
                ['ide', '_anon2_ide'],
                ['det', '_anon3_det'],
                ['total', '_anon12_total'],
            ],
            'atributos' => [],
        ],
    ],
];
