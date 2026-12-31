# Tinti CPT

Plugin WordPress da Tinti Marketing: cria tipos de conteúdo (CPT) e campos pelo painel, aplica o design do cliente e entrega a home já preparada para SEO. Não precisa do Elementor Pro nem do JetEngine.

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
