"""Gera banco/ti/demo.sql: computadores e chamados fictícios para demonstrar o Setor de TI.
Uso: python3 tools/gerar_demo_ti.py   (importar o arquivo pelo phpMyAdmin depois do schema.sql)"""
import datetime, json, os, random

random.seed(2026)
now = datetime.datetime(2026, 12, 1, 9, 0)
iso = lambda d: d.strftime("%Y-%m-%dT%H:%M:%S.000Z")
sql_str = lambda s: "'" + s.replace("\\", "\\\\").replace("'", "''") + "'"

perfis = [  # plataforma, cpu, ram [(gb, marca)], ram tipo, freq, ssd, placa-mãe
    ("Intel 2ª Geração", "Core i3-2120", [(4, "Kingston")], "DDR3", "1333", "", ("ASUS", "P8H61-M")),
    ("Intel 4ª Geração", "Core i5-4570", [(4, "Kingston"), (4, "Kingston")], "DDR3", "1600", "240 GB", ("Gigabyte", "H81M-S2PV")),
    ("Intel 8ª Geração", "Core i5-8400", [(8, "Crucial"), (8, "Crucial")], "DDR4", "2666", "480 GB", ("ASRock", "H310CM-HDV")),
    ("Intel 10ª Geração", "Core i5-10400", [(16, "Kingston")], "DDR4", "2666", "512 GB", ("Dell", "OptiPlex 3080")),
    ("Intel 12ª Geração", "Core i5-12400", [(16, "Corsair")], "DDR4", "3200", "512 GB", ("Dell", "OptiPlex 7000")),
    ("Intel Legado III", "Core 2 Duo E7500", [(2, "Markvision")], "DDR2", "800", "", ("Foxconn", "G41MXE")),
]
locais = [  # local, unidade, setor, usuário, quantidade, perfis possíveis
    ("Campus Centro", "Bloco A", "Laboratório de Informática 1", "", 8, [3, 4]),
    ("Campus Centro", "Bloco A", "Secretaria Acadêmica", "Mariana Souza", 3, [1, 2]),
    ("Campus Centro", "Bloco B", "Biblioteca", "Carla Menezes", 2, [0, 5]),
    ("Campus Centro", "Bloco B", "Financeiro", "Rogério Batista", 2, [2]),
    ("Campus Norte", "Prédio 1", "Recepção", "Paulo Andrade", 1, [1]),
    ("Campus Norte", "Prédio 1", "Coordenação de Cursos", "Juliana Costa", 2, [2, 3]),
    ("Campus Norte", "Prédio 2", "Laboratório de Química", "", 1, [0]),
]
monitores = [("LG", "22\"", "22MK400H"), ("Samsung", "24\"", "S24R350"), ("AOC", "19\"", "E970SWNL"), ("Dell", "24\"", "P2422H")]
pcs = []
n = 0
for local, und, setor, usuario, qtd, ps in locais:
    for i in range(qtd):
        n += 1
        plat, cpu, ram, rt, freq, ssd, (mbm, mbmod) = perfis[random.choice(ps)]
        mon = random.choice(monitores)
        status = "manutenção" if n == 6 else ("estoque" if n == 21 else "em uso")
        criado = now - datetime.timedelta(days=200 - n * 5)
        pcs.append(("PC-%04d" % n, {
            "patrimonio": str(1000 + n), "local": local, "und": und, "setor": setor, "usuario": usuario, "status": status,
            "mbMarca": mbm, "mbModelo": mbmod, "cpu": cpu, "plataforma": plat, "ano": {"Intel Legado III": 2009, "Intel 2ª Geração": 2011, "Intel 4ª Geração": 2013, "Intel 8ª Geração": 2017, "Intel 10ª Geração": 2020, "Intel 12ª Geração": 2022}[plat],
            "ram": [{"gb": g, "marca": m} for g, m in ram], "ramTipo": rt, "ramFreq": freq, "ssdCap": ssd, "ssdModelo": "A400" if ssd else "", "ssdMarca": "Kingston" if ssd else "",
            "fonteW": 400, "fonteMarca": "C3Tech", "monMarca": mon[0], "monTam": mon[1], "monModelo": mon[2], "obs": "",
            "historico": [{"t": iso(criado), "by": None, "msg": "Cadastro do computador"}], "updated": iso(criado)}))

def pc(i): return dict(pcs[i - 1][1], id=pcs[i - 1][0])
nome = lambda p: p["setor"] + (" · " + p["usuario"] if p["usuario"] else "") + " (" + p["id"] + ")"
chamados = [  # pc (ou None), categoria, tipo, título, descrição, urgência, dias atrás, situação
    (2, "Computador", "Limpeza de software", "Computador muito lento", "Demora vários minutos para abrir o sistema acadêmico e o navegador.", "Normal", 6, "em andamento"),
    (6, "Computador", "Troca de pasta térmica", "Desliga sozinho à tarde", "O computador desliga depois de algumas horas de uso, principalmente à tarde.", "Urgente", 4, "agendada"),
    (None, "Rede", "Wi-Fi lento ou sem sinal", "Wi-Fi não chega na sala 12", "Os alunos não conseguem conectar no Wi-Fi no fundo da sala 12.", "Normal", 3, "aberta"),
    (None, "Projetor", "Lâmpada queimada ou fraca", "Imagem fraca no projetor", "A imagem do projetor da sala 201 está muito escura mesmo com a luz apagada.", "Normal", 2, "aberta"),
    (12, "Computador", "Instalação de software", "Instalar o pacote de escritório", "Preciso do editor de planilhas para fechar o relatório mensal.", "Baixa", 15, "concluída"),
    (9, "Computador", "Remoção de vírus", "Janelas de propaganda abrindo", "Aparecem janelas de propaganda sozinhas no navegador.", "Urgente", 20, "concluída"),
]
os_docs, osx_docs = [], []
for k, (pci, cat, tipo, titulo, desc, urg, dias, st) in enumerate(chamados, 1):
    p = pc(pci) if pci else None
    criado = now - datetime.timedelta(days=dias)
    oid = "OS-%04d" % k
    os_docs.append((oid, {"titulo": titulo, "categoria": cat, "pcId": p["id"] if p else "", "pcNome": nome(p) if p else "", "local": p["local"] if p else "Campus Centro",
        "setor": p["setor"] if p else ("Sala 12" if cat == "Rede" else "Sala 201"), "outro": "" if p else ("Sala 12, fundo da sala" if cat == "Rede" else "Projetor da sala 201"),
        "tipo": tipo, "urgencia": urg, "descricao": desc, "contato": "Ramal 2" + str(10 + k), "dataPreferida": "", "solicitanteId": "", "criadoEm": iso(criado), "numero": oid}))
    if st != "aberta":
        hist = [{"t": iso(criado + datetime.timedelta(hours=2)), "by": "", "msg": "Atendimento iniciado"}]
        x = {"status": st, "tecnicoId": "", "historico": hist, "atualizadoEm": iso(criado + datetime.timedelta(hours=3))}
        if st == "agendada": x["agendadoPara"] = (now + datetime.timedelta(days=2)).strftime("%Y-%m-%d")
        if st == "concluída": x.update(concluidaEm=iso(criado + datetime.timedelta(days=1)), concluidoPor="", nota="Resolvido no local; equipamento testado com o usuário.")
        osx_docs.append((oid, x))

lines = ["-- Setor de TI: dados de demonstração (fictícios). Importe depois do schema.sql, num banco sem dados.",
         "-- Gerado por tools/gerar_demo_ti.py.", "SET NAMES utf8mb4;", ""]
for col, docs in (("pcs", pcs), ("os", os_docs), ("osx", osx_docs)):
    for did, data in docs:
        lines.append("INSERT INTO docs (colecao, doc_id, dados, atualizado_em) VALUES (%s, %s, %s, NOW());" % (sql_str(col), sql_str(did), sql_str(json.dumps(data, ensure_ascii=False))))
    lines.append("INSERT INTO versoes (colecao, versao) VALUES (%s, 1) ON DUPLICATE KEY UPDATE versao = versao + 1;" % sql_str(col))
    lines.append("")
out = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "banco", "ti", "demo.sql")
open(out, "w", encoding="utf-8").write("\n".join(lines))
print(f"{len(pcs)} computadores, {len(os_docs)} chamados -> {os.path.normpath(out)}")
