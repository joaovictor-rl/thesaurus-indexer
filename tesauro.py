import json
import os
import sys
import unicodedata

PLURAIS = [("oes", "ao"), ("aes", "ao"), ("ais", "al"), ("eis", "el"),
           ("ois", "ol"), ("ns", "m"), ("s", "")]


def carregar(caminho="tbci.json"):
    # o tesauro não vem com o projeto; ver extrair_tbci.py
    if not os.path.exists(caminho):
        sys.exit(f"{caminho} não encontrado. Baixe o PDF do TBCI no site do Ibict "
                 "e rode: python extrair_tbci.py TBCI.pdf")
    return json.load(open(caminho, encoding="utf-8"))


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
