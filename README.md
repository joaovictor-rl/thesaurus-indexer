# Thesaurus Indexer

![Thesaurus Indexer](docs/banner.png)

**English** · [Português](README.pt-BR.md)

**Install it from the official WordPress.org directory:** [wordpress.org/plugins/thesaurus-indexer-for-tainacan](https://wordpress.org/plugins/thesaurus-indexer-for-tainacan/) (or search for "Thesaurus Indexer" in Plugins → Add New).

A plugin for **Tainacan** that suggests indexing terms for collection items using AI. The terms come from the taxonomies the institution already uses in Tainacan, and nothing is saved without the cataloguer's approval.

![The plugin suggestions page](docs/sugestoes.png)

## The problem

Indexing a collection by hand is slow, and many small museums, archives and libraries do not have staff to describe every item with a controlled vocabulary. Automated indexing tools usually need thousands of already indexed items to learn from, which is exactly what a small collection lacks.

## How it works

The AI reads the item record (title, description, material, provenance…) and picks, in each taxonomy of the collection, the terms that describe the item. It recognizes synonyms and more specific concepts ("madeira torneada" → "madeira"), but it can only pick terms that exist in the lists, and the plugin checks each one. For each term the AI quotes the passage of the record that supports it; if the passage is not in the record, the term comes unchecked, with a warning. The method follows the three indexing steps described by Kobashi (2008): analysing, selecting the concepts and standardizing them with a controlled vocabulary.

## Vocabularies

**The quality of the suggestions depends on the collection's taxonomies.** Each vocabulary is a Tainacan taxonomy, and several can be used at once. You can type the terms in Tainacan itself or import a SKOS thesaurus in the plugin's **Import a thesaurus** tab. Some reference vocabularies:

| Collection | Vocabulary |
|---|---|
| Museum objects | *Tesauro de Objetos do Patrimônio Cultural nos Museus Brasileiros* (Ferrez) |
| Scientific collections | *Thesaurus de Acervos Científicos em Língua Portuguesa* (MAST) |
| Art and architecture | *Art & Architecture Thesaurus* (Getty) |
| Iconography | *Iconclass* |
| Folklore and popular culture | *Tesauro de Folclore e Cultura Popular Brasileira* (CNFCP/Iphan) |

Check the license of each vocabulary before using it.

## How to use

**Setup (once, usually by IT staff):**
1. Download the `.zip` from the [Releases](../../releases) page and upload it in **Plugins → Add New → Upload Plugin**.
2. Set up an AI provider (Anthropic, Google, OpenAI…) in **Settings → Connectors**. The plugin requires WordPress 7.0 or newer and uses the provider configured there; it does not store any API key.

**Day to day:**
1. Open **Tainacan → Other → Thesaurus Indexer** and choose the collection.
2. The **Vocabularies of this collection** box shows where the suggestions come from. To use another taxonomy of the site, click **Use "taxonomy name"**.
3. Click **Suggest terms** on an item, or **Suggest terms with AI** in the item edition form. The plugin shows the suggested terms, grouped by taxonomy and with the passage that supports each one, and the concepts that are not in any list.
4. Uncheck what you do not want (in fields that take only one term, pick one), choose a taxonomy for the concepts worth adding as new terms and click **Apply checked terms**. The terms go to the item record.

## References

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. *Perspectivas em Ciência da Informação*, v. 28, 2023.

KOBASHI, Nair Yumiko. *Vocabulário controlado: estrutura e utilização*. Brasília: ENAP, 2008.

---

João Victor R. Lisboa · Information Systems, Federal University of Pará (UFPA) · [github.com/joaovictor-rl](https://github.com/joaovictor-rl)
