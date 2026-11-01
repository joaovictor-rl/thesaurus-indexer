import json
import os
import time

from openai import RateLimitError

import tesauro
from indexador import indexar

SAIDA = "resultados/llm.jsonl"
PAUSA = 2  # segundos entre chamadas, para caber no limite do plano grátis


def tentar(artigo, mapa):
    for _ in range(3):
        try:
            return indexar(artigo["titulo"], artigo["resumo"], mapa)
        except RateLimitError:
            print("  limite da API; esperando 60 s...")
            time.sleep(60)
        except Exception as erro:  # resposta fora do formato, falha de rede...
            print(f"  erro: {erro}")
    return [], []  # depois de 3 tentativas, conta como artigo sem acerto


if __name__ == "__main__":
    mapa = tesauro.mapa_de_busca(tesauro.carregar())
    teste = [json.loads(l) for l in open("resultados/teste.jsonl", encoding="utf-8")]
    # se a execução parar no meio, rodar de novo continua de onde parou
    feitos = {json.loads(l)["id"] for l in open(SAIDA, encoding="utf-8")} if os.path.exists(SAIDA) else set()

    with open(SAIDA, "a", encoding="utf-8") as saida:
        for i, artigo in enumerate(teste, 1):
            if artigo["id"] in feitos:
                continue
            descritores, sem_par = tentar(artigo, mapa)
            saida.write(json.dumps({"id": artigo["id"], "descritores": descritores,
                                    "sem_par": sem_par}, ensure_ascii=False) + "\n")
            saida.flush()
            print(f"{i}/{len(teste)} {descritores}")
            time.sleep(PAUSA)
