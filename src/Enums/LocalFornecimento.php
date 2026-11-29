<?php

namespace CalculadoraCbsIbs\Enums;

/**
 * Local de fornecimento (DF-e) do indicador de operação da NFS-e (cIndOp).
 */
final class LocalFornecimento
{
    const DESCRICOES = [
        1 => 'Endereço diverso do fornecedor, adquirente ou destinatário',
        2 => 'Local da prestação do serviço diverso do estabelecimento do fornecedor',
        3 => 'Endereço do destinatário',
        4 => 'Endereço fornecido para entrega do bem',
        5 => 'Estabelecimento do fornecedor como local da prestação',
        6 => 'Local do porto como local da prestação',
        7 => 'Local da prestação correspondente à extensão da via explorada, proporcionalmente ao território dos entes tributantes',
        8 => 'Local da retirada do bem',
        9 => 'Local de início do transporte',
        10 => 'Local do domicílio principal do destinatário residente ou domiciliado no País, caso o adquirente não seja residente ou domiciliado no País',
        11 => 'Local do domicílio principal do adquirente residente ou domiciliado no País. Nas aquisições indicadas no art. 11, §4º, II, considera-se domicílio principal do adquirente o estabelecimento matriz',
        12 => 'local do domicílio principal do destinatário residente ou domiciliado no País',
        13 => 'Local do evento a que se refere o serviço',
        14 => 'Localidade do imóvel',
        15 => 'Estabelecimento do fornecedor como o local da entrega ou disponibilização do bem ao destinatário',
        16 => 'Local da realização da operação e sua retirada',
        17 => 'Endereço do destinatário fornecido para entrega ou disponibilização (assim considerado o destino final indicado pelo adquirente)',
        18 => 'Local onde se encontra o bem móvel material',
        19 => 'Local onde se encontra o bem móvel material (Local da retirada)',
        20 => 'Local do domicílio principal do adquirente (estabelecimento matriz)',
        21 => 'Domicílio principal do destinatário',
        22 => 'Local de instalação do terminal',
        23 => 'Local do domicílio principal do adquirente (assim considerada a matriz), nas aquisições realizadas de forma centralizada por contribuinte sujeito ao regime regular do IBS e da CBS que possui mais de um estabelecimento e que não estejam sujeitas a vedação à apropriação de créditos',
        24 => 'Local da entrega ou disponibilização',
        25 => 'Local do estabelecimento principal do adquirente (assim considerada a matriz), conforme §4º do art. 11',
        26 => 'Local do estabelecimento do agente ou de seus representados que figurem na posição devedora da liquidação financeira apurada pela Câmara de Comercialização de Energia Elétrica',
        27 => 'Local do estabelecimento principal do fornecedor',
        28 => 'Local do estabelecimento principal do adquirente',
        29 => 'Localidade do Imóvel (BICE)',
    ];

    private function __construct()
    {
    }

    /** @return string|null */
    public static function descricao(?int $codigo)
    {
        return $codigo !== null && isset(self::DESCRICOES[$codigo]) ? self::DESCRICOES[$codigo] : null;
    }
}
