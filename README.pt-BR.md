# Thesaurus Indexer

![Thesaurus Indexer](docs/banner.png)

[English](README.md) · **Português**

**Instale pelo diretório oficial do WordPress.org:** [wordpress.org/plugins/thesaurus-indexer-for-tainacan](https://wordpress.org/plugins/thesaurus-indexer-for-tainacan/) (ou procure "Thesaurus Indexer" em Plugins → Adicionar novo).

Plugin para o **Tainacan** que sugere termos de indexação para os itens de um acervo usando inteligência artificial. Os termos vêm das taxonomias que a instituição já usa no Tainacan, e nada é gravado sem a aprovação do profissional.

![Tela de sugestões do plugin](docs/sugestoes.png)

## O problema

Indexar um acervo à mão é lento, e muitos museus, arquivos e bibliotecas pequenos não têm equipe para descrever cada item com um vocabulário controlado. As ferramentas de indexação automática costumam precisar de milhares de itens já indexados para aprender, justamente o que um acervo pequeno não tem.

## Como funciona

A IA lê a ficha do item (título, descrição, material, procedência…) e escolhe, em cada taxonomia da coleção, os termos que descrevem o item. Ela reconhece sinônimos e conceitos mais específicos ("madeira torneada" → "madeira"), mas só pode escolher termos que existem nas listas, e o plugin confere cada um. Para cada termo, a IA cita o trecho da ficha que o justifica; se o trecho não estiver na ficha, o termo vem desmarcado, com um aviso. O método segue as três etapas da indexação descritas por Kobashi (2008): analisar, selecionar os conceitos e padronizá-los com o vocabulário controlado.

## Vocabulários

**A qualidade das sugestões depende das taxonomias da coleção.** Cada vocabulário vira uma taxonomia do Tainacan, e dá para usar vários ao mesmo tempo. Você pode digitar os termos no próprio Tainacan ou importar um tesauro em SKOS na aba **Importar tesauro** do plugin. Alguns vocabulários de referência:

| Acervo | Vocabulário |
|---|---|
| Objetos de museu | *Tesauro de Objetos do Patrimônio Cultural nos Museus Brasileiros* (Ferrez) |
| Coleções científicas | *Thesaurus de Acervos Científicos em Língua Portuguesa* (MAST) |
| Arte e arquitetura | *Art & Architecture Thesaurus* (Getty) |
| Iconografia | *Iconclass* |
| Folclore e cultura popular | *Tesauro de Folclore e Cultura Popular Brasileira* (CNFCP/Iphan) |

Confira a licença de cada vocabulário antes de usar.

## Como usar

**Configuração (uma vez só, normalmente pela TI):**
1. Baixe o `.zip` na página de [Releases](../../releases) e envie em **Plugins → Adicionar novo → Enviar plugin**.
2. Configure um provedor de IA (Anthropic, Google, OpenAI…) em **Configurações → Conectores**. O plugin exige o WordPress 7.0 ou mais novo e usa o provedor configurado ali; ele não guarda nenhuma chave de API.

**No dia a dia:**
1. Abra **Tainacan → Outros → Indexador por Tesauro** e escolha a coleção.
2. O quadro **Vocabulários desta coleção** mostra de onde vêm as sugestões. Para usar outra taxonomia do site, clique em **Usar "nome da taxonomia"**.
3. Clique em **Sugerir termos** num item, ou em **Sugerir termos com IA** na própria tela de edição do item. O plugin mostra os termos sugeridos, agrupados por taxonomia e com o trecho que justifica cada um, e os conceitos que não estão em nenhuma lista.
4. Desmarque o que não quiser (nos campos que aceitam um termo só, escolha um), escolha a taxonomia dos conceitos que valem como termo novo e clique em **Aplicar termos marcados**. Os termos vão para a ficha do item.

## Referências

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. *Perspectivas em Ciência da Informação*, v. 28, 2023.

KOBASHI, Nair Yumiko. *Vocabulário controlado: estrutura e utilização*. Brasília: ENAP, 2008.

---

João Victor R. Lisboa · Sistemas de Informação, UFPA · [github.com/joaovictor-rl](https://github.com/joaovictor-rl)
