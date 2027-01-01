# Mudanças da versão 4.1

- Painel de administração refeito: menu lateral, tudo em português e adaptado ao celular.
- Ficha do jogador com campos agrupados, datas legíveis, troca de senha, banimento e exclusão no mesmo lugar.
- Regras do jogo reunidas numa página só.
- Tarefas automáticas por URL, com chave secreta, comandos prontos e botão "Executar agora".
- Nova tarefa que recupera a vida aos poucos.
- Suspensão do fórum passa a diminuir um dia a cada virada do dia.
- Corrigido: coluna estreita demais nas tabelas, causada por uma regra de CSS da versão 4.0.
- Removidas três opções antigas que não tinham efeito no jogo (tipo de barra, formato da barra e registro de erros).
- Os endereços antigos do painel levam às páginas novas.

# Mudanças da versão 4.0

## Inteligência e batalha
- Luta contra monstros por turnos, com cinco ações e opção automática.
- IA que prevê golpes, aprende o estilo de cada jogador e se lembra dele na próxima luta.
- Dez monstros prontos, com as artes que já estavam no projeto.
- Arena entre jogadores usa o mesmo motor, com IA dos dois lados.
- Exploração pode levar a um encontro com monstro.

## Erros corrigidos
- O jogo não abria no PHP 8.
- A tabela `monsters` não existia no SQL.
- Resultado da luta contra monstro era gravado no jogador de mesmo número.
- Monstro de nível maior que o jogador dava menos experiência, e não mais.
- Alguns textos do fórum quebravam a página ou o SQL.
- Avatar, assinatura e gênero gravavam em colunas inexistentes.
- As tarefas de `cron` apontavam para um banco antigo e para o driver `mysql` extinto.

## Segurança
- Mercado: o preço e o vendedor vinham do formulário do comprador; agora vêm do banco.
- Mercado: era possível retirar anúncio e vender item de outra pessoa.
- Senhas em bcrypt no lugar de sha1.
- Proteção contra requisições forjadas (CSRF) e contra código em textos (XSS).
- Fim do `eval` nos menus e das consultas SQL montadas com texto do usuário.
- Avatares são recriados pelo servidor, o que descarta código escondido na imagem.
- Limite de tentativas de login por IP.
- Dados do banco fora do repositório (`config.local.php`).

## Removidos
- ADOdb de 2009, trocado por `lib/database.php`.
- `example.php` (expunha o `phpinfo`), `template.php`, `gm/test.php`, `gm/navigation.php` (repetido).
- `SQL.sql` e `SQL_OLD.sql`, que tinham e-mails e IPs reais. O esquema está em `lib/migrate.php`.
- Arquivos `error_log`, a pasta repetida `languages/` e a pasta repetida `images/monster/`.
