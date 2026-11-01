import json
import random
from urllib.parse import quote

from rdflib import Graph, Literal, Namespace
from rdflib.namespace import RDF, SKOS

import tesauro

SEMENTE = 42
TAMANHO_TESTE = 100  # pequeno porque o LLM roda em cada artigo de teste e a API grátis tem limite
TBCI = Namespace("http://tbci.local/termo/")


def gerar_vocabulario(termos):
    # o Annif lê o tesauro em SKOS: descritor = conceito, remissiva = sinônimo (altLabel)
    descritores = {t["termo"] for t in termos if not t["use"]}
    g = Graph()
    for t in termos:
        if t["termo"] in descritores:
            conceito = TBCI[quote(t["termo"])]
            g.add((conceito, RDF.type, SKOS.Concept))
            g.add((conceito, SKOS.prefLabel, Literal(t["termo"], lang="pt")))
            for campo, relacao in (("tg", SKOS.broader), ("te", SKOS.narrower), ("tr", SKOS.related)):
                for outro in t[campo]:
                    if outro in descritores:
                        g.add((conceito, relacao, TBCI[quote(outro)]))
        elif len(t["use"]) == 1 and t["use"][0] in descritores:
            g.add((TBCI[quote(t["use"][0])], SKOS.altLabel, Literal(t["termo"], lang="pt")))
    g.serialize("dados/tbci.ttl", format="turtle")
    return descritores


def escrever(caminho, linhas):
    with open(caminho, "w", encoding="utf-8") as f:
        for linha in linhas:
            f.write(json.dumps(linha, ensure_ascii=False) + "\n")


def para_annif(artigo):
    return {"document_id": artigo["id"],
            "text": " ".join(f"{artigo['titulo']}. {artigo['resumo']}".split()),
            "subjects": [{"label": d} for d in artigo["descritores"]]}


if __name__ == "__main__":
    termos = tesauro.carregar()
    mapa = tesauro.mapa_de_busca(termos)
    descritores = gerar_vocabulario(termos)

    artigos = []
    for linha in open("dados/artigos.jsonl", encoding="utf-8"):
        a = json.loads(linha)
        # gabarito = palavras-chave dos autores que existem no TBCI (algumas remissivas do PDF
        # apontam para termos que não são descritores; essas ficam de fora)
        a["descritores"] = [d for d in tesauro.descritores(a["palavras_chave"], mapa) if d in descritores]
        em_portugues = a["idioma"].lower().startswith(("pt", "por")) or not a["idioma"]
        if em_portugues and len(a["descritores"]) >= 2:
            artigos.append(a)

    random.Random(SEMENTE).shuffle(artigos)
    teste, treino = artigos[:TAMANHO_TESTE], artigos[TAMANHO_TESTE:]

    escrever("resultados/teste.jsonl", teste)
    escrever("dados/annif_teste.jsonl", map(para_annif, teste))
    escrever("dados/annif_treino.jsonl", map(para_annif, treino))
    print(f"{len(artigos)} artigos com 2 ou mais descritores do TBCI | "
          f"{len(treino)} para treinar o Annif | {len(teste)} para teste")
