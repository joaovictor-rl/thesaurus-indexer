import json
import re
import subprocess
import sys

# rótulos do TBCI: ING/ESP = tradução, UP = usado por, USE = use, TG = termo geral,
# TE = termo específico, TR = termo relacionado, NE = nota explicativa, CAT = categoria
ROTULOS = {"ING:": "ing", "ESP:": "esp", "UP": "up", "USE": "use",
           "TG": "tg", "TE": "te", "TR": "tr", "NE:": "ne", "CAT:": "cat"}
LISTAS = {"use", "up", "tg", "te", "tr", "cat"}

padrao_rotulo = re.compile(r"^\s+(ING:|ESP:|UP|USE|TG|TE|TR|NE:|CAT:)\s+(.*)$")


def ler_linhas(caminho_pdf):
    texto = subprocess.run(["pdftotext", "-layout", caminho_pdf, "-"],
                           capture_output=True, text=True, check=True).stdout
    linhas = texto.replace("\f", "").splitlines()
    # só a parte "alfabético-estruturada" tem todos os termos com seus rótulos
    inicio = next(i for i, l in enumerate(linhas) if "ORDEM ALFABÉTICO- ESTRUTURADA" in l)
    fim = next(i for i, l in enumerate(linhas) if l.strip() == "ORDEM SISTEMÁTICA")
    return linhas[inicio + 1:fim]


def novo_termo(nome):
    return {"termo": nome, "ing": "", "esp": "", "ne": "",
            "use": [], "up": [], "tg": [], "te": [], "tr": [], "cat": []}


def extrair(linhas):
    termos = []
    atual = None
    campo = None
    anterior_vazia = True

    for linha in linhas:
        if not linha.strip():
            anterior_vazia = True
            continue

        # CAT é sempre o último campo, então texto na coluna 0 depois dele já é termo novo
        if not linha[0].isspace() and (anterior_vazia or campo == "cat"):
            atual = novo_termo(linha.strip())
            termos.append(atual)
            campo = None
        elif atual is not None:
            m = padrao_rotulo.match(linha)
            if m:
                campo = ROTULOS[m.group(1)]
                valor = m.group(2).strip()
            else:
                valor = linha.strip()  # continuação do campo da linha anterior

            if campo in LISTAS:
                if valor:
                    atual[campo].append(valor)
            elif campo:
                atual[campo] = (atual[campo] + " " + valor).strip()

        anterior_vazia = False

    return termos


if __name__ == "__main__":
    # uso: python extrair_tbci.py TBCI.pdf
    termos = extrair(ler_linhas(sys.argv[1]))
    json.dump(termos, open("tbci.json", "w", encoding="utf-8"), ensure_ascii=False, indent=2)
    descritores = sum(1 for t in termos if not t["use"])
    print(f"{len(termos)} entradas | {descritores} descritores | {len(termos) - descritores} remissivas (USE)")
