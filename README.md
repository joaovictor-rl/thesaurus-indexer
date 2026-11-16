# Thesaurus Indexer

**English** · [Português](README.pt-BR.md)

A plugin for **Tainacan**, the digital collections platform for WordPress, that suggests indexing terms for collection items using AI. The terms come from the taxonomies the institution already uses in Tainacan, and nothing is saved without the cataloguer's approval.

## The problem

Indexing a collection by hand is slow, and most small museums, archives and libraries do not have staff to describe every item with a controlled vocabulary. Automated indexing tools usually need thousands of already indexed documents to learn from, which is exactly what a small collection lacks.

## How it works

Kobashi (2008) describes indexing in three steps: analysing the text, selecting the most significant concepts and standardizing the terms with a controlled vocabulary. In the plugin, the vocabulary is the **taxonomies the collection already has in Tainacan** (for example "Object type" and "Material"). The AI reads the text fields of the item record (title, description, material, provenance…) and picks, in each taxonomy, the terms that describe the item. It recognizes synonyms and variations ("cadeira de balanço" → "cadeiras"), but it can only pick terms that are in the lists, and the plugin checks each one before showing it.

```
text fields of the record + taxonomy terms → AI → suggested terms → checked against the lists → cataloguer approves
```

The cataloguer sees the suggestions grouped by taxonomy, unchecks what they do not want and applies. Nothing is saved without the confirmation of the person indexing. Important concepts that do not exist in any taxonomy are shown separately, as candidates for new terms.

## No file needed to start

The cataloguer does not need to build a spreadsheet or know any file format: the plugin uses the terms the institution already registers in Tainacan, through Tainacan's own screens. **The quality of the suggestions depends on the collection's taxonomies**: if a collection has no taxonomy, or only a few terms, there will be few suggestions or none.

To build or extend the taxonomies, it helps to follow a well-known vocabulary for the collection's field:

| Collection | Reference vocabulary | Notes |
|---|---|---|
| Museum objects (what the object is) | *Tesauro de Objetos do Patrimônio Cultural nos Museus Brasileiros* (Helena Dodd Ferrez) | Portuguese |
| Scientific instruments and collections | *Thesaurus de Acervos Científicos em Língua Portuguesa* (MAST and the National Museum of Natural History and Science, Lisbon) | Portuguese; free to use |
| Art and architecture | *Art & Architecture Thesaurus* (AAT, Getty) | Open license ODC-By 1.0; terms mostly in English |
| Iconography (what an image depicts) | *Iconclass* | Open data (CC0); multilingual |
| Folklore and popular culture | *Tesauro de Folclore e Cultura Popular Brasileira* (CNFCP/Iphan) | Portuguese; available on the Thesa platform (UFRGS) |
| Health | *DeCS – Health Sciences Descriptors* (BIREME/PAHO/WHO) | Portuguese; free to use, crediting BIREME |
| Agriculture and environment | *AGROVOC* (FAO) | Check the license of the Portuguese content |

There are two ways to bring a vocabulary into Tainacan:

- typing or pasting the terms in **Tainacan → Taxonomies**, one by one or several at once ("Multiple terms insertion");
- **importing a thesaurus published as SKOS** (RDF/XML, Turtle or N-Triples, up to 10 MB and 10,000 concepts) in the plugin's **Import a thesaurus** tab. The plugin creates the taxonomy with its terms and hierarchy, keeps the synonyms in the description of each term, uses the labels in the language of the WordPress site when the thesaurus has several languages and, optionally, adds the taxonomy to a collection. Only administrators can import.

Before importing or copying terms from a vocabulary, check its license.

## Tainacan plugin

The plugin lives in the [`plugin-tainacan`](plugin-tainacan) folder. To install it, download the `.zip` from the [Releases](../../releases) page and upload it in **Plugins → Add New → Upload Plugin**. Then add a free [Groq](https://console.groq.com/keys) API key in **Settings → Thesaurus Indexer** and open **Tainacan → Other → Thesaurus Indexer**. Choose a collection and click **Suggest terms** on an item. The interface is available in English and Brazilian Portuguese.

To keep costs low, each field is cut to 1,000 characters and the whole record to 4,000. The terms of all the collection taxonomies go with each request, so the limit is 1,500 terms per collection. Any OpenAI-compatible API works, including a local model such as Ollama, so the data does not leave the server.

## Structure

```
plugin-tainacan/                       the WordPress plugin
  includes/tainacan.php                reads the collection taxonomies and the item text fields
  includes/ia.php                      asks the AI and checks the terms against the lists
  includes/pagina.php                  the suggestions page inside Tainacan
  includes/configuracoes.php           the settings page (AI key)
  includes/importar.php                imports a SKOS thesaurus as a taxonomy
  vendor/easyrdf/                      EasyRdf library (BSD license), which reads the SKOS files
```

## References and inspiration

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. *Perspectivas em Ciência da Informação*, v. 28, 2023.

KOBASHI, Nair Yumiko. *Vocabulário controlado: estrutura e utilização*. Brasília: ENAP, 2008. Text prepared for the research Mapeamento da Oferta de Capacitação nas Escolas de Governo (version 2, Dec. 3, 2008).

---

João Victor R. Lisboa · Information Systems, Federal University of Pará (UFPA) · [github.com/joaovictor-rl](https://github.com/joaovictor-rl)
