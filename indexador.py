import json
import os
import sys

from openai import OpenAI

import tesauro

# qualquer API no formato da OpenAI serve; o padrão é o Groq, que tem plano gratuito
cliente = OpenAI(base_url=os.getenv("IA_URL", "https://api.groq.com/openai/v1"),
                 api_key=os.environ["IA_CHAVE"])
MODELO = os.getenv("IA_MODELO", "openai/gpt-oss-120b")

INSTRUCAO = """Você é um indexador de documentos de Ciência da Informação.
Leia o título e o resumo abaixo e liste de 3 a 8 conceitos principais do documento.
Escreva cada conceito como um termo curto em português, no estilo de um tesauro
(substantivos, de preferência no plural, como "bibliotecas universitárias").
Responda apenas com JSON neste formato: {"conceitos": ["...", "..."]}

Título: {titulo}
Resumo: {resumo}"""


def extrair_conceitos(titulo, resumo):
    resposta = cliente.chat.completions.create(
        model=MODELO,
        max_tokens=1000,
        messages=[{"role": "user",
                   "content": INSTRUCAO.replace("{titulo}", titulo).replace("{resumo}", resumo)}],
    )
    texto = resposta.choices[0].message.content.strip()
    texto = texto.removeprefix("```json").removeprefix("```").removesuffix("```")
    return json.loads(texto)["conceitos"]


def indexar(titulo, resumo, mapa):
    # a IA só identifica os conceitos; quem decide o termo final é o tesauro,
    # então a resposta sempre sai em descritores autorizados do TBCI
    conceitos = extrair_conceitos(titulo, resumo)
    sem_par = [c for c in conceitos if not tesauro.descritores([c], mapa)]
    return tesauro.descritores(conceitos, mapa), sem_par


if __name__ == "__main__":
    # uso: python indexador.py "título" "resumo"
    titulo, resumo = sys.argv[1], sys.argv[2]
    descritores, sem_par = indexar(titulo, resumo, tesauro.mapa_de_busca(tesauro.carregar()))
    print("Descritores do TBCI:", descritores)
    print("Conceitos sem par no tesauro:", sem_par)
