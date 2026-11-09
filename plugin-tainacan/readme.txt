=== Thesaurus Indexer for Tainacan ===
Contributors: CONTA-WORDPRESS-ORG
Tags: tainacan, indexing, thesaurus, artificial intelligence, museums
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: tainacan
Stable tag: 0.3.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Suggests descriptors from the Brazilian Thesaurus of Information Science (TBCI) for Tainacan items, using AI.

== Description ==

The plugin reads the title and description of a Tainacan item, asks an AI model for the main concepts of the document and translates those concepts into authorized descriptors of the TBCI, including through its "use" references. The cataloguer sees the suggestions, unchecks what they do not want and applies the terms to the item: nothing is saved without the confirmation of the person indexing.

The terms go to the "Assuntos (TBCI)" taxonomy, which the plugin creates together with the collection metadatum. The plugin works with any OpenAI-compatible API; the default is Groq, which has a free plan.

The TBCI is a Brazilian Portuguese thesaurus, so the plugin is meant for collections described in Portuguese. The interface is available in English and Brazilian Portuguese.

In an evaluation with 100 Information Science articles, the indexer reached an F1 score of 47%, against 35% for Annif trained with 1,542 articles. Details at https://github.com/joaovictor-rl/tbci-indexer

== External services ==

This plugin connects to an external AI API to identify the main concepts of an item. By default it uses Groq (https://groq.com), and the address can be changed to any other OpenAI-compatible API in Settings > Thesaurus Indexer.

What is sent: the title and the description of the item, and the API key you configured.

When it is sent: only when a user clicks "Suggest terms" on an item. Nothing is sent automatically or in the background.

Groq terms of use: https://groq.com/terms-of-use
Groq privacy policy: https://groq.com/privacy

If you use another provider, its own terms and privacy policy apply. To keep all data on your own server, point the plugin to a local OpenAI-compatible model, such as Ollama.

== Installation ==

1. Install and activate Tainacan.
2. Install this plugin from Plugins > Add New, or upload the .zip file in Plugins > Add New > Upload Plugin, and activate it.
3. Create a free API key at https://console.groq.com/keys and paste it in Settings > Thesaurus Indexer.
4. Open Tainacan > Other > Thesaurus Indexer, choose a collection and click "Suggest terms" on an item.

== Frequently Asked Questions ==

= Does the collection data leave my server? =

Yes: the title and description of the item are sent to the configured AI API when you ask for suggestions. See "External services" above. To keep everything on your server, use a local OpenAI-compatible model.

= Why do some concepts appear as "not found in the thesaurus"? =

They are concepts the AI identified that do not exist in the TBCI, not even as a "use" reference. They are shown so the cataloguer can evaluate them, but they cannot be applied.

= What happens when I uninstall the plugin? =

The settings and the API key are deleted. The "Assuntos (TBCI)" taxonomy and the terms already applied to items are kept, because they are part of the collection.

== Changelog ==

= 0.3.0 =
* Interface in English with a Brazilian Portuguese translation.
* Settings are deleted when the plugin is uninstalled.

= 0.2.0 =
* Menu inside Tainacan.
* Taxonomy and metadatum created automatically when terms are applied.

= 0.1.0 =
* First version.

== References and inspiration ==

The plugin follows the three indexing steps described by Kobashi (2008): analysing the text, selecting the most significant concepts and standardizing the terms with a controlled vocabulary. The AI does the first two steps and the thesaurus does the third. The vocabulary is the TBCI (Pinheiro; Ferrez, 2014). Borges and Martins (2023) had already used Annif with the TBCI to index a Tainacan collection, and Lapa and Correa (2026) evaluated Annif with the TBCI as a support tool for human indexers. Annif is used as the baseline in the project's evaluation.

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. Perspectivas em Ciência da Informação, v. 28, 2023.

KOBASHI, Nair Yumiko. Vocabulário controlado: estrutura e utilização. Brasília: ENAP, 2008. Text prepared for the research Mapeamento da Oferta de Capacitação nas Escolas de Governo (version 2, Dec. 3, 2008).

LAPA, Remi Correia; CORREA, Renato Fernandes. Avaliação do sistema de indexação automática Annif em artigos de periódicos em Ciência da Informação. Encontros Bibli, v. 31, 2026.

PINHEIRO, Lena Vania Ribeiro; FERREZ, Helena Dodd. Tesauro Brasileiro de Ciência da Informação. Rio de Janeiro: IBICT, 2014.

Annif: open source automated subject indexing tool by the National Library of Finland. Available at: https://annif.org.
