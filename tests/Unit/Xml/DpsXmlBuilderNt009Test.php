<?php

namespace Nfse\Tests\Unit\Xml;

use Nfse\Dto\Nfse\DpsData;
use Nfse\Support\IdGenerator;
use Nfse\Xml\DpsXmlBuilder;

function dpsLeiauteNt009(?string $finNfse, ?string $motivoEmisTI = null, ?array $ibscbs = null): DpsData
{
    return new DpsData([
        '@attributes' => ['versao' => '1.01'],
        'infDPS' => [
            '@attributes' => ['Id' => IdGenerator::generateDpsId('12345678000199', '3550308', '1', '1001')],
            'tpAmb' => 2,
            'dhEmi' => '2026-10-28T10:00:00-03:00',
            'verAplic' => '1.0',
            'serie' => '1',
            'nDPS' => '1001',
            'dCompet' => '2026-10-28',
            'tpEmit' => 1,
            'cMotivoEmisTI' => $motivoEmisTI,
            'finNFSe' => $finNfse,
            'cLocEmi' => '3550308',
            'prest' => [
                'CNPJ' => '12345678000199',
                'IM' => '12345',
                'regTrib' => [
                    'opSimpNac' => 3,
                    'regApTribSN' => 1,
                    'regEspTrib' => 0,
                ],
            ],
            'toma' => [
                'CPF' => '11122233344',
                'xNome' => 'Tomador Exemplo',
            ],
            'serv' => [
                'locPrest' => ['cLocPrestacao' => '3550308'],
                'cServ' => [
                    'cTribNac' => '010701',
                    'xDescServ' => 'Hospedagem de sites',
                    'cNBS' => '115031000',
                ],
            ],
            'valores' => [
                'vServPrest' => ['vServ' => 100.00],
                'trib' => [
                    'tribMun.tribISSQN' => 1,
                    'tribMun.tpRetISSQN' => 1,
                    'totTrib.vTotTrib.vTotTribFed' => 0,
                    'totTrib.vTotTrib.vTotTribEst' => 0,
                    'totTrib.vTotTrib.vTotTribMun' => 0,
                ],
            ],
            'IBSCBS' => $ibscbs,
        ],
    ]);
}

it('writes the NT 009 layout when finNFSe is informed', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0'));

    expect($xml)->toContain('<tpEmit>1</tpEmit><finNFSe>0</finNFSe><cLocEmi>3550308</cLocEmi>')
        ->and($xml)->toContain('<cNBS>115031000</cNBS><xDescServ>Hospedagem de sites</xDescServ></cServ>');
});

it('writes indDest in infDPS after the tomador and passes the produção restrita schema', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0'));

    // Produção restrita 24/11/2026: "invalid child element 'serv'... expected 'toma, indDest'".
    expect($xml)->toContain('</toma><indDest>0</indDest><serv>')
        ->and(validarContraSchema($xml, 'DPS_v1.01.xsd', 'schemas-prodrest-20261124'))->toBeTrue();
});

it('writes a valid NT 009 DPS for a MEI without tomador', function () {
    $dps = new DpsData([
        '@attributes' => ['versao' => '1.01'],
        'infDPS' => [
            '@attributes' => ['Id' => IdGenerator::generateDpsId('12345678000199', '1721000', '1', '1')],
            'tpAmb' => 2, 'dhEmi' => '2026-11-26T10:00:00-03:00', 'verAplic' => '1.0', 'serie' => '1', 'nDPS' => '1',
            'dCompet' => '2026-11-26', 'tpEmit' => 1, 'finNFSe' => '0', 'cLocEmi' => '1721000',
            'prest' => ['CNPJ' => '12345678000199', 'IM' => '2496370', 'regTrib' => ['opSimpNac' => 2, 'regEspTrib' => 0]],
            'serv' => ['locPrest' => ['cLocPrestacao' => '1721000'], 'cServ' => ['cTribNac' => '010701', 'xDescServ' => 'Suporte técnico']],
            'valores' => ['vServPrest' => ['vServ' => 100.00], 'trib' => ['tribMun' => ['tribISSQN' => 1, 'tpRetISSQN' => 1], 'totTrib' => ['indTotTrib' => 0]]],
        ],
    ]);
    $xml = (new DpsXmlBuilder)->build($dps);

    expect($xml)->toContain('</prest><indDest>0</indDest><serv>')
        ->and(validarContraSchema($xml, 'DPS_v1.01.xsd', 'schemas-prodrest-20261124'))->toBeTrue();
});

it('moves indDest and dest out of IBSCBS in the NT 009 layout', function () {
    $ibscbs = ['indDest' => 1, 'dest' => ['CPF' => '52998224725', 'xNome' => 'Destinatario']] + ibscbsBasico();
    unset($ibscbs['indDest']);
    $ibscbs = ['indDest' => 1] + $ibscbs;
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0', null, $ibscbs));

    expect($xml)->toContain('</toma><indDest>1</indDest><dest><CPF>52998224725</CPF><xNome>Destinatario</xNome></dest><serv>')
        ->and(substr_count($xml, '<indDest>'))->toBe(1)
        ->and(validarContraSchema($xml, 'DPS_v1.01.xsd', 'schemas-prodrest-20261124'))->toBeTrue();
});

it('writes finNFSe after cMotivoEmisTI', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0', '4'));

    expect($xml)->toContain('<tpEmit>1</tpEmit><cMotivoEmisTI>4</cMotivoEmisTI><finNFSe>0</finNFSe><cLocEmi>');
});

it('keeps the current layout when finNFSe is not informed', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009(null));

    expect($xml)->not->toContain('finNFSe')
        ->and($xml)->toContain('<cTribNac>010701</cTribNac><xDescServ>Hospedagem de sites</xDescServ><cNBS>115031000</cNBS>')
        ->and(validarContraSchema($xml, 'DPS_v1.01.xsd'))->toBeTrue();
});

function ibscbsBasico(array $gIbscbs = []): array
{
    return [
        'cIndOp' => '100301',
        'indDest' => 0,
        'valores' => ['trib' => ['gIBSCBS' => ['CST' => '000', 'cClassTrib' => '000001'] + $gIbscbs]],
    ];
}

it('writes CST and cClassTrib directly in trib in the NT 009 layout', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0', null, ibscbsBasico()));

    expect($xml)->toContain('<valores><trib><CST>000</CST><cClassTrib>000001</cClassTrib></trib></valores></IBSCBS>')
        ->and($xml)->not->toContain('gIBSCBS');
});

it('keeps only the remaining fields in gIBSCBS in the NT 009 layout', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0', null, ibscbsBasico(['cCredPres' => '01'])));

    expect($xml)->toContain('<trib><CST>000</CST><cClassTrib>000001</cClassTrib><gIBSCBS><cCredPres>01</cCredPres></gIBSCBS></trib>');
});

it('writes finNFSe only in infDPS in the NT 009 layout', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009('0', null, ['finNFSe' => '0'] + ibscbsBasico()));

    expect(substr_count($xml, '<finNFSe>'))->toBe(1)
        ->and($xml)->toContain('<IBSCBS><cIndOp>100301</cIndOp>');
});

it('keeps CST and cClassTrib in gIBSCBS in the current layout', function () {
    $xml = (new DpsXmlBuilder)->build(dpsLeiauteNt009(null, null, ['finNFSe' => '0', 'indFinal' => 0] + ibscbsBasico()));

    expect($xml)->toContain('<IBSCBS><finNFSe>0</finNFSe>')
        ->and($xml)->toContain('<trib><gIBSCBS><CST>000</CST><cClassTrib>000001</cClassTrib></gIBSCBS></trib>')
        ->and(validarContraSchema($xml, 'DPS_v1.01.xsd'))->toBeTrue();
});
