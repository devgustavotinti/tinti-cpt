# Tinti CPT

Plugin WordPress da Tinti Marketing: cria tipos de conteúdo (CPT) e campos pelo painel, aplica o design do cliente e entrega a home já preparada para SEO. Não precisa do Elementor Pro nem do JetEngine.

## Pastas

- `plugin/`: o código, igual para todos os clientes.
- `clientes/<nome>/`: `config.php` (contatos, cores, SEO e tipos iniciais), `home.html` (seções da home) e `assets/`.
- `dist/`: zips gerados (não vão para o repositório).

## Gerar o zip de um cliente

```powershell
.\empacotar.ps1 -Cliente david-madeireira
```

Instale em **Plugins → Adicionar → Enviar plugin**. A ativação cria os tipos do cliente e a home em rascunho; publique a página e escolha-a em **Configurações → Leitura**.

## Uso no painel

- **Tinti CPT:** criar e editar tipos e campos. Cada tipo pode ser um CPT próprio ou um post comum numa categoria.
- `[tinti_lista tipo="obras"]`: lista os itens de um tipo numa página.

## Atualizar

Altere o código, aumente `Version` em `plugin/tinti-cpt.php`, gere o zip e envie no painel do site, escolhendo substituir o plugin atual. A home já criada e os tipos editados no painel não são sobrescritos.

Não coloque senhas nem dados de acesso de clientes neste repositório.
