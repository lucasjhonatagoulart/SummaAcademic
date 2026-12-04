#!/usr/bin/env python3
"""Gera os pacotes de implantação do Summa para hospedagem compartilhada (Hostinger: pasta public_html).

    python3 tools/pacote.py            # grava em dist/

Saída:
  Summa-<versão>-completo.zip     instalação nova ou migração: o conteúdo vai direto para public_html
  Summa-<versão>-atualizacao.zip  atualização de um servidor que já roda o Summa (sem install/)

Os pacotes saem só com arquivos versionados no Git (git ls-files), então nunca levam
config.php, *.secret.php, uploads, bancos SQLite ou dados de teste, mesmo que existam na sua pasta.
"""
import os, re, subprocess, sys, zipfile

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
WEB = "htdocs/"

# Arquivos versionados que não vão para o servidor
SKIP = [
    r"^patrimonio/tests/",
    r"^patrimonio/(?:TODO|plan|research|README|GUIA-[A-Z-]+)\.md$",
    r"(?:^|/)config\.php$",          # garantia extra: configs reais nunca entram
    r"\.secret\.php$",
    r"\.sqlite$",
    r"(?:^|/)\.DS_Store$",
]
# Arquivos de fora de htdocs/ que entram no pacote (destino dentro de public_html)
EXTRA = {"banco/ti/schema.sql": "install/ti-schema.sql"}


def version() -> str:
    src = open(os.path.join(ROOT, "htdocs/app/bootstrap.php"), encoding="utf-8").read()
    return re.search(r"APP_VERSION = '([^']+)'", src).group(1)


def tracked() -> list[str]:
    out = subprocess.run(["git", "ls-files", "-z", WEB], cwd=ROOT, capture_output=True, check=True).stdout.decode()
    return sorted(p[len(WEB):] for p in out.split("\0") if p.startswith(WEB))


def build(path: str, files: list[tuple[str, str]]) -> None:
    with zipfile.ZipFile(path, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for src, dst in files:
            full = os.path.join(ROOT, src)
            if not os.path.isfile(full):
                continue  # apagado na pasta de trabalho e ainda não commitado
            info = zipfile.ZipInfo.from_file(full, dst)
            # 644 para arquivos: é o que a Hostinger espera (pastas ficam 755 ao extrair)
            info.external_attr = (0o100644 << 16)
            info.compress_type = zipfile.ZIP_DEFLATED
            with open(full, "rb") as fh:
                z.writestr(info, fh.read())
    print(f"{os.path.relpath(path, ROOT)}  ({len(files)} arquivos, {os.path.getsize(path) / 1024:.0f} KB)")


def main() -> int:
    v = version()
    dist = os.path.join(ROOT, "dist")
    os.makedirs(dist, exist_ok=True)
    rx = [re.compile(p) for p in SKIP]
    web = [p for p in tracked() if not any(r.search(p) for r in rx)]
    full = [(WEB + p, p) for p in web] + list(EXTRA.items())
    update = [(s, d) for s, d in full if not d.startswith("install/")]
    assert not any(d.endswith("config.php") or d.endswith(".secret.php") for _, d in full), "config ou segredo no pacote"
    build(os.path.join(dist, f"Summa-{v}-completo.zip"), full)
    build(os.path.join(dist, f"Summa-{v}-atualizacao.zip"), update)
    return 0


if __name__ == "__main__":
    sys.exit(main())
