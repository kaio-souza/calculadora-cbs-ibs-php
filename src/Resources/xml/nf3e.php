<?php

// Gerado por bin/compilar-xsd.py a partir de xml/nf3e/grupo.xsd - NÃO EDITAR.

return [
    'namespace' => 'http://www.portalfiscal.inf.br/nf3e',
    'raiz' => 'infNF3e',
    'tipoRaiz' => '_raiz_infNF3e',
    'tipos' => [
        '_anon2_ide' => [
            'filhos' => [
                ['gCompraGov', 'TCompraGovReduzido'],
            ],
            'atributos' => [],
        ],
        'TCompraGovReduzido' => [
            'filhos' => [
                ['tpEnteGov', null],
                ['pRedutor', null],
                ['tpOperGov', null],
                ['refDFeAnt', null],
            ],
            'atributos' => [],
        ],
        '_anon3_NFdet' => [
            'filhos' => [
                ['det', '_anon4_det'],
            ],
            'atributos' => [],
        ],
        '_anon4_det' => [
            'filhos' => [
                ['detItem', '_anon5_detItem'],
            ],
            'atributos' => ['nItem'],
        ],
        '_anon5_detItem' => [
            'filhos' => [
                ['imposto', '_anon6_imposto'],
            ],
            'atributos' => [],
        ],
        '_anon6_imposto' => [
            'filhos' => [
                ['IBSCBS', 'TTribNF3e'],
            ],
            'atributos' => [],
        ],
        'TImp' => [
            'filhos' => [],
            'atributos' => [],
        ],
        'TTribNF3e' => [
            'filhos' => [
                ['CST', null],
                ['cClassTrib', null],
                ['indDoacao', null],
                ['gIBSCBS', 'TCIBS'],
                ['gEstornoCred', 'TEstornoCred'],
            ],
            'atributos' => [],
        ],
        'TCIBS' => [
            'filhos' => [
                ['vBC', null],
                ['gIBSUF', '_anon7_gIBSUF'],
                ['gIBSMun', '_anon8_gIBSMun'],
                ['vIBS', null],
                ['gCBS', '_anon9_gCBS'],
                ['gTribRegular', 'TTribRegular'],
                ['gTribCompraGov', 'TTribCompraGov'],
            ],
            'atributos' => [],
        ],
        '_anon7_gIBSUF' => [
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
        '_anon8_gIBSMun' => [
            'filhos' => [
                ['pIBSMun', null],
                ['gDif', 'TDif'],
                ['gDevTrib', 'TDevTrib'],
                ['gRed', 'TRed'],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon9_gCBS' => [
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
        'TEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        '_anon10_total' => [
            'filhos' => [
                ['IBSCBSTot', 'TIBSCBSTot'],
            ],
            'atributos' => [],
        ],
        'TIBSCBSTot' => [
            'filhos' => [
                ['vBCIBSCBS', null],
                ['gIBS', '_anon11_gIBS'],
                ['gCBS', '_anon14_gCBS'],
                ['gEstornoCred', '_anon15_gEstornoCred'],
            ],
            'atributos' => [],
        ],
        '_anon11_gIBS' => [
            'filhos' => [
                ['gIBSUF', '_anon12_gIBSUF'],
                ['gIBSMun', '_anon13_gIBSMun'],
                ['vIBS', null],
            ],
            'atributos' => [],
        ],
        '_anon12_gIBSUF' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSUF', null],
            ],
            'atributos' => [],
        ],
        '_anon13_gIBSMun' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon14_gCBS' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        '_anon15_gEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        '_raiz_infNF3e' => [
            'filhos' => [
                ['ide', '_anon2_ide'],
                ['NFdet', '_anon3_NFdet'],
                ['total', '_anon10_total'],
            ],
            'atributos' => [],
        ],
    ],
];
