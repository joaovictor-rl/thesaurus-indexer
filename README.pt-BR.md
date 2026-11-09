# TBCI Indexer

[English](README.md) · **Português**

Sugere descritores do **Tesauro Brasileiro de Ciência da Informação (TBCI)** para documentos, usando um LLM, e leva isso para o **Tainacan** como plugin. O repositório também traz uma avaliação que compara o indexador com o **Annif**, ferramenta de indexação automática da Biblioteca Nacional da Finlândia.

[![Abrir no Colab](https://colab.research.google.com/assets/colab-badge.svg)](https://colab.research.google.com/github/joaovictor-rl/tbci-indexer/blob/main/comparacao.ipynb)

## O problema

Indexar um acervo à mão é lento, e a maioria dos museus e bibliotecas pequenas não tem equipe para descrever cada item com um vocabulário controlado. Ferramentas como o Annif ajudam, mas precisam de milhares de documentos já indexados para aprender, justamente o que um acervo pequeno não tem.

## Como funciona

Kobashi (2008) descreve a indexação em três etapas: analisar o texto, selecionar os conceitos mais significativos e padronizar os termos com base no vocabulário controlado. O projeto divide o trabalho do mesmo jeito. O LLM lê o título e o resumo e lista os conceitos principais (etapas 1 e 2), e o TBCI traduz cada conceito para um descritor autorizado, inclusive pelas remissivas (etapa 3). Conceitos que não existem no tesauro aparecem separados, para o profissional avaliar.

```
título e resumo → LLM → conceitos → TBCI → descritores autorizados
```

Como o termo final sempre vem do tesauro, o LLM nunca inventa descritores.

## Resultados

Os dois sistemas indexaram os mesmos 100 artigos de revistas de Ciência da Informação. O gabarito são as palavras-chave que os autores escolheram e que existem no TBCI. O Annif foi treinado com outros 1.542 artigos; o LLM não teve treino nenhum.

| Sistema | Precisão | Revocação | F1 | Termos por artigo |
|---|---|---|---|---|
| LLM + TBCI | 54% | 46% | **47%** | 2.1 |
| Annif TF-IDF (top 3) | 33% | 38% | 35% | 3.0 |
| Annif TF-IDF (top 5) | 25% | 48% | 32% | 5.0 |
| Annif MLLM (top 3) | 20% | 17% | 17% | 1.4 |
| Annif MLLM (top 5) | 18% | 20% | 16% | 1.8 |

A **precisão** mede quantas sugestões estão certas; a **revocação**, quantos termos do gabarito foram encontrados; o **F1** junta as duas. O notebook explica as medidas com um exemplo.

![Curva de aprendizado do Annif comparada ao LLM](resultados/curva-pt.png)

O gráfico mostra o Annif treinado com quantidades crescentes de artigos. A linha do LLM é reta porque ele não aprende com o acervo. O TF-IDF melhora conforme recebe mais exemplos, mas com todos os 1.542 artigos ainda fica abaixo do LLM; o MLLM quase não muda, porque procura no texto os termos do tesauro escritos quase igual, e os autores raramente escrevem assim.

A conclusão é que o LLM com TBCI é a opção mais indicada para acervos pequenos ou sem histórico de indexação. Com muito mais documentos já indexados, o Annif tende a se aproximar, mas isso não foi medido aqui.

**Limitações.** O gabarito vem das palavras-chave dos autores, e não de uma indexação feita por profissionais; um termo correto que o autor não usou conta como erro, o que deixa todos os números mais baixos. Lapa e Correa (2026), com indexação profissional como gabarito, obtiveram F1 de 49% para o Annif MLLM. A amostra de teste tem 100 artigos, e o modelo de linguagem pode ter visto esses resumos públicos no treinamento.

## Plugin para o Tainacan

O plugin fica na pasta [`plugin-tainacan`](plugin-tainacan). Para instalar, baixe o `.zip` na página de [Releases](https://github.com/joaovictor-rl/tbci-indexer/releases) e envie em **Plugins → Adicionar novo → Enviar plugin**. Depois, cadastre uma chave gratuita do [Groq](https://console.groq.com/keys) em **Configurações → Indexador TBCI** e abra **Tainacan → Outros → Indexador TBCI**.

Na tela do plugin, você escolhe uma coleção, clica em **Sugerir termos** num item, desmarca o que não quiser e aplica. Os termos vão para a taxonomia "Assuntos (TBCI)", que o plugin cria junto com o metadado da coleção. Nada é gravado sem confirmação. O plugin aceita qualquer API no formato da OpenAI, inclusive um modelo local como o Ollama. A tela está em português e em inglês.

## Rodar a avaliação

O TBCI não vem com o projeto, porque os direitos são do Ibict. Para rodar, baixe o PDF do tesauro no site do Ibict: o `extrair_tbci.py` lê o PDF e gera, no seu computador, o `tbci.json` com os termos e as relações.

O jeito mais simples é o botão **Abrir no Colab** acima. Guarde uma chave do Groq nos Secrets do Colab com o nome `IA_CHAVE`, rode as células em ordem e envie o PDF quando o notebook pedir. No Linux ou no Mac, também dá para rodar no próprio computador:

```bash
pip install -r requirements.txt
python extrair_tbci.py TBCI.pdf   # gera o tbci.json (precisa do pdftotext, do pacote poppler)
python 1_coletar.py        # baixa os artigos das revistas
python 2_preparar.py       # monta o gabarito e separa treino e teste
IA_CHAVE=sua-chave python 3_indexar_llm.py   # o LLM indexa os artigos de teste
python 4_comparar.py       # treina o Annif, gera a tabela e o gráfico
```

O Annif é feito para Linux; no Windows, use o Colab. Se o limite da API acabar no meio da etapa 3, rode de novo mais tarde: ela continua de onde parou. Depois, `python 4_comparar.py --so-llm` atualiza só o resultado do LLM, reaproveitando o Annif.

## Usar outro vocabulário

Os scripts também aceitam outro tesauro ou lista de termos, em dois formatos:

- **CSV**, com as colunas `termo, use, up, tg, te, tr`. Quando há mais de um valor, separe com `;`. Uma remissiva é uma linha com a coluna `use` preenchida:

  ```csv
  termo,use,up,tg,te,tr
  cadeiras,,cadeira de balanço,mobiliário,,
  cadeira de balanço,cadeiras,,,,
  mobiliário,,,,cadeiras,
  ```

- **SKOS** (`.ttl`, `.rdf`, `.xml`), o formato em que muitos tesauros são publicados na internet. O `prefLabel` vira o descritor e o `altLabel`, a remissiva. Quando há vários idiomas, o programa usa os rótulos em português.

Indique o arquivo com a variável `TESAURO`:

```bash
TESAURO=meu_tesauro.csv python indexador.py "título" "resumo"
```

No PowerShell: `$env:TESAURO="meu_tesauro.csv"`. Os resultados acima valem para o TBCI com artigos de Ciência da Informação. Para avaliar outro vocabulário, use documentos da mesma área dele.

## Estrutura

```
tesauro.py          carrega o tesauro (JSON, CSV ou SKOS) e encontra o descritor de cada termo
indexador.py        LLM identifica os conceitos, TBCI escolhe os descritores
1_coletar.py … 4_comparar.py   as etapas da avaliação, em ordem
extrair_tbci.py     gera o tbci.json a partir do PDF do tesauro (o tesauro não vem no repositório)
comparacao.ipynb    a avaliação inteira no Colab
resultados/         tabela, gráfico e saídas do LLM
plugin-tainacan/    o plugin para WordPress
```

## Referências e inspirações

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. *Perspectivas em Ciência da Informação*, v. 28, 2023.

KOBASHI, Nair Yumiko. *Vocabulário controlado: estrutura e utilização*. Brasília: ENAP, 2008. Texto preparado para a pesquisa Mapeamento da Oferta de Capacitação nas Escolas de Governo (versão 2, 3 dez. 2008).

LAPA, Remi Correia; CORREA, Renato Fernandes. Avaliação do sistema de indexação automática Annif em artigos de periódicos em Ciência da Informação. *Encontros Bibli*, v. 31, 2026.

PINHEIRO, Lena Vania Ribeiro; FERREZ, Helena Dodd. *Tesauro Brasileiro de Ciência da Informação*. Rio de Janeiro: IBICT, 2014.

Annif: ferramenta aberta de indexação automática da Biblioteca Nacional da Finlândia. Disponível em: https://annif.org.

---

João Victor R. Lisboa · Sistemas de Informação, UFPA · [github.com/joaovictor-rl](https://github.com/joaovictor-rl)
