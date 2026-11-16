# Thesaurus Indexer

[English](README.md) · **Português**

Plugin para o **Tainacan**, plataforma de acervos digitais para WordPress, que sugere termos de indexação para os itens de um acervo usando inteligência artificial. Os termos vêm das taxonomias que a própria instituição já usa no Tainacan, e nada é gravado sem a aprovação do profissional.

## O problema

Indexar um acervo à mão é lento, e a maioria dos museus, arquivos e bibliotecas pequenos não tem equipe para descrever cada item com um vocabulário controlado. Ferramentas de indexação automática costumam precisar de milhares de documentos já indexados para aprender, justamente o que um acervo pequeno não tem.

## Como funciona

Kobashi (2008) descreve a indexação em três etapas: analisar o texto, selecionar os conceitos mais significativos e padronizar os termos com base no vocabulário controlado. No plugin, o vocabulário são as **taxonomias que a coleção já tem no Tainacan** (por exemplo, "Tipo de objeto" e "Material"). A IA lê os campos de texto da ficha do item (título, descrição, material, procedência…) e escolhe, em cada taxonomia, os termos que descrevem o item. Ela reconhece sinônimos e variações ("cadeira de balanço" → "cadeiras"), mas só pode escolher termos que estão nas listas, e o plugin confere cada um antes de mostrar.

```
campos de texto da ficha + termos das taxonomias → IA → termos sugeridos → conferência na lista → museólogo aprova
```

O profissional vê as sugestões agrupadas por taxonomia, desmarca o que não quiser e aplica. Nada é gravado sem a confirmação de quem está indexando. Conceitos importantes que não existem em nenhuma taxonomia aparecem separados, como sugestão de termos para incluir.

## Não é preciso enviar nenhum arquivo para começar

O museólogo não precisa montar planilha nem conhecer formatos de arquivo: o plugin usa os termos que a instituição já cadastra no Tainacan, pela própria tela do Tainacan. **A qualidade das sugestões depende das taxonomias da coleção**: se uma coleção não tem taxonomia, ou tem poucos termos, as sugestões serão poucas ou nenhuma.

Para montar ou ampliar as taxonomias, vale seguir um vocabulário conhecido da área do acervo:

| Acervo | Vocabulário de referência | Observações |
|---|---|---|
| Objetos de museu (o que o objeto é) | *Tesauro de Objetos do Patrimônio Cultural nos Museus Brasileiros* (Helena Dodd Ferrez) | Em português |
| Instrumentos e coleções científicas | *Thesaurus de Acervos Científicos em Língua Portuguesa* (MAST e Museu Nacional de História Natural e da Ciência, Lisboa) | Em português; uso gratuito |
| Arte e arquitetura | *Art & Architecture Thesaurus* (AAT, Getty) | Licença aberta ODC-By 1.0; termos principalmente em inglês |
| Iconografia (o que a imagem representa) | *Iconclass* | Dados abertos (CC0); multilíngue |
| Folclore e cultura popular | *Tesauro de Folclore e Cultura Popular Brasileira* (CNFCP/Iphan) | Em português; há versão na plataforma Thesa (UFRGS) |
| Saúde | *DeCS – Descritores em Ciências da Saúde* (BIREME/OPAS/OMS) | Em português; uso gratuito, citando a BIREME |
| Agricultura e meio ambiente | *AGROVOC* (FAO) | Verifique a licença do conteúdo em português |

Há dois jeitos de levar um vocabulário para o Tainacan:

- digitar ou colar os termos em **Tainacan → Taxonomias**, um a um ou vários de uma vez ("Inserção de múltiplos termos");
- **importar um tesauro publicado em SKOS** (RDF/XML, Turtle ou N-Triples, até 10 MB e 10 mil conceitos) na aba **Importar tesauro** do plugin. O plugin cria a taxonomia com os termos e a hierarquia, guarda os sinônimos na descrição de cada termo, usa os rótulos no idioma do site WordPress quando o tesauro tem vários idiomas e, se você quiser, já adiciona a taxonomia a uma coleção. Só administradores podem importar.

Antes de importar ou copiar termos de um vocabulário, confira a licença dele.

## Plugin para o Tainacan

O plugin fica na pasta [`plugin-tainacan`](plugin-tainacan). Para instalar, baixe o `.zip` na página de [Releases](../../releases) e envie em **Plugins → Adicionar novo → Enviar plugin**. Depois, cadastre uma chave gratuita do [Groq](https://console.groq.com/keys) em **Configurações → Indexador por Tesauro** e abra **Tainacan → Outros → Indexador por Tesauro**. Escolha uma coleção e clique em **Sugerir termos** num item. A tela está em português e em inglês.

Para não gastar muito, cada campo da ficha é cortado em 1.000 caracteres e a ficha inteira em 4.000. Os termos de todas as taxonomias da coleção vão junto em cada pergunta, então o limite é de 1.500 termos por coleção. Qualquer API no formato da OpenAI funciona, inclusive um modelo local como o Ollama, para que os dados não saiam do servidor.

## Estrutura

```
plugin-tainacan/                       o plugin para WordPress
  includes/tainacan.php                lê as taxonomias da coleção e os campos de texto do item
  includes/ia.php                      pergunta à IA e confere os termos na lista
  includes/pagina.php                  a tela de sugestões dentro do Tainacan
  includes/configuracoes.php           a tela de configurações (chave da IA)
  includes/importar.php                importa um tesauro em SKOS como taxonomia
  vendor/easyrdf/                      biblioteca EasyRdf (licença BSD), que lê os arquivos SKOS
```

## Referências e inspirações

BORGES, Jean Carlos; MARTINS, Dalton Lopes. Framework genérico para geração automática de assuntos e indexação em repositório digital. *Perspectivas em Ciência da Informação*, v. 28, 2023.

KOBASHI, Nair Yumiko. *Vocabulário controlado: estrutura e utilização*. Brasília: ENAP, 2008. Texto preparado para a pesquisa Mapeamento da Oferta de Capacitação nas Escolas de Governo (versão 2, 3 dez. 2008).

---

João Victor R. Lisboa · Sistemas de Informação, UFPA · [github.com/joaovictor-rl](https://github.com/joaovictor-rl)
