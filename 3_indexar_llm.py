import json
import os
import sys
import time

from openai import RateLimitError

import tesauro
from indexador import indexar

SAIDA = "resultados/llm.jsonl"
PAUSA = 2  # segundos entre chamadas, para caber no limite do plano grátis


def tentar(artigo, mapa):
    for tentativa in range(3):
        try:
            return indexar(artigo["titulo"], artigo["resumo"], mapa)
        except RateLimitError:
            # limite por minuto passa esperando; se continuar, é o limite do dia, e o artigo
            # não pode ser gravado como "sem resposta", senão conta como erro da IA
            if tentativa == 2:
                sys.exit("Limite da API atingido. Rode esta etapa de novo mais tarde: ela continua de onde parou.")
            print("  limite da API; esperando 60 s...")
            time.sleep(60)
        except Exception as erro:  # resposta fora do formato, falha de rede...
            print(f"  erro: {erro}")
    return None


if __name__ == "__main__":
    mapa = tesauro.mapa_de_busca(tesauro.carregar())
    teste = [json.loads(l) for l in open("resultados/teste.jsonl", encoding="utf-8")]
    # se a execução parar no meio, rodar de novo continua de onde parou (e tenta de novo os que deram erro)
    anteriores = [json.loads(l) for l in open(SAIDA, encoding="utf-8")] if os.path.exists(SAIDA) else []
    feitos = {r["id"] for r in anteriores if not r.get("erro")}

    with open(SAIDA, "a", encoding="utf-8") as saida:
        for i, artigo in enumerate(teste, 1):
            if artigo["id"] in feitos:
                continue
            resultado = tentar(artigo, mapa)
            descritores, sem_par = resultado or ([], [])
            saida.write(json.dumps({"id": artigo["id"], "descritores": descritores, "sem_par": sem_par,
                                    "erro": resultado is None}, ensure_ascii=False) + "\n")
            saida.flush()
            print(f"{i}/{len(teste)} {descritores}")
            time.sleep(PAUSA)
