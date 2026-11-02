import json
import random
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor

import matplotlib.pyplot as plt

ALGORITMOS = ["tfidf", "mllm"]
# com pouco treino o resultado varia muito conforme os artigos sorteados, então esses tamanhos
# são sorteados 3 vezes e a curva usa a média; com muito treino uma rodada basta
REPETICOES = 3
LIMITE_REPETIR = 200


def ler(caminho):
    return [json.loads(l) for l in open(caminho, encoding="utf-8")]


def annif(*argumentos):
    subprocess.run(["annif", *argumentos, "--projects", "annif.cfg"], check=True, capture_output=True)


def medidas(sugeridos, certos):
    acertos = len(set(sugeridos) & set(certos))
    precisao = acertos / len(sugeridos) if sugeridos else 0
    revocacao = acertos / len(certos)
    f1 = 2 * precisao * revocacao / (precisao + revocacao) if acertos else 0
    return precisao, revocacao, f1


def avaliar(sugestoes, gabarito):
    # média por artigo: cada artigo pesa igual, tenha ele 2 ou 6 descritores certos
    linhas = [medidas(sugestoes.get(a["id"], []), a["descritores"]) for a in gabarito]
    termos = sum(len(sugestoes.get(a["id"], [])) for a in gabarito)
    return {"precisao": sum(l[0] for l in linhas) / len(linhas),
            "revocacao": sum(l[1] for l in linhas) / len(linhas),
            "f1": sum(l[2] for l in linhas) / len(linhas),
            "termos": termos / len(linhas)}


def treinar_e_indexar(algoritmo, treino):
    # o Annif sempre devolve os 5 termos de maior nota; depois avaliamos com os 3 e com os 5 primeiros
    amostra = f"dados/treino_{algoritmo}.jsonl"
    with open(amostra, "w", encoding="utf-8") as f:
        f.writelines(treino)
    annif("train", algoritmo, amostra)
    annif("index", algoritmo, "dados/annif_teste.jsonl", "--suffix", f".{algoritmo}", "--limit", "5", "--force")
    return {d["document_id"]: [r["label"] for r in d["results"]] for d in ler(f"dados/annif_teste.{algoritmo}.jsonl")}


def curva_do_algoritmo(algoritmo, treino, gabarito, eixo_x):
    f1_por_tamanho = []
    for n in eixo_x:
        sorteios = REPETICOES if n <= LIMITE_REPETIR else 1
        f1s = []
        for semente in range(sorteios):
            sugestoes = treinar_e_indexar(algoritmo, random.Random(semente).sample(treino, n))
            f1s.append(avaliar({k: v[:3] for k, v in sugestoes.items()}, gabarito)["f1"])
        f1_por_tamanho.append(sum(f1s) / len(f1s))
        print(f"Annif {algoritmo} com {n} artigos de treino: F1 {f1_por_tamanho[-1]:.0%}")
    # a última rodada usou o treino inteiro: é ela que vai para a tabela
    return f1_por_tamanho, sugestoes


def tamanhos(total):
    lista, n = [], 50
    while n < total:
        lista.append(n)
        n *= 2
    return lista + [total]


# o README principal é em inglês e o notebook em português, então o gráfico sai nas duas línguas
TEXTOS = {
    "en": {"arquivo": "resultados/curva.png",
           "llm": "LLM + TBCI: {:.0%} (no training, so the line is flat)",
           "x": "Annif training articles (log scale)",
           "y": "F1 on the test articles",
           "titulo": "How much training does Annif need to match the LLM?"},
    "pt": {"arquivo": "resultados/curva-pt.png",
           "llm": "LLM + TBCI: {:.0%} (não treina, por isso a linha é reta)",
           "x": "Artigos de treino do Annif (escala logarítmica)",
           "y": "F1 nos artigos de teste",
           "titulo": "Quanto treino o Annif precisa para alcançar o LLM?"},
}


def desenhar(curva, f1_llm, idioma):
    t = TEXTOS[idioma]
    plt.figure(figsize=(9, 5.5))
    plt.axhline(f1_llm, color="#c0392b", linewidth=2, linestyle="--")
    plt.text(curva["tamanhos"][0], f1_llm + 0.015, t["llm"].format(f1_llm), color="#c0392b")

    for algoritmo in ALGORITMOS:
        x, y = curva["tamanhos"], curva[algoritmo]
        nome = "TF-IDF" if algoritmo == "tfidf" else "MLLM"
        plt.plot(x, y, marker="o", linewidth=2, label=f"Annif {nome} (top 3)")
        plt.annotate(f"{y[-1]:.0%}", (x[-1], y[-1]), textcoords="offset points", xytext=(8, -4), fontsize=9)

    melhor = max(curva[a][-1] for a in ALGORITMOS)
    plt.xscale("log")
    plt.minorticks_off()
    plt.xticks(curva["tamanhos"], [str(n) for n in curva["tamanhos"]])
    plt.ylim(0, min(1, max(f1_llm, melhor) + 0.12))
    plt.gca().yaxis.set_major_formatter(lambda v, _: f"{v:.0%}")
    plt.xlabel(t["x"])
    plt.ylabel(t["y"])
    plt.title(t["titulo"])
    plt.grid(alpha=0.3)
    plt.legend(loc="lower right")
    plt.tight_layout()
    plt.savefig(t["arquivo"], dpi=150)
    plt.close()


if __name__ == "__main__":
    gabarito = ler("resultados/teste.jsonl")
    # linhas mais novas substituem as antigas do mesmo artigo (quando um erro foi refeito)
    llm = {r["id"]: r["descritores"] for r in ler("resultados/llm.jsonl")}
    if len(llm) < len(gabarito):
        print(f"Aviso: o LLM indexou só {len(llm)} de {len(gabarito)} artigos; os que faltam contam como erro.")

    if "--so-llm" in sys.argv:
        # refaz só a parte do LLM e reaproveita o Annif da última execução (não precisa coletar nem treinar)
        anteriores = json.load(open("resultados/numeros.json"))
        tabela, curva = anteriores["tabela"], anteriores["curva"]
        tabela["LLM + TBCI"] = avaliar(llm, gabarito)
    else:
        import nltk
        nltk.download("punkt_tab", quiet=True)  # usado pelo analisador de português do Annif
        annif("load-vocab", "tbci", "dados/tbci.ttl")
        treino = open("dados/annif_treino.jsonl", encoding="utf-8").readlines()

        tabela = {"LLM + TBCI": avaliar(llm, gabarito)}
        curva = {"tamanhos": tamanhos(len(treino))}
        # os dois algoritmos treinam ao mesmo tempo, cada um em uma thread (o Annif guarda cada modelo numa pasta própria)
        with ThreadPoolExecutor(len(ALGORITMOS)) as grupo:
            resultados = grupo.map(lambda a: curva_do_algoritmo(a, treino, gabarito, curva["tamanhos"]), ALGORITMOS)
            for algoritmo, (f1s, sugestoes) in zip(ALGORITMOS, resultados):
                curva[algoritmo] = f1s
                for quantos in (3, 5):
                    tabela[f"Annif {algoritmo.upper()} (top {quantos})"] = avaliar(
                        {k: v[:quantos] for k, v in sugestoes.items()}, gabarito)

    linhas = ["| Sistema | Precisão | Revocação | F1 | Termos por artigo |", "|---|---|---|---|---|"]
    for nome, m in tabela.items():
        linhas.append(f"| {nome} | {m['precisao']:.0%} | {m['revocacao']:.0%} | {m['f1']:.0%} | {m['termos']:.1f} |")
    texto = "\n".join(linhas)
    print(f"\n{len(gabarito)} artigos de teste, {curva['tamanhos'][-1]} de treino\n\n{texto}")

    open("resultados/tabela.md", "w", encoding="utf-8").write(texto + "\n")
    json.dump({"tabela": tabela, "curva": curva}, open("resultados/numeros.json", "w"), indent=2)
    for idioma in TEXTOS:
        desenhar(curva, tabela["LLM + TBCI"]["f1"], idioma)
