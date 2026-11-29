#!/usr/bin/env python3
"""
Exporta o banco SQLite da Calculadora RTC (gerado pelos scripts Flyway do
repositório ReceitaFederal/calculadora-rtc-regime-regular) para arquivos PHP
que retornam arrays. Assim a biblioteca não depende de ext-pdo_sqlite e os
dados ficam em cache no OPcache.

Uso:
    bin/gerar-banco.sh /caminho/calculadora-rtc-regime-regular   # gera o .db
    python3 bin/gerar-dados.py calculadora.db src/Resources/dados

Cada tabela vira <TABELA>.php:  return [ <pk> => [coluna => valor, ...], ... ];
- INTEGER  -> int
- REAL     -> string (nunca float: evita erro de ponto flutuante nos cálculos)
- TEXT     -> string
- NULL     -> null
"""
import os
import sqlite3
import sys

IGNORAR = {"sqlite_stat1", "flyway_schema_history", "sqlite_sequence"}


def php_str(valor: str) -> str:
    return "'" + valor.replace("\\", "\\\\").replace("'", "\\'") + "'"


def php_valor(valor) -> str:
    if valor is None:
        return "null"
    if isinstance(valor, bool):
        return "1" if valor else "0"
    if isinstance(valor, int):
        return str(valor)
    if isinstance(valor, float):
        texto = repr(valor)
        if "e" in texto or "E" in texto:
            texto = format(valor, "f")
        return php_str(texto)
    if isinstance(valor, bytes):
        return php_str(valor.decode("utf-8"))
    return php_str(str(valor))


def main() -> int:
    if len(sys.argv) != 3:
        print(__doc__)
        return 1
    banco, destino = sys.argv[1], sys.argv[2]
    os.makedirs(destino, exist_ok=True)
    con = sqlite3.connect(banco)
    tabelas = [r[0] for r in con.execute(
        "SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")]
    for tabela in tabelas:
        if tabela in IGNORAR:
            continue
        info = con.execute(f"PRAGMA table_info('{tabela}')").fetchall()
        colunas = [c[1] for c in info]
        pks = [c[1] for c in sorted(info, key=lambda c: c[5]) if c[5] > 0]
        chave = pks[0] if len(pks) == 1 else None
        ordem = ", ".join(pks) if pks else "rowid"
        linhas = con.execute(f"SELECT * FROM {tabela} ORDER BY {ordem}").fetchall()
        caminho = os.path.join(destino, f"{tabela}.php")
        with open(caminho, "w", encoding="utf-8") as f:
            f.write("<?php\n\n// Gerado automaticamente por bin/gerar-dados.py - NÃO EDITAR.\n")
            f.write(f"// Tabela {tabela}: {len(linhas)} registro(s).\n\nreturn [\n")
            for linha in linhas:
                campos = ", ".join(
                    f"{php_str(c)} => {php_valor(v)}" for c, v in zip(colunas, linha))
                if chave is not None:
                    k = linha[colunas.index(chave)]
                    f.write(f"    {php_valor(k) if not isinstance(k, int) else k} => [{campos}],\n")
                else:
                    f.write(f"    [{campos}],\n")
            f.write("];\n")
        print(f"{tabela}: {len(linhas)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
