<?php

// Gerado por bin/compilar-xsd.py a partir de xml/nfce/grupo.xsd - NÃO EDITAR.

return [
    'namespace' => 'http://www.portalfiscal.inf.br/nfe',
    'raiz' => 'infNFe',
    'tipoRaiz' => '_raiz_infNFe',
    'tipos' => [
        '_anon2_det' => [
            'filhos' => [
                ['imposto', '_anon3_imposto'],
            ],
            'atributos' => ['nItem'],
        ],
        '_anon3_imposto' => [
            'filhos' => [
                ['IS', 'TIS'],
                ['IBSCBS', 'TTribNFCe'],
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
        'TTribNFCe' => [
            'filhos' => [
                ['CST', null],
                ['cClassTrib', null],
                ['indDoacao', null],
                ['gIBSCBS', 'TCIBS'],
                ['gIBSCBSMono', 'TMonofasia'],
            ],
            'atributos' => [],
        ],
        'TCIBS' => [
            'filhos' => [
                ['vBC', null],
                ['gIBSUF', '_anon4_gIBSUF'],
                ['gIBSMun', '_anon5_gIBSMun'],
                ['vIBS', null],
                ['gCBS', '_anon6_gCBS'],
                ['gTribRegular', 'TTribRegular'],
                ['gTribCompraGov', 'TTribCompraGov'],
            ],
            'atributos' => [],
        ],
        '_anon4_gIBSUF' => [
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
        '_anon5_gIBSMun' => [
            'filhos' => [
                ['pIBSMun', null],
                ['gDif', 'TDif'],
                ['gDevTrib', 'TDevTrib'],
                ['gRed', 'TRed'],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon6_gCBS' => [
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
                ['gMonoPadrao', '_anon7_gMonoPadrao'],
                ['gMonoReten', '_anon8_gMonoReten'],
                ['gMonoRet', '_anon9_gMonoRet'],
                ['gMonoDif', '_anon10_gMonoDif'],
                ['vTotIBSMonoItem', null],
                ['vTotCBSMonoItem', null],
            ],
            'atributos' => [],
        ],
        '_anon7_gMonoPadrao' => [
            'filhos' => [
                ['qBCMono', null],
                ['adRemIBS', null],
                ['adRemCBS', null],
                ['vIBSMono', null],
                ['vCBSMono', null],
            ],
            'atributos' => [],
        ],
        '_anon8_gMonoReten' => [
            'filhos' => [
                ['qBCMonoReten', null],
                ['adRemIBSReten', null],
                ['vIBSMonoReten', null],
                ['adRemCBSReten', null],
                ['vCBSMonoReten', null],
            ],
            'atributos' => [],
        ],
        '_anon9_gMonoRet' => [
            'filhos' => [
                ['qBCMonoRet', null],
                ['adRemIBSRet', null],
                ['vIBSMonoRet', null],
                ['adRemCBSRet', null],
                ['vCBSMonoRet', null],
            ],
            'atributos' => [],
        ],
        '_anon10_gMonoDif' => [
            'filhos' => [
                ['pDifIBS', null],
                ['vIBSMonoDif', null],
                ['pDifCBS', null],
                ['vCBSMonoDif', null],
            ],
            'atributos' => [],
        ],
        '_anon11_total' => [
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
                ['gIBS', '_anon12_gIBS'],
                ['gCBS', '_anon15_gCBS'],
                ['gMono', '_anon16_gMono'],
                ['gEstornoCred', '_anon17_gEstornoCred'],
            ],
            'atributos' => [],
        ],
        '_anon12_gIBS' => [
            'filhos' => [
                ['gIBSUF', '_anon13_gIBSUF'],
                ['gIBSMun', '_anon14_gIBSMun'],
                ['vIBS', null],
                ['vCredPres', null],
                ['vCredPresCondSus', null],
            ],
            'atributos' => [],
        ],
        '_anon13_gIBSUF' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSUF', null],
            ],
            'atributos' => [],
        ],
        '_anon14_gIBSMun' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon15_gCBS' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vCBS', null],
                ['vCredPres', null],
                ['vCredPresCondSus', null],
            ],
            'atributos' => [],
        ],
        '_anon16_gMono' => [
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
        '_anon17_gEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        '_raiz_infNFe' => [
            'filhos' => [
                ['det', '_anon2_det'],
                ['total', '_anon11_total'],
            ],
            'atributos' => [],
        ],
    ],
];
