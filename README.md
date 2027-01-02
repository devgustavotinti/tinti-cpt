# Tinti CPT

Plugin WordPress da Tinti Marketing: cria tipos de conteúdo (CPT) e campos pelo painel. Funciona com o tema ativo, com ou sem configuração específica de cliente. Não precisa do Elementor Pro nem do JetEngine.

## Pastas

- `plugin/`: o código, igual para todos os clientes.
- `clientes/<nome>/`: `config.php` (contatos, cores, SEO e tipos iniciais), `home.html` (seções da home) e `assets/`.
- `dist/`: pacote de atualização, só código (vai para o repositório).
- `build/`: zips de primeira instalação, com os dados do cliente (não vão).

## Instalação genérica (v1.3.0+)

Baixe o [ZIP oficial](https://github.com/devgustavotinti/tinti-cpt/raw/main/dist/tinti-cpt.zip) e instale em **Plugins → Adicionar → Enviar plugin**. Sem pasta `cliente/`, o plugin mantém o tema ativo e não cria nem altera a página inicial.

## Gerar o zip de um cliente

```powershell
.\empacotar.ps1 -Cliente david-madeireira
```

Instale em **Plugins → Adicionar → Enviar plugin**. A ativação cria os tipos do cliente e a home em rascunho; publique a página e escolha-a em **Configurações → Leitura**.

## Uso no painel

- **Tinti CPT:** criar e editar tipos e campos. Cada tipo pode ser um CPT próprio ou um post comum numa categoria.
- **Modelos de cadastro:** Veículos, Imóveis, Quartos, Obras, Máquinas ou Personalizado. Selecione um modelo, revise nomes, identificador, campos e galeria, e clique em Salvar. Os modelos não são ativados automaticamente, nem sobrescrevem tipos existentes; se um identificador já estiver em uso, escolha outro.
- `[tinti_dados]`: exibe os campos e a galeria do item atual; pode ser inserido no conteúdo ou template de um item do tema/Elementor. A listagem e os dados permanecem separados do design do cliente.
- `[tinti_lista tipo="obras"]`: lista os itens de um tipo numa página.

## Publicar uma atualização

1. Altere o código e aumente a versão em `plugin/tinti-cpt.php` (cabeçalho e `TINTI_VERSAO`) e em `update.json`.
2. Rode `.\empacotar.ps1` para gerar `dist/tinti-cpt.zip`.
3. Faça commit e push na `main`.
4. No site: **Plugins → Verificar atualizações** e atualize.

O pacote de atualização não tem dados de cliente; o plugin preserva a pasta `cliente` do site. Repositório privado exige uma chave só de leitura, salva em **Tinti CPT**.

Não coloque senhas nem dados de acesso de clientes neste repositório.

## Ecossistema planejado

O Tinti CPT é a base genérica (tipos, campos, galerias, listagens e modelos). Os módulos abaixo serão plugins separados em repositórios públicos, ainda não implementados aqui:

- **Tinti Filters:** busca, ordenação e filtros por campos e taxonomias.
- **Tinti Booking:** reservas de recursos por intervalo de datas, check-in/check-out, disponibilidade por unidade, bloqueios, regras de preço e confirmação.
- **Tinti Appointment:** agendamentos com horário, duração, profissional, intervalos e confirmação.

Booking e Appointment podem compartilhar a arquitetura de sincronização do Google Calendar: OAuth individual por cliente, consulta de ocupação (free/busy), criação/alteração/cancelamento dos eventos associados, ID externo persistido e sincronização periódica ou por notificações. O WordPress continua sendo a fonte de verdade para o inventário; a disponibilidade precisa ser revalidada e reservada atomicamente no servidor para evitar duplicações. E-mail de confirmação e links seguros de cancelamento/reagendamento; WhatsApp automático depende de integração autorizada. Nenhuma credencial, token OAuth ou informação privada de hóspedes deve ir ao GitHub.
