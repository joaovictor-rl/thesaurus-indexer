import json
from concurrent.futures import ThreadPoolExecutor

from sickle import Sickle
from sickle.oaiexceptions import NoRecordsMatch

# revistas de Ciência da Informação com OAI-PMH aberto; os autores informam as palavras-chave,
# que servem de gabarito depois de filtradas pelo TBCI
REVISTAS = {
    "pci": "https://periodicos.ufmg.br/index.php/pci/oai",
    "encontros_bibli": "https://periodicos.ufsc.br/index.php/eb/oai",
    "informacao_informacao": "https://ojs.uel.br/revistas/uel/index.php/informacao/oai",
    "transinformacao": "https://periodicos.puc-campinas.edu.br/transinfo/oai",
    "rdbci": "https://periodicos.sbu.unicamp.br/ojs/index.php/rdbci/oai",
}


def primeiro(meta, campo):
    return ((meta.get(campo) or [""])[0] or "").strip()


def palavras_chave(meta):
    palavras = []
    for item in meta.get("subject") or []:
        for p in (item or "").split(";"):
            p = p.strip(" .")
            if p and p not in palavras:
                palavras.append(p)
    return palavras


def coletar(nome, url):
    artigos = []
    try:
        for registro in Sickle(url, timeout=60).ListRecords(metadataPrefix="oai_dc", ignore_deleted=True):
            meta = registro.metadata
            artigo = {"id": registro.header.identifier, "revista": nome,
                      "titulo": primeiro(meta, "title"), "resumo": primeiro(meta, "description"),
                      "palavras_chave": palavras_chave(meta), "idioma": primeiro(meta, "language")}
            if artigo["resumo"] and artigo["palavras_chave"]:
                artigos.append(artigo)
    except NoRecordsMatch:
        pass
    except Exception as erro:
        print(f"{nome}: parou com erro ({erro}); fica com o que já foi coletado")
    print(f"{nome}: {len(artigos)} artigos com resumo e palavras-chave")
    return artigos


if __name__ == "__main__":
    # as revistas são baixadas ao mesmo tempo, uma por thread
    with ThreadPoolExecutor(len(REVISTAS)) as grupo:
        resultados = grupo.map(coletar, REVISTAS.keys(), REVISTAS.values())
    with open("dados/artigos.jsonl", "w", encoding="utf-8") as saida:
        for artigos in resultados:
            for a in artigos:
                saida.write(json.dumps(a, ensure_ascii=False) + "\n")
