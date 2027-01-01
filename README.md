# Tinti CPT

Plugin WordPress da Tinti Marketing: cria tipos de conteúdo (CPT) e campos pelo painel, aplica o design do cliente e entrega a home já preparada para SEO. Não precisa do Elementor Pro nem do JetEngine.

## Prévia do painel — versão 1.3.0

Imagens ilustrativas baseadas nos campos e na estrutura do código da versão 1.3.0, com dados fictícios. Não são capturas de um WordPress em produção. A aparência pode variar conforme a versão do WordPress e os plugins de administração ativos.

### Configuração do tipo de conteúdo e campos

A Tinti Marketing define os campos, as opções e quais dados aparecem no site ou podem ser filtrados.

![Prévia da configuração de CPT e campos para imobiliária](docs/imagens/painel-campos.png)

### Cadastro do imóvel pelo cliente

O cliente preenche os campos definidos, sem editar o código ou o layout do site.

![Prévia do editor de imóveis com os campos personalizados](docs/imagens/cadastro-imovel.png)

## Pastas

- `plugin/`: o código, igual para todos os clientes.
- `clientes/<nome>/`: `config.php` (contatos, cores, SEO e tipos iniciais), `home.html` (seções da home) e `assets/`.
- `dist/`: pacote de atualização, só código (vai para o repositório).
- `build/`: zips de primeira instalação, com os dados do cliente (não vão).

## Gerar o zip de um cliente

```powershell
.\empacotar.ps1 -Cliente david-madeireira
```

Instale em **Plugins → Adicionar → Enviar plugin**. A ativação cria os tipos do cliente e a home em rascunho; publique a página e escolha-a em **Configurações → Leitura**.

## Uso no painel

- **Tinti CPT:** criar e editar tipos e campos. Cada tipo pode ser um CPT próprio ou um post comum numa categoria.
- `[tinti_lista tipo="obras"]`: lista os itens de um tipo numa página.

## Publicar uma atualização

1. Altere o código e aumente a versão em `plugin/tinti-cpt.php` (cabeçalho e `TINTI_VERSAO`) e em `update.json`.
2. Rode `.\empacotar.ps1` para gerar `dist/tinti-cpt.zip`.
3. Faça commit e push na `main`.
4. No site: **Plugins → Verificar atualizações** e atualize.

O pacote de atualização não tem dados de cliente; o plugin preserva a pasta `cliente` do site. Repositório privado exige uma chave só de leitura, salva em **Tinti CPT**.

Não coloque senhas nem dados de acesso de clientes neste repositório.

## Versão 1.3.0 — modo independente + catálogo

O ZIP de dist/ agora também pode ser instalado em um WordPress novo, sem uma pasta
cliente/. Nesse modo, o plugin não cria uma home nem troca o template do tema:
Astra, Gutenberg ou Elementor podem definir a aparência do site. Os sites que já
têm cliente/config.php continuam usando os modelos próprios e a configuração
original. Nenhum tipo existente é alterado automaticamente.

### Imobiliária (ou outros segmentos)

1. Abra **Tinti CPT → Usar modelo imobiliária**. Revise os campos, nomes e
   identificadores (por padrão, imoveis) e clique em Salvar.
2. No novo menu **Imóveis**, cadastre um item com título, descrição, imagem destacada,
   galeria, valor, finalidade, cidade, bairro, área e demais características.
3. Crie uma página com o shortcode [tinti_catalogo tipo="imoveis" quantidade="12"].
   O catálogo exibe cards, filtros configurados e paginação. Os filtros de texto
   usam correspondência exata; opções usam seleção; números e moeda usam mínimo/máximo.
4. O detalhe de cada imóvel segue o tema em instalações independentes, com os dados
   e a galeria adicionados ao conteúdo. Configure opcionalmente o WhatsApp do tipo.
5. Para customizar o layout, use [tinti_campo chave="valor"] para um campo público do
   item atual, ou [tinti_detalhes] para todos os dados públicos e a galeria. As chaves
   aparecem no painel. O shortcode legado [tinti_lista tipo="imoveis"] continua válido.
   Para templates totalmente personalizados, o filtro PHP
   tinti_detalhes_automaticos permite desativar a inserção automática.

Campos podem ser texto, texto longo, número, data, URL HTTP/HTTPS, moeda BRL,
lista de opções ou sim/não. O administrador escolhe se aparecem no card, nos
detalhes ou nos filtros. O cliente que tem permissão para editar/publicar posts
pode preencher os dados. As permissões são as nativas de posts do WordPress;
não há novos perfis exclusivos nesta versão. Campos existentes mantêm suas chaves.

### Segurança e manutenção

- Esquema administrável apenas por usuários com manage_options; alterações
  protegidas por nonce. O salvamento de itens verifica nonce e edit_post.
- Valores são validados por tipo e dados inválidos não substituem os anteriores.
  A galeria aceita até 100 referências de imagens legíveis pelo usuário.
- Campos marcados como não públicos ficam fora dos cards, filtros, detalhes e
  shortcodes do Tinti CPT. Isso **não** é um cofre: outros plugins, a base e usuários
  autorizados podem ter acesso. Não guarde dados pessoais, senhas ou documentos ali.
- O catálogo pesquisa somente publicados sem senha e só aceita filtros definidos
  pelo administrador. Imóveis vendidos/alugados permanecem publicados; se desejar
  retirá-los do catálogo, mude o post para rascunho ou use o filtro de disponibilidade.
- Antes de atualizar sites existentes, teste em staging e faça backup do banco e
  da pasta cliente/. Não remova nem migre automaticamente essa pasta.
- Testes: php tests/campos-test.php; lint: find plugin -name '*.php' -exec php -l {} \;.
  O workflow de CI também valida o ZIP para PHP 7.4/8.3. Testes unitários isolados
  não substituem testes integrados com WordPress/tema e uma auditoria completa.
