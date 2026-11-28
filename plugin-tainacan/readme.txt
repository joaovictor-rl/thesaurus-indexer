=== Thesaurus Indexer for Tainacan ===
Contributors: CONTA-WORDPRESS-ORG
Tags: tainacan, indexing, thesaurus, taxonomy, museums
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: tainacan
Stable tag: 0.4.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Suggests indexing terms for Tainacan items from the taxonomies of each collection, using AI.

== Description ==

The plugin reads the text fields of a Tainacan item (title, description and the other text metadata) and asks an AI model to pick, in each taxonomy of the collection, the terms that describe the item. The AI recognizes synonyms and variations, but it can only pick terms that exist in the taxonomies, and the plugin checks every term before showing it. For each term the AI quotes the passage of the record that supports it; when the passage is not found in the record, the term comes unchecked, with a warning. The cataloguer sees the suggestions grouped by taxonomy, unchecks what they do not want and applies: nothing is saved without the confirmation of the person indexing. The suggestions can be opened from the plugin page or from a "Suggest terms with AI" button in the item edition form.

**No file is needed to start.** The vocabulary is the taxonomies the institution already uses in Tainacan, and a collection can use several of them at once, one for each field (object type, material, iconography, place...). **The quality of the suggestions depends on these taxonomies**: if a collection has no taxonomy, or only a few terms, there will be few suggestions or none.

To build the taxonomies, it helps to follow a well-known vocabulary for the collection's field, such as:

* Museum objects: Tesauro de Objetos do Patrimônio Cultural nos Museus Brasileiros (Helena Dodd Ferrez).
* Scientific instruments and collections: Thesaurus de Acervos Científicos em Língua Portuguesa (MAST and the National Museum of Natural History and Science, Lisbon).
* Art and architecture: Art & Architecture Thesaurus (AAT, Getty).
* Iconography: Iconclass.
* Folklore and popular culture: Tesauro de Folclore e Cultura Popular Brasileira (CNFCP/Iphan).
* Health: DeCS – Health Sciences Descriptors (BIREME/PAHO/WHO).
* Agriculture and environment: AGROVOC (FAO).

There are two ways to bring a vocabulary into Tainacan:

* typing or pasting the terms in Tainacan > Taxonomies, one by one or several at once ("Multiple terms insertion");
* importing a thesaurus published as SKOS (RDF/XML, Turtle or N-Triples, up to 10 MB and 10,000 concepts) in the "Import a thesaurus" tab of the plugin. The plugin creates the taxonomy with its terms and hierarchy, keeps the synonyms in the description of each term, uses the labels in the language of the site when the thesaurus has several languages and, optionally, adds the taxonomy to a collection. Only administrators can import.

Check the license of a vocabulary before importing or copying its terms.

Concepts the AI finds important but that do not exist in any taxonomy are shown separately; the cataloguer can choose a taxonomy for each one to create it as a new term, in taxonomies that allow new terms. The interface is available in English and Brazilian Portuguese, and the taxonomies and item records can be in any language. For the AI, the plugin uses the AI connectors of WordPress (Settings > Connectors, from WordPress 7.0) when they are configured. Otherwise it uses any OpenAI-compatible API with its own key; the default is Groq, which has a free plan.

== External services ==

This plugin sends data to an AI service to suggest terms for an item. When the AI connectors of WordPress are configured (Settings > Connectors), the request goes to the provider chosen there, under that provider's terms. If the connector fails and the plugin also has its own key, the request is sent again with that key. Without a connector, the plugin uses its own setting: by default Groq (https://groq.com), and the address can be changed to any other OpenAI-compatible API in Settings > Thesaurus Indexer.

What is sent: the text fields of the item (title, description and other text metadata, cut to a maximum size), the terms of the collection taxonomies, and the API key you configured.

When it is sent: only when a user clicks "Suggest terms" on an item. Nothing is sent automatically or in the background.

Groq terms of use: https://groq.com/terms-of-use
Groq privacy policy: https://groq.com/privacy

If you use another provider, its own terms and privacy policy apply. To keep all data on your own server, point the plugin to a local OpenAI-compatible model, such as Ollama.

== Installation ==

1. Install and activate Tainacan.
2. Install this plugin from Plugins > Add New, or upload the .zip file in Plugins > Add New > Upload Plugin, and activate it.
3. Configure the AI: set up a connector in Settings > Connectors (WordPress 7.0+), or paste an API key in Settings > Thesaurus Indexer. A free Groq key can be created at https://console.groq.com/keys
4. Open Tainacan > Other > Thesaurus Indexer and choose a collection. The "Vocabularies of this collection" box shows the taxonomies in use; click "Use ..." to add another taxonomy of the site to the collection with one click.
5. Click "Suggest terms" on an item (or "Suggest terms with AI" in the item edition form), review and apply.

== Frequently Asked Questions ==

= Why are there no suggestions for my items? =

The plugin only suggests terms that exist in the taxonomies of the collection. If the collection has no Taxonomy metadatum, or the taxonomies have few terms or cover another field, there will be few suggestions or none.

= How do I import a thesaurus? =

Open Tainacan > Other > Thesaurus Indexer > Import a thesaurus, upload the SKOS file and, if you want, choose a collection to add it to. Very large thesauri, such as the complete AAT, are published in files of hundreds of megabytes and need to be imported by a technical team.

= Can I use several thesauri? =

Yes. Each vocabulary is a taxonomy in Tainacan, and a collection can have several Taxonomy metadata. The suggestions are grouped by taxonomy and each term goes to its own field.

= Is there a size limit? =

The terms of all the collection taxonomies are sent to the AI with each item, so the plugin stops at 1,500 terms per collection. Each text field of the item is also cut to 1,000 characters, and the whole item to 4,000, to keep the cost of each request low.

= Does the collection data leave my server? =

Yes: the text of the item and the terms of the taxonomies are sent to the configured AI API when you ask for suggestions. See "External services" above. To keep everything on your server, use a local OpenAI-compatible model, such as Ollama.

= What happens when I uninstall the plugin? =

The settings and the API key are deleted. The taxonomies and the terms already applied to items are kept, because they are part of the collection.

== Changelog ==

= 0.4.0 =
* Each suggested term shows the passage of the record that supports it; terms without a matching passage come unchecked.
* "Suggest terms with AI" button in the Tainacan item edition form.
* Uses the AI connectors of WordPress 7.0+ when available.
* Concepts not found in the taxonomies can be created as new terms, only in fields that allow new terms.
* Fields that take only one term show the suggestions as a single choice, and the current term can be kept.
* A notice is shown while the AI prepares the suggestions.
* If the WordPress AI connector fails and the plugin also has its own key, the plugin tries the key before showing an error.
* Short error messages, with the technical details of the AI provider in "Show details".
* Fixed: the AI connectors of WordPress were not detected.
* One-click button to use a site taxonomy in a collection, without editing the collection metadata.
* Import of thesauri published as SKOS (RDF/XML, Turtle or N-Triples) as Tainacan taxonomies.
* New name: Thesaurus Indexer for Tainacan.
* The plugin no longer comes with a vocabulary: the suggestions come from the taxonomies of each collection, and a collection can use several of them.
* The AI reads all the text fields of the item and picks terms only from the taxonomies; synonyms are recognized.
* Concepts not found in the taxonomies are shown as candidates for new terms.

= 0.3.0 =
* Interface in English with a Brazilian Portuguese translation.
* Settings are deleted when the plugin is uninstalled.

= 0.2.0 =
* Menu inside Tainacan.
* Taxonomy and metadatum created automatically when terms are applied.

= 0.1.0 =
* First version.

== Third-party libraries ==

The plugin includes EasyRdf 1.1.1 (https://github.com/easyrdf/easyrdf), BSD 3-Clause License, used only to read SKOS files when a thesaurus is imported.

== References and inspiration ==

The plugin follows the three indexing steps described by Kobashi (2008): analysing the text, selecting the most significant concepts and standardizing the terms with a controlled vocabulary. The AI analyses the item and selects the concepts, and the taxonomies of the collection standardize them: only their terms can be applied. Borges and Martins (2023) proposed a framework for automatic subject indexing in a Tainacan repository.

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. Perspectivas em Ciência da Informação, v. 28, 2023.

KOBASHI, Nair Yumiko. Vocabulário controlado: estrutura e utilização. Brasília: ENAP, 2008. Text prepared for the research Mapeamento da Oferta de Capacitação nas Escolas de Governo (version 2, Dec. 3, 2008).
