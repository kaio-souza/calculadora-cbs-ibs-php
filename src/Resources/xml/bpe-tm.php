<?php

// Gerado por bin/compilar-xsd.py a partir de xml/bpe-tm/grupo.xsd - NÃO EDITAR.

return [
    'namespace' => 'http://www.portalfiscal.inf.br/bpe',
    'raiz' => 'infBPe',
    'tipoRaiz' => '_raiz_infBPe',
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
        '_anon3_detBPeTM' => [
            'filhos' => [
                ['det', '_anon4_det'],
            ],
            'atributos' => [],
        ],
        '_anon4_det' => [
            'filhos' => [
                ['imp', '_anon5_imp'],
            ],
            'atributos' => ['nViagem'],
        ],
        '_anon5_imp' => [
            'filhos' => [
                ['IBSCBS', 'TTribBPe'],
            ],
            'atributos' => [],
        ],
        'TTribBPe' => [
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
                ['gIBSUF', '_anon6_gIBSUF'],
                ['gIBSMun', '_anon7_gIBSMun'],
                ['vIBS', null],
                ['gCBS', '_anon8_gCBS'],
                ['gTribRegular', 'TTribRegular'],
                ['gTribCompraGov', 'TTribCompraGov'],
            ],
            'atributos' => [],
        ],
        '_anon6_gIBSUF' => [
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
        '_anon7_gIBSMun' => [
            'filhos' => [
                ['pIBSMun', null],
                ['gDif', 'TDif'],
                ['gDevTrib', 'TDevTrib'],
                ['gRed', 'TRed'],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon8_gCBS' => [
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
        '_anon9_total' => [
            'filhos' => [
                ['IBSCBSTot', 'TIBSCBSTot'],
            ],
            'atributos' => [],
        ],
        'TIBSCBSTot' => [
            'filhos' => [
                ['vBCIBSCBS', null],
                ['gIBS', '_anon10_gIBS'],
                ['gCBS', '_anon13_gCBS'],
                ['gEstornoCred', '_anon14_gEstornoCred'],
            ],
            'atributos' => [],
        ],
        '_anon10_gIBS' => [
            'filhos' => [
                ['gIBSUF', '_anon11_gIBSUF'],
                ['gIBSMun', '_anon12_gIBSMun'],
                ['vIBS', null],
            ],
            'atributos' => [],
        ],
        '_anon11_gIBSUF' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSUF', null],
            ],
            'atributos' => [],
        ],
        '_anon12_gIBSMun' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        '_anon13_gCBS' => [
            'filhos' => [
                ['vDif', null],
                ['vDevTrib', null],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        '_anon14_gEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        '_raiz_infBPe' => [
            'filhos' => [
                ['ide', '_anon2_ide'],
                ['detBPeTM', '_anon3_detBPeTM'],
                ['total', '_anon9_total'],
            ],
            'atributos' => [],
        ],
    ],
];
