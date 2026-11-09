import csv
import json
import os
import sys
import unicodedata

PLURAIS = [("oes", "ao"), ("aes", "ao"), ("ais", "al"), ("eis", "el"),
           ("ois", "ol"), ("ns", "m"), ("s", "")]


def carregar(caminho=None):
    # o tesauro não vem com o projeto. Aceita três formatos:
    #   .json  gerado pelo extrair_tbci.py a partir do PDF do TBCI
    #   .csv   colunas termo, use, up, tg, te, tr (vários valores separados por ";")
    #   SKOS   (.ttl, .rdf, .xml, .nt, .jsonld), o formato em que muitos tesauros são publicados
    # Para usar outro vocabulário: TESAURO=meu_tesauro.csv python 3_indexar_llm.py
    caminho = caminho or os.environ.get("TESAURO", "tbci.json")
    if not os.path.exists(caminho):
        sys.exit(f"{caminho} não encontrado. Para o TBCI, baixe o PDF no site do Ibict e rode: "
                 "python extrair_tbci.py TBCI.pdf. Para outro vocabulário, use TESAURO=arquivo.csv")
    extensao = os.path.splitext(caminho)[1].lower()
    if extensao == ".json":
        return json.load(open(caminho, encoding="utf-8"))
    if extensao == ".csv":
        return carregar_csv(caminho)
    return carregar_skos(caminho)


def carregar_csv(caminho):
    termos = []
    with open(caminho, encoding="utf-8-sig", newline="") as f:
        for linha in csv.DictReader(f):
            linha = {(k or "").strip().lower(): (v or "") for k, v in linha.items()}
            if not linha.get("termo", "").strip():
                continue
            termo = {"termo": linha["termo"].strip()}
            for campo in ("use", "up", "tg", "te", "tr"):
                termo[campo] = [v.strip() for v in linha.get(campo, "").split(";") if v.strip()]
            termos.append(termo)
    return termos


def carregar_skos(caminho):
    # conceito = descritor (prefLabel); altLabel vira remissiva (USE) para o descritor
    from rdflib import Graph
    from rdflib.namespace import RDF, SKOS

    g = Graph()
    g.parse(caminho)

    def rotulo(conceito):
        rotulos = list(g.objects(conceito, SKOS.prefLabel))
        # prefere o rótulo em português quando o tesauro tem vários idiomas
        pt = [r for r in rotulos if (r.language or "").startswith("pt")]
        sem_idioma = [r for r in rotulos if not r.language]
        escolhido = (pt or sem_idioma or rotulos or [None])[0]
        return str(escolhido) if escolhido is not None else None

    termos = []
    for conceito in g.subjects(RDF.type, SKOS.Concept):
        nome = rotulo(conceito)
        if not nome:
            continue
        relacoes = {campo: [n for n in map(rotulo, g.objects(conceito, rel)) if n]
                    for campo, rel in (("tg", SKOS.broader), ("te", SKOS.narrower), ("tr", SKOS.related))}
        sinonimos = [str(a) for a in g.objects(conceito, SKOS.altLabel)
                     if not a.language or a.language.startswith("pt")]
        termos.append({"termo": nome, "use": [], "up": sinonimos, **relacoes})
        termos += [{"termo": s, "use": [nome], "up": [], "tg": [], "te": [], "tr": []} for s in sinonimos]
    return termos


def normalizar(texto):
    texto = unicodedata.normalize("NFKD", texto.lower())
    texto = "".join(c for c in texto if not unicodedata.combining(c))
    return " ".join(texto.replace("-", " ").split())


def singular_palavra(p):
    if len(p) <= 3:
        return p
    for fim, troca in PLURAIS:
        if p.endswith(fim):
            return p[: -len(fim)] + troca
    return p


def singular(chave):
    # aproximação: tira o plural de cada palavra pelas terminações mais comuns do português
    return " ".join(singular_palavra(p) for p in chave.split())


def mapa_de_busca(termos):
    # cada forma de escrever um termo aponta para o descritor autorizado;
    # as remissivas (USE) apontam para o descritor que as substitui
    mapa = {}
    for t in termos:
        if not t["use"]:
            destino = t["termo"]
        elif len(t["use"]) == 1:
            destino = t["use"][0]
        else:
            continue  # USE com mais de uma opção é ambíguo
        chave = normalizar(t["termo"])
        mapa[chave] = destino
        mapa.setdefault(singular(chave), destino)
    return mapa


def descritores(palavras, mapa):
    achados = []
    for p in palavras:
        chave = normalizar(p)
        destino = mapa.get(chave) or mapa.get(singular(chave))
        if destino and destino not in achados:
            achados.append(destino)
    return achados
