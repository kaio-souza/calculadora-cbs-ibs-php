<?php

// Gerado por bin/compilar-xsd.py a partir de xml/cte-simplificado/grupo.xsd - NÃO EDITAR.

return [
    'namespace' => 'http://www.portalfiscal.inf.br/cte',
    'raiz' => 'infCte',
    'tipoRaiz' => '_raiz_infCte',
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
        '_anon3_imp' => [
            'filhos' => [
                ['IBSCBS', 'TTribCTe'],
            ],
            'atributos' => [],
        ],
        'TTribCTe' => [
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
        'TEstornoCred' => [
            'filhos' => [
                ['vIBSEstCred', null],
                ['vCBSEstCred', null],
            ],
            'atributos' => [],
        ],
        '_raiz_infCte' => [
            'filhos' => [
                ['ide', '_anon2_ide'],
                ['imp', '_anon3_imp'],
            ],
            'atributos' => [],
        ],
    ],
];
