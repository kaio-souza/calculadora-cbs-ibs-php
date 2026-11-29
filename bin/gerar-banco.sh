#!/usr/bin/env bash
# Atualiza os dados embarcados a partir do repositório ReceitaFederal/calculadora-rtc-regime-regular:
#  - gera o SQLite pelos scripts Flyway e exporta as tabelas para src/Resources/dados;
#  - compila os XSDs dos DF-e para src/Resources/xml.
# (O Simples Nacional usa o mesmo banco do regime regular.)
#
# Uso: bin/gerar-banco.sh /caminho/para/calculadora-rtc-regime-regular [saida.db]
set -euo pipefail

REPO="${1:?Informe o caminho do repositório calculadora-rtc-regime-regular}"
DB="${2:-$(mktemp -d)/calculadora.db}"
SQL="$REPO/flyway/sql"
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"

rm -f "$DB"
{
  # O Flyway desliga/religa FKs entre as migrações; aqui rodamos tudo numa conexão só.
  sed 's/PRAGMA foreign_keys *= *ON/PRAGMA foreign_keys = OFF/I' "$SQL/criacao/beforeMigrate.sql"
  sed 's/PRAGMA foreign_keys *= *ON/PRAGMA foreign_keys = OFF/I' "$SQL/criacao/B0001__sistema_tributario_completo.sql"
  for f in $(ls "$SQL"/manutencao/V*.sql | sort -V); do
    sed 's/PRAGMA foreign_keys *= *ON/PRAGMA foreign_keys = OFF/I' "$f"
    echo
  done
} | sqlite3 "$DB" > /dev/null

python3 "$RAIZ/bin/gerar-dados.py" "$DB" "$RAIZ/src/Resources/dados"
python3 "$RAIZ/bin/compilar-xsd.py" "$REPO/src/main/resources/xml" "$RAIZ/src/Resources/xml"
echo "Banco: $DB"
