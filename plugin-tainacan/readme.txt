=== Indexador TBCI para Tainacan ===
Tags: tainacan, indexação, tesauro, inteligência artificial, museus
Requires at least: 6.5
Tested up to: 6.8
Requires PHP: 7.4
Requires Plugins: tainacan
Stable tag: 0.2.0
License: GPLv3
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Sugere descritores do Tesauro Brasileiro de Ciência da Informação (TBCI) para os itens do Tainacan, usando IA.

== Description ==

O plugin lê o título e a descrição de um item do Tainacan, pede a uma IA os conceitos principais do documento e traduz esses conceitos para descritores autorizados do TBCI, inclusive pelas remissivas (USE). O profissional vê as sugestões, desmarca o que não quiser e aplica os termos ao item: nada é gravado sem a confirmação de quem está indexando.

Os termos vão para a taxonomia "Assuntos (TBCI)", criada automaticamente junto com o metadado da coleção. O plugin funciona com qualquer API no formato da OpenAI; o padrão é o Groq, que tem plano gratuito.

Numa avaliação com 100 artigos de Ciência da Informação, o indexador teve F1 de 47%, contra 35% do Annif treinado com 1.542 artigos. Detalhes em https://github.com/joaovictor-rl/indexador-tbci

== Installation ==

1. Instale e ative o Tainacan.
2. Envie a pasta do plugin para wp-content/plugins (ou use Plugins > Adicionar novo > Enviar plugin com o arquivo .zip) e ative.
3. Crie uma chave gratuita em https://console.groq.com/keys e cole em Configurações > Indexador TBCI.
4. Abra Tainacan > Outros > Indexador TBCI, escolha uma coleção e clique em "Sugerir termos" num item.

== Frequently Asked Questions ==

= Os dados do acervo saem do meu servidor? =

Sim: o título e a descrição do item são enviados para a API de IA configurada. Para não enviar nada para fora, use um modelo local compatível com a API da OpenAI (por exemplo, o Ollama) e troque o endereço nas configurações.

= Por que alguns conceitos aparecem como "sem par no tesauro"? =

São conceitos que a IA identificou, mas que não existem no TBCI nem como remissiva. Eles são mostrados para o profissional avaliar, mas não podem ser aplicados.

== Changelog ==

= 0.2.0 =
* Menu dentro do Tainacan.
* Taxonomia e metadado criados automaticamente ao aplicar os termos.

= 0.1.0 =
* Primeira versão.

== Referências e inspirações ==

A divisão do trabalho do plugin segue as três etapas da indexação descritas por Kobashi (2008), análise do texto, seleção dos conceitos mais significativos e padronização dos termos com base no vocabulário controlado: a IA faz as duas primeiras, e o tesauro, a terceira. O vocabulário usado é o TBCI (Pinheiro; Ferrez, 2014). Borges e Martins (2023) já tinham usado o Annif com o TBCI para indexar um acervo no Tainacan, e Lapa e Correa (2026) avaliaram o Annif com o TBCI como apoio ao indexador humano. O Annif é usado como comparação na avaliação do projeto.

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. Perspectivas em Ciência da Informação, v. 28, 2023.

KOBASHI, Nair Yumiko. Vocabulário controlado: estrutura e utilização. Brasília: ENAP, 2008. Texto preparado para a pesquisa Mapeamento da Oferta de Capacitação nas Escolas de Governo (versão 2, 3 dez. 2008).

LAPA, Remi Correia; CORREA, Renato Fernandes. Avaliação do sistema de indexação automática Annif em artigos de periódicos em Ciência da Informação. Encontros Bibli, v. 31, 2026.

PINHEIRO, Lena Vania Ribeiro; FERREZ, Helena Dodd. Tesauro Brasileiro de Ciência da Informação. Rio de Janeiro: IBICT, 2014.

Annif: ferramenta aberta de indexação automática da Biblioteca Nacional da Finlândia. Disponível em: https://annif.org.
