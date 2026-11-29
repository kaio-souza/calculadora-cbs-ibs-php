#!/usr/bin/env python3
"""
Compila os XSDs de grupo da Calculadora RTC (src/main/resources/xml/<doc>/grupo.xsd
do repositório calculadora-rtc-regime-regular) em mapas PHP com a ORDEM dos
elementos de cada tipo complexo. A biblioteca usa esses mapas para gerar XML
em PHP puro (sem ext-dom/ext-xml) e copia os XSDs para validação opcional.

Uso: python3 bin/compilar-xsd.py /caminho/calculadora-rtc-regime-regular/src/main/resources/xml src/Resources/xml
"""
import os
import shutil
import sys
import xml.etree.ElementTree as ET

XS = '{http://www.w3.org/2001/XMLSchema}'
DOCUMENTOS = ['nfe', 'nfce', 'cte', 'cte-simplificado', 'bpe', 'bpe-tm', 'nf3e', 'nfse']


class Compilador:
    def __init__(self):
        self.tipos = {}        # nome -> elemento complexType
        self.grupos = {}       # nome -> elemento group
        self.simples = set()   # nomes de simpleType
        self.vistos = set()
        self.saida = {}        # nome -> {'filhos': [...], 'atributos': [...]}
        self.anon = 0

    def carregar(self, caminho):
        caminho = os.path.normpath(caminho)
        if caminho in self.vistos:
            return
        self.vistos.add(caminho)
        raiz = ET.parse(caminho).getroot()
        base = os.path.dirname(caminho)
        for inc in raiz.findall(XS + 'include') + raiz.findall(XS + 'import'):
            loc = inc.get('schemaLocation')
            if loc and 'xmldsig' not in loc:
                self.carregar(os.path.join(base, loc))
        for t in raiz.findall(XS + 'complexType'):
            self.tipos[t.get('name')] = t
        for g in raiz.findall(XS + 'group'):
            self.grupos[g.get('name')] = g
        for s in raiz.findall(XS + 'simpleType'):
            self.simples.add(s.get('name'))
        return raiz

    @staticmethod
    def local(nome):
        return nome.split(':')[-1] if nome else nome

    def compilar_tipo(self, nome):
        if nome in self.saida or nome not in self.tipos:
            return
        self.saida[nome] = None
        self.saida[nome] = self.estrutura(self.tipos[nome])

    def estrutura(self, complexo):
        filhos, atributos = [], []
        self.percorrer(complexo, filhos, atributos)
        return {'filhos': filhos, 'atributos': atributos}

    def percorrer(self, no, filhos, atributos):
        for c in no:
            tag = c.tag.replace(XS, '')
            if tag in ('sequence', 'choice', 'all', 'complexContent', 'simpleContent'):
                self.percorrer(c, filhos, atributos)
            elif tag == 'extension':
                base = self.local(c.get('base'))
                if base in self.tipos:
                    self.compilar_tipo(base)
                    filhos.extend(self.saida[base]['filhos'])
                    atributos.extend(self.saida[base]['atributos'])
                self.percorrer(c, filhos, atributos)
            elif tag == 'group':
                g = self.grupos.get(self.local(c.get('ref')))
                if g is not None:
                    self.percorrer(g, filhos, atributos)
            elif tag == 'attribute':
                atributos.append(c.get('name'))
            elif tag == 'element':
                nome = c.get('name') or self.local(c.get('ref'))
                tipo = self.local(c.get('type'))
                inline = c.find(XS + 'complexType')
                if inline is not None:
                    self.anon += 1
                    tipo = '_anon%d_%s' % (self.anon, nome)
                    self.saida[tipo] = None
                    self.saida[tipo] = self.estrutura(inline)
                elif tipo in self.tipos:
                    self.compilar_tipo(tipo)
                else:
                    tipo = None  # tipo simples
                filhos.append([nome, tipo])


def php(v, nivel=0):
    pad = '    ' * nivel
    if v is None:
        return 'null'
    if isinstance(v, str):
        return "'" + v.replace('\\', '\\\\').replace("'", "\\'") + "'"
    if isinstance(v, list):
        if not v:
            return '[]'
        if all(not isinstance(x, (list, dict)) for x in v):
            return '[' + ', '.join(php(x) for x in v) + ']'
        return '[\n' + ''.join(pad + '    ' + php(x, nivel + 1) + ',\n' for x in v) + pad + ']'
    if isinstance(v, dict):
        return '[\n' + ''.join(pad + '    ' + php(k) + ' => ' + php(x, nivel + 1) + ',\n' for k, x in v.items()) + pad + ']'
    return str(v)


def main():
    if len(sys.argv) != 3:
        print(__doc__)
        return 1
    origem, destino = sys.argv[1], sys.argv[2]
    os.makedirs(destino, exist_ok=True)
    for doc in DOCUMENTOS:
        arquivo = os.path.join(origem, doc, 'grupo.xsd')
        if not os.path.exists(arquivo):
            continue
        comp = Compilador()
        raiz = comp.carregar(arquivo)
        elemento = raiz.find(XS + 'element')
        nome_raiz = elemento.get('name')
        comp.anon += 1
        tipo_raiz = '_raiz_' + nome_raiz
        comp.saida[tipo_raiz] = comp.estrutura(elemento.find(XS + 'complexType'))
        mapa = {
            'namespace': raiz.get('targetNamespace'),
            'raiz': nome_raiz,
            'tipoRaiz': tipo_raiz,
            'tipos': {k: v for k, v in comp.saida.items() if v is not None},
        }
        with open(os.path.join(destino, doc + '.php'), 'w', encoding='utf-8') as f:
            f.write('<?php\n\n// Gerado por bin/compilar-xsd.py a partir de xml/' + doc + '/grupo.xsd - NÃO EDITAR.\n\nreturn ' + php(mapa) + ';\n')
        alvo = os.path.join(destino, 'xsd', doc)
        if os.path.exists(alvo):
            shutil.rmtree(alvo)
        shutil.copytree(os.path.join(origem, doc), alvo)
        print(doc, len(mapa['tipos']), 'tipos')
    return 0


if __name__ == '__main__':
    sys.exit(main())
