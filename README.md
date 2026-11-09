# TBCI Indexer

**English** · [Português](README.pt-BR.md)

Suggests descriptors from the **Brazilian Thesaurus of Information Science (TBCI)** for documents using an LLM, and brings this to **Tainacan**, the digital collections platform for WordPress, as a plugin. The repository also includes an evaluation that compares the indexer with **Annif**, the automated indexing tool from the National Library of Finland.

[![Open in Colab](https://colab.research.google.com/assets/colab-badge.svg)](https://colab.research.google.com/github/joaovictor-rl/tbci-indexer/blob/main/comparacao.ipynb)

## The problem

Indexing a collection by hand is slow, and most small museums and libraries do not have staff to describe every item with a controlled vocabulary. Tools like Annif help, but they need thousands of already indexed documents to learn from, which is exactly what a small collection lacks.

## How it works

Kobashi (2008) describes indexing in three steps: analysing the text, selecting the most significant concepts and standardizing the terms with a controlled vocabulary. The project splits the work the same way. The LLM reads the title and abstract and lists the main concepts (steps 1 and 2), and the TBCI translates each concept into an authorized descriptor, including through its "use" references (step 3). Concepts that do not exist in the thesaurus are shown separately, for the cataloguer to evaluate.

```
title and abstract → LLM → concepts → TBCI → authorized descriptors
```

Since the final term always comes from the thesaurus, the LLM never invents descriptors.

## Results

Both systems indexed the same 100 articles from Brazilian Information Science journals. The gold standard is the set of author keywords that exist in the TBCI. Annif was trained with another 1,542 articles; the LLM had no training at all.

| System | Precision | Recall | F1 | Terms per article |
|---|---|---|---|---|
| LLM + TBCI | 54% | 46% | **47%** | 2.1 |
| Annif TF-IDF (top 3) | 33% | 38% | 35% | 3.0 |
| Annif TF-IDF (top 5) | 25% | 48% | 32% | 5.0 |
| Annif MLLM (top 3) | 20% | 17% | 17% | 1.4 |
| Annif MLLM (top 5) | 18% | 20% | 16% | 1.8 |

**Precision** measures how many suggestions are right; **recall**, how many gold standard terms were found; **F1** combines both. The notebook explains the metrics with an example.

![Annif learning curve compared to the LLM](resultados/curva.png)

The chart shows Annif trained with increasing numbers of articles. The LLM line is flat because it does not learn from the collection. TF-IDF improves as it gets more examples, but with all 1,542 articles it is still below the LLM; MLLM barely changes, because it looks for thesaurus terms written almost exactly the same way in the text, and authors rarely write them like that.

The conclusion is that the LLM with the TBCI is the better option for small collections or collections without an indexing history. With many more already indexed documents, Annif tends to get closer, but that was not measured here.

**Limitations.** The gold standard comes from author keywords, not from indexing done by professionals; a correct term the author did not use counts as an error, which lowers every number. Lapa and Correa (2026), using professional indexing as the gold standard, reported an F1 of 49% for Annif MLLM. The test sample has 100 articles, and the language model may have seen these public abstracts during training.

## Tainacan plugin

The plugin lives in the [`plugin-tainacan`](plugin-tainacan) folder. To install it, download the `.zip` from the [Releases](https://github.com/joaovictor-rl/tbci-indexer/releases) page and upload it in **Plugins → Add New → Upload Plugin**. Then add a free [Groq](https://console.groq.com/keys) API key in **Settings → TBCI Indexer** and open **Tainacan → Other → TBCI Indexer**.

On the plugin page, you choose a collection, click **Suggest terms** on an item, uncheck what you do not want and apply. The terms go to the "Assuntos (TBCI)" taxonomy, which the plugin creates together with the collection metadatum. Nothing is saved without confirmation. The plugin accepts any OpenAI-compatible API, including a local model such as Ollama. The interface is available in English and Brazilian Portuguese.

## Running the evaluation

The TBCI is not included in this repository, because its rights belong to Ibict. To run the evaluation, download the thesaurus PDF from the Ibict website: `extrair_tbci.py` reads the PDF and builds `tbci.json`, with the terms and relations, on your own machine.

The easiest way is the **Open in Colab** button above. Store a Groq key in the Colab Secrets as `IA_CHAVE`, run the cells in order and upload the PDF when the notebook asks for it. On Linux or macOS you can also run it locally:

```bash
pip install -r requirements.txt
python extrair_tbci.py TBCI.pdf   # builds tbci.json (needs pdftotext, from poppler)
python 1_coletar.py        # downloads the journal articles
python 2_preparar.py       # builds the gold standard and splits training and test
IA_CHAVE=your-key python 3_indexar_llm.py   # the LLM indexes the test articles
python 4_comparar.py       # trains Annif, builds the table and the chart
```

Annif is made for Linux; on Windows, use Colab. If the API limit runs out in the middle of step 3, run it again later: it continues where it stopped. Then `python 4_comparar.py --so-llm` updates only the LLM results, reusing the Annif results.

The code and its comments are in Portuguese.

## Using another vocabulary

The scripts also accept another thesaurus or term list, in two formats:

- **CSV**, with the columns `termo, use, up, tg, te, tr` (term, use, used for, broader, narrower, related). Separate multiple values with `;`. A non-preferred term is a row with the `use` column filled in:

  ```csv
  termo,use,up,tg,te,tr
  cadeiras,,cadeira de balanço,mobiliário,,
  cadeira de balanço,cadeiras,,,,
  mobiliário,,,,cadeiras,
  ```

- **SKOS** (`.ttl`, `.rdf`, `.xml`), the format many thesauri are published in. `prefLabel` becomes the descriptor and `altLabel` a non-preferred term. When there are several languages, the Portuguese labels are used.

Point to the file with the `TESAURO` variable:

```bash
TESAURO=my_thesaurus.csv python indexador.py "title" "abstract"
```

In PowerShell: `$env:TESAURO="my_thesaurus.csv"`. The results above apply to the TBCI with Information Science articles. To evaluate another vocabulary, use documents from its own field.

## Structure

```
tesauro.py          loads the thesaurus (JSON, CSV or SKOS) and finds the descriptor for each term
indexador.py        the LLM identifies the concepts, the TBCI picks the descriptors
1_coletar.py … 4_comparar.py   the evaluation steps, in order
extrair_tbci.py     builds tbci.json from the thesaurus PDF (the thesaurus is not in the repo)
comparacao.ipynb    the whole evaluation in Colab
resultados/         table, chart and LLM outputs
plugin-tainacan/    the WordPress plugin
```

## References and inspiration

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. *Perspectivas em Ciência da Informação*, v. 28, 2023.

KOBASHI, Nair Yumiko. *Vocabulário controlado: estrutura e utilização*. Brasília: ENAP, 2008. Text prepared for the research Mapeamento da Oferta de Capacitação nas Escolas de Governo (version 2, Dec. 3, 2008).

LAPA, Remi Correia; CORREA, Renato Fernandes. Avaliação do sistema de indexação automática Annif em artigos de periódicos em Ciência da Informação. *Encontros Bibli*, v. 31, 2026.

PINHEIRO, Lena Vania Ribeiro; FERREZ, Helena Dodd. *Tesauro Brasileiro de Ciência da Informação*. Rio de Janeiro: IBICT, 2014.

Annif: open source automated subject indexing tool by the National Library of Finland. Available at: https://annif.org.

---

João Victor R. Lisboa · Information Systems, Federal University of Pará (UFPA) · [github.com/joaovictor-rl](https://github.com/joaovictor-rl)
