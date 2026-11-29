<?php

// Gerado por bin/compilar-xsd.py a partir de xml/nfse/grupo.xsd - NÃO EDITAR.

return [
    'namespace' => 'http://www.sped.fazenda.gov.br/nfse',
    'raiz' => 'infNFSe',
    'tipoRaiz' => '_raiz_infNFSe',
    'tipos' => [
        'TCRTCIBSCBS' => [
            'filhos' => [
                ['cLocalidadeIncid', null],
                ['xLocalidadeIncid', null],
                ['pRedutor', null],
                ['valores', 'TCRTCValoresIBSCBS'],
                ['totCIBS', 'TCRTCTotalCIBS'],
            ],
            'atributos' => [],
        ],
        'TCRTCValoresIBSCBS' => [
            'filhos' => [
                ['vBC', null],
                ['vCalcReeRepRes', null],
                ['uf', 'TCRTCValoresIBSCBSUF'],
                ['mun', 'TCRTCValoresIBSCBSMun'],
                ['fed', 'TCRTCValoresIBSCBSFed'],
            ],
            'atributos' => [],
        ],
        'TCRTCValoresIBSCBSUF' => [
            'filhos' => [
                ['pIBSUF', null],
                ['pRedAliqUF', null],
                ['pAliqEfetUF', null],
            ],
            'atributos' => [],
        ],
        'TCRTCValoresIBSCBSMun' => [
            'filhos' => [
                ['pIBSMun', null],
                ['pRedAliqMun', null],
                ['pAliqEfetMun', null],
            ],
            'atributos' => [],
        ],
        'TCRTCValoresIBSCBSFed' => [
            'filhos' => [
                ['pCBS', null],
                ['pRedAliqCBS', null],
                ['pAliqEfetCBS', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalCIBS' => [
            'filhos' => [
                ['vTotNF', null],
                ['gIBS', 'TCRTCTotalIBS'],
                ['gCBS', 'TCRTCTotalCBS'],
                ['gTribRegular', 'TCRTCTotalTribRegular'],
                ['gTribCompraGov', 'TCRTCTotalTribCompraGov'],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalIBS' => [
            'filhos' => [
                ['vIBSTot', null],
                ['gIBSCredPres', 'TCRTCTotalIBSCredPres'],
                ['gIBSUFTot', 'TCRTCTotalIBSUF'],
                ['gIBSMunTot', 'TCRTCTotalIBSMun'],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalIBSCredPres' => [
            'filhos' => [
                ['pCredPresIBS', null],
                ['vCredPresIBS', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalIBSUF' => [
            'filhos' => [
                ['vDifUF', null],
                ['vIBSUF', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalIBSMun' => [
            'filhos' => [
                ['vDifMun', null],
                ['vIBSMun', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalCBS' => [
            'filhos' => [
                ['gCBSCredPres', 'TCRTCTotalCBSCredPres'],
                ['vDifCBS', null],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalCBSCredPres' => [
            'filhos' => [
                ['pCredPresCBS', null],
                ['vCredPresCBS', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalTribRegular' => [
            'filhos' => [
                ['pAliqEfeRegIBSUF', null],
                ['vTribRegIBSUF', null],
                ['pAliqEfeRegIBSMun', null],
                ['vTribRegIBSMun', null],
                ['pAliqEfeRegCBS', null],
                ['vTribRegCBS', null],
            ],
            'atributos' => [],
        ],
        'TCRTCTotalTribCompraGov' => [
            'filhos' => [
                ['pIBSUF', null],
                ['vIBSUF', null],
                ['pIBSMun', null],
                ['vIBSMun', null],
                ['pCBS', null],
                ['vCBS', null],
            ],
            'atributos' => [],
        ],
        '_raiz_infNFSe' => [
            'filhos' => [
                ['IBSCBS', 'TCRTCIBSCBS'],
            ],
            'atributos' => [],
        ],
    ],
];
