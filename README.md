# RPG Dynamax

RPG de navegador em português, feito em PHP e MySQL, com monstros que aprendem como você luta. É baseado no **ezRPG**, de Zeggy, e no **ezRPG DynaMax**, de [Bogatabeav](https://github.com/bogatabeav). Veja os [créditos](#17-créditos).

**Versão atual: 5.0** (01/01/2027)

![Luta contra a Águia de Fogo](docs/imagens/batalha.jpg)

## Índice

1. [Especificações](#1-especificações)
2. [Batalha por turnos](#2-batalha-por-turnos)
3. [Inteligência dos monstros](#3-inteligência-dos-monstros)
4. [Monstros](#4-monstros)
5. [Personagem](#5-personagem)
6. [Arena entre jogadores](#6-arena-entre-jogadores)
7. [Economia](#7-economia)
8. [Exploração](#8-exploração)
9. [Comunidade](#9-comunidade)
10. [Visual e celular](#10-visual-e-celular)
11. [Painel de administração](#11-painel-de-administração)
12. [Tarefas automáticas](#12-tarefas-automáticas)
13. [Segurança](#13-segurança)
14. [Instalação e atualização](#14-instalação-e-atualização)
15. [Onde mexer no código](#15-onde-mexer-no-código)
16. [Histórico de modificações](#16-histórico-de-modificações)
17. [Créditos](#17-créditos)
18. [Licença e uso livre](#18-licença-e-uso-livre)

## 1. Especificações

| Item | Detalhe |
|---|---|
| Linguagem | PHP 7.4 ou superior (testado no 8.3) |
| Extensões do PHP | `mysqli`, `mbstring` e `gd` (para avatares) |
| Banco de dados | MySQL 5.7+ ou MariaDB 10.3+ (testado no MariaDB 10.11), tabelas InnoDB em UTF-8 |
| Servidor | Apache. No Nginx, bloqueie as pastas `.git`, `cron` e `tests` na configuração, porque o `.htaccess` não vale lá |
| Dependências externas | Nenhuma biblioteca para instalar. Fontes e ícones já vêm no pacote |
| Idiomas | Português e inglês. Parte dos textos novos existe só em português |
| Temas | 7: Dynamax (padrão) e os clássicos Pro Light, Pro Dark, Black Dream, Minimal, scifi e Default |
| Conteúdo inicial | 10 monstros, 5 armas e 5 armaduras |
| Instalação | Pelo navegador, com `install.php` |

![Tela de entrada](docs/imagens/login.jpg)

## 2. Batalha por turnos

A cada turno você escolhe uma ação. O monstro já escolheu a dele, e as duas acontecem juntas.

| Ação | Dano | Chance de erro | Boa contra | Ruim contra |
|---|---|---|---|---|
| **Ataque** | 100% | 5% a 20% | Golpe rápido | Defesa |
| **Golpe pesado** | 170% | 25% a 40% | Ataque e golpe rápido | Defesa |
| **Golpe rápido** | 70% (90% contra defesa) | 3% | Defesa | Golpe pesado |
| **Defesa** | Contra-ataca o golpe pesado com 80% | | Golpe pesado | Golpe rápido |
| **Recuperar** | Devolve 25% da vida, 2 vezes por luta | | | Golpe pesado |

- Quem defende recebe só 40% do dano de um ataque e 30% do dano de um golpe pesado.
- O mais ágil age primeiro e tem até 50% de chance de bater duas vezes.
- **Lutar no automático** resolve a luta de uma vez.
- **Tentar fugir** funciona de 25% a 85% das vezes, conforme a agilidade.
- A luta fica salva: dá para fechar a página e voltar depois.
- No computador, as teclas **1 a 5** escolhem o golpe.
- O dano do último turno aparece sobre o retrato de cada lutador.

![Fim da luta com o resumo dos turnos](docs/imagens/vitoria.jpg)

## 3. Inteligência dos monstros

Em cada turno o monstro:

1. **Prevê** o seu próximo golpe, pelo histórico do que você costuma fazer.
2. **Calcula** o resultado de cada resposta possível.
3. **Escolhe** a melhor. Quanto menor a inteligência, mais ele erra a escolha.

Ele decide antes de você e nunca vê a sua jogada.

| Inteligência | O que muda |
|---|---|
| 1 e 2 | Age quase por instinto e esquece você depois da luta |
| 3 ou mais | Lembra do seu estilo na próxima luta |
| 4 ou mais | Recupera vida uma vez |
| 8 ou mais | Recupera vida duas vezes e às vezes blefa |

Antes do turno aparece um **sinal** do que ele pretende fazer. Os menos inteligentes se entregam quase sempre; os mais inteligentes disfarçam.

| Estilo | Comportamento |
|---|---|
| Equilibrado | Pesa ataque e defesa por igual |
| Agressivo | Prefere causar dano |
| Cauteloso | Prefere se proteger |
| Astuto | Aprende duas vezes mais rápido |
| Furioso | Ataca com tudo quando está com pouca vida |

Para medir a IA em lutas simuladas: `php tests/ia.php`. Com atributos iguais, o monstro de inteligência 10 vence quase sempre quem repete um padrão de golpes. Contra golpes sorteados não há padrão para aprender, e a inteligência deixa de fazer diferença.

![Ficha do monstro antes da luta](docs/imagens/apresentacao.jpg)

## 4. Monstros

| Monstro | Nível | Inteligência | Estilo | Vida | Ouro |
|---|---|---|---|---|---|
| Morto-vivo | 1 | 1 | Equilibrado | 40 | 30 |
| Lobisomem | 2 | 2 | Agressivo | 55 | 45 |
| Guardião da Floresta | 4 | 3 | Cauteloso | 160 | 80 |
| Minotauro | 6 | 4 | Furioso | 230 | 120 |
| Fera da Neve | 8 | 5 | Agressivo | 300 | 170 |
| Águia de Fogo | 10 | 6 | Astuto | 360 | 230 |
| Caveira Ancestral | 13 | 7 | Cauteloso | 490 | 320 |
| Unicórnio Sombrio | 16 | 8 | Astuto | 580 | 450 |
| Carneiro do Abismo | 20 | 9 | Furioso | 680 | 650 |
| Senhor do Cristal | 25 | 10 | Astuto | 800 | 1000 |

A lista mostra o risco de cada um em relação ao seu nível: fácil, justo, difícil ou mortal.

![Lista de monstros](docs/imagens/monstros.jpg)

## 5. Personagem

- Começa com 50 de vida, 10 de energia, 100 de ouro e 5 pontos para distribuir.
- Cada nível dá 3 pontos e 30 de vida máxima, e enche a vida.
- **Força** aumenta o dano. **Vitalidade** dá 20 de vida máxima e reduz o dano recebido. **Agilidade** ajuda a agir primeiro, errar menos e bater duas vezes.
- Cada luta custa 1 de energia.
- Na derrota, perde até 20% do ouro que está na mão e um pouco de experiência. O ouro do banco fica protegido.

A página inicial mostra a ficha e **o que fazer agora**: pontos para distribuir, vida baixa, mensagens, luta parada e um bom adversário para o seu nível.

![Página inicial do jogador](docs/imagens/inicio.jpg)

![Distribuição de pontos](docs/imagens/atributos.jpg)

## 6. Arena entre jogadores

- Busca por nome e por nível.
- O adversário pode estar desconectado: os dois lutam com a mesma IA.
- Quem é atacado recebe o relato da luta no Registro.
- Jogadores muito abaixo do seu nível ficam protegidos. A diferença é ajustada no painel.

![Arena](docs/imagens/arena.jpg)

## 7. Economia

**Loja:** mostra quanto cada item melhora em relação ao que você usa. Na revenda, paga metade do preço.

![Loja](docs/imagens/loja.jpg)

**Inventário:** uma arma e uma armadura em uso por vez.

![Inventário](docs/imagens/inventario.jpg)

**Mercado:** venda entre jogadores, com taxa de 10% na hora de anunciar. O valor da venda cai no banco do vendedor.

![Mercado](docs/imagens/mercado.jpg)

**Banco:** guarda o ouro e rende juros uma vez por dia.

Botões de 25%, 50% e tudo preenchem a quantia.

![Banco](docs/imagens/banco.jpg)

**Hospital:** recupera a vida por ouro. Se não der para pagar tudo, cura uma parte.

![Hospital](docs/imagens/hospital.jpg)

## 8. Exploração

São 100 buscas por dia. Em cada uma você pode achar:

| Resultado | Chance |
|---|---|
| Ouro | 38% |
| Encontro com um monstro do seu nível, se houver | 14% |
| Energia | 8% |
| Pontos de atributo | 2% |
| Nada | 38% |

![Exploração](docs/imagens/explorar.jpg)

## 9. Comunidade

- **Fórum** com categorias, tópicos fixos e trancados, citação, imagens e vídeos do YouTube.
- **Mensagens** entre jogadores.
- **Perfil** com avatar, assinatura, vitórias e derrotas.
- **Ranking** por nível, riqueza, atributos ou vitórias.

![Fórum](docs/imagens/forum.jpg)

![Tópico do fórum](docs/imagens/topico.jpg)

**Minha conta:** avatar, assinatura, nome, e-mail e senha.

![Minha conta](docs/imagens/conta.jpg)

## 10. Visual e celular

O tema **Dynamax** tira as cores das artes dos monstros: fundo escuro e destaques cor de brasa.

- Vida, energia, experiência e ouro ficam sempre à vista no topo.
- O menu tem ícones, marca a página atual e mostra o que não foi lido.
- No celular há uma barra de atalhos embaixo, e o menu completo abre em tela cheia.
- Botões grandes, foco visível para quem usa teclado, textos para leitores de tela e animações desligadas para quem pede menos movimento no aparelho.
- Clique duplo não envia a mesma ação duas vezes.

| Início | Luta | Menu |
|---|---|---|
| ![Início no celular](docs/imagens/celular-inicio.jpg) | ![Luta no celular](docs/imagens/celular.jpg) | ![Menu no celular](docs/imagens/celular-menu.jpg) |

O administrador troca o tema em **Painel > Tema e colunas**. Largura e colunas valem só para os temas clássicos.

Dentro do jogo, a página **Como jogar** explica golpes, atributos e a inteligência dos monstros.

![Como jogar](docs/imagens/ajuda.jpg)

## 11. Painel de administração

Entra quem tem nível de administrador acima de 20. Ver jogadores exige 75, editar exige 85 e mudar nome e idioma exige 90.

**Resumo:** jogadores, economia, lutas e os monstros que mais vencem.

![Resumo do painel](docs/imagens/painel-resumo.jpg)

**Editar jogador:** progresso, atributos, ouro e conta, além de trocar senha, banir e apagar.

![Editar jogador](docs/imagens/painel-jogador.jpg)

**Monstros:** atributos, inteligência, estilo e imagem. Também dá para apagar a memória de um monstro.

![Editar monstro](docs/imagens/painel-monstro.jpg)

**Regras do jogo:** acesso, batalha e banco numa página só.

![Regras do jogo](docs/imagens/painel-regras.jpg)

O painel cuida ainda de armas e armaduras, menu do jogo, módulos, limpeza e registros.

## 12. Tarefas automáticas

Ficam em **Painel > Regras do jogo > Tarefas automáticas**, com o endereço pronto, o comando para Windows e para Linux ou cPanel, e o botão **Executar agora**.

| Tarefa | Sugestão | O que faz | Por comando |
|---|---|---|---|
| `vida` | a cada 10 minutos | Devolve 10% da vida (ajustável) | `php cron/vida.php` |
| `energia` | a cada 10 minutos | Devolve 1 de energia | `php cron/revive.php` |
| `diario` | 1 vez por dia | Enche vida e energia, libera juros, renova as buscas e desconta um dia das suspensões do fórum | `php cron/reset.php` |

O endereço tem uma chave secreta (`cron.php?vida=CHAVE`). Sem ela nada é executado. Não divulgue o endereço; se vazar, troque a chave no painel.

![Tarefas automáticas](docs/imagens/painel-tarefas.jpg)

## 13. Segurança

- Senhas guardadas com bcrypt. As antigas são convertidas no primeiro login.
- Proteção contra requisições forjadas (CSRF) em todos os formulários.
- Textos dos jogadores são escapados, o que barra código malicioso (XSS).
- Consultas ao banco com parâmetros separados, contra injeção de SQL.
- Depois de 8 senhas erradas em 10 minutos, o IP fica bloqueado até o prazo passar.
- Avatares são recriados pelo servidor, com limite de 2 MB.
- Preços e donos dos itens vêm sempre do banco, nunca do formulário.
- A senha do banco fica em `config.local.php`, fora do Git.

## 14. Instalação e atualização

**Do zero**

1. Crie um banco vazio, com usuário e senha.
2. Envie os arquivos para o servidor.
3. Abra `seusite/install.php`, preencha e clique em **Instalar ou atualizar**.
4. Apague o `install.php`.
5. Configure as [tarefas automáticas](#12-tarefas-automáticas).

**Da versão 4.0 em diante**

1. Faça uma cópia da pasta atual.
2. Copie os arquivos novos por cima e aceite substituir. O `config.local.php` e os avatares são mantidos.
3. Apague o `install.php`, se ele voltar.

Na primeira visita depois de atualizar para a 5.0, o tema Dynamax é ligado uma única vez. Para voltar ao anterior, use **Painel > Tema e colunas**.

**Da versão 3**

1. Faça backup do banco e da pasta.
2. Envie a versão nova para uma pasta vazia.
3. Copie os avatares e as imagens de monstros que você adicionou.
4. Abra `install.php` e informe o mesmo banco. Jogadores, itens, fórum e mensagens são mantidos.
5. Apague o `install.php`.

## 15. Onde mexer no código

| Quero mudar | Arquivo |
|---|---|
| Dano, cura e chance de erro | `lib/battle_engine.php` |
| Como o monstro pensa, estilos e frases de sinal | `lib/monster_ai.php` |
| Prêmios e perdas da luta contra monstro | `battlem.php` |
| Experiência por nível | `exp_needed` e `gain_exp` em `lib/core.php` |
| Chances da exploração | `search.php` |
| Tarefas automáticas | `lib/cron_tasks.php` |
| Textos do jogo | `lib/languages/pt_br.php` |
| Cores e topo do tema novo | `templates/themes/Dynamax/style.css` |
| Cartões, luta, loja e botões (todos os temas) | `templates/game.css` |
| Ícones | `lib/icons.php` |
| Página de créditos | `creditos.php` |
| Visual do painel | `gm/admin.css` |
| Tabelas e dados iniciais | `lib/migrate.php` |

## 16. Histórico de modificações

A cada mudança no jogo:

1. Acrescente a modificação no topo desta lista, com versão e data.
2. Atualize a seção da característica que mudou e a versão no início deste arquivo.
3. Troque a foto em `docs/imagens/`, mantendo o mesmo nome, se a tela mudou.
4. Atualize `$version` em `config.php`.

### 5.0 (01/01/2027)

**Novo**

- Tema Dynamax, com barras de vida, energia e experiência sempre à vista.
- Telas de entrada, cadastro, início, luta, loja, inventário, banco, atributos e exploração redesenhadas.
- "O que fazer agora" na página inicial.
- Dano do turno sobre os retratos e teclas 1 a 5 na luta.
- Barra de atalhos no celular.
- Créditos no README e na página `creditos.php`.
- `config.exemplo.php`, para rodar no próprio computador.

**Corrigido**

- Os nomes dos autores originais voltaram ao topo dos arquivos. Tinham saído na versão 4.0.

### 4.1 (01/01/2027)

**Novo**

- Painel de administração refeito, com menu lateral, em português e adaptado ao celular.
- Tarefas automáticas por URL, com chave secreta, comandos prontos e execução na hora.
- Tarefa que recupera a vida aos poucos.
- Troca de senha de um jogador pelo painel.
- Este README, com fotos e seções por característica.

**Corrigido**

- Coluna estreita demais nas tabelas, causada por uma regra de CSS da versão 4.0.
- A suspensão do fórum não diminuía com o passar dos dias.
- O título "Entrar" ficava ilegível na tela de login.

**Removido**

- Três opções sem efeito: tipo de barra, formato da barra e registro de erros.

### 4.0 (01/01/2027)

**Novo**

- Batalha por turnos com cinco ações.
- Inteligência que prevê golpes, aprende e lembra de cada jogador.
- Dez monstros prontos, loja inicial e encontros na exploração.
- Instalador pelo navegador, que também atualiza bancos antigos.
- Página "Como jogar".

**Corrigido**

- O jogo não abria no PHP 8.
- A tabela de monstros não existia no SQL.
- Vencer um monstro matava o jogador de mesmo número.
- Monstro de nível maior dava menos experiência, e não mais.
- No mercado, dava para comprar por qualquer preço e vender itens de outras pessoas.
- Avatar, assinatura e gênero gravavam em colunas que não existiam.

**Removido**

- ADOdb de 2009, trocado por `lib/database.php`.
- Arquivos que expunham dados do servidor ou de pessoas: `example.php`, `error_log`, `SQL.sql` e `SQL_OLD.sql`.

## 17. Créditos

| Quem | O que fez | Onde encontrar |
|---|---|---|
| **Zeggy** | Criou o ezRPG, o motor que deu origem a tudo | [ezRPG no SourceForge](https://sourceforge.net/projects/ezrpg/), [ezrpg-legacy no GitHub](https://github.com/ezrpg-legacy) |
| **Bogatabeav** | Criou o ezRPG DynaMax: fórum, módulos, colunas e menus. Também revisou o mercado | [GitHub](https://github.com/bogatabeav), [DynaMax no SourceForge](https://sourceforge.net/projects/dynamax/) |
| **MasterTester** | Mercado entre jogadores | Citado em `market.php` |
| **CheapDevotion** | Coautor do painel original: itens, banimentos, menus, temas e colunas | Citado em arquivos de `gm/` |
| **Zen** | Cadastro de monstros original | Citado em `gm/register_monster.php` |
| **Matthew James Taylor** | Modelo de colunas usado nos temas clássicos | [matthewjamestaylor.com](http://matthewjamestaylor.com) |
| **Janilto Oliveira (Janiltojack)** | RPG Dynamax: tradução, personalização e direção do projeto | [GitHub](https://github.com/jackanilto) |
| **Claude, da Anthropic** | Programação das versões 4.0 a 5.0, a pedido de Janilto | |
| **Huerta Tipográfica** | Fontes Alegreya e Alegreya Sans (licença OFL) | [GitHub](https://github.com/huertatipografica/Alegreya) |
| **Lucide** | Ícones (licença ISC) | [lucide.dev](https://lucide.dev) |

Os nomes vieram dos cabeçalhos dos arquivos originais. O OpenHub e o HotScripts também apontam Zeggy como responsável pelo ezRPG, e o SourceForge aponta Bogatabeav como mantenedor do DynaMax.

Se você participou e não está na lista, abra uma issue que o seu nome entra.

![Página de créditos](docs/imagens/creditos.jpg)

## 18. Licença e uso livre

Pode baixar, usar, estudar, modificar e republicar. O arquivo `LICENSE.txt`, que veio com o projeto, é a [Creative Commons BY-NC-SA 3.0](https://creativecommons.org/licenses/by-nc-sa/3.0/), e ela pede três coisas:

1. **Manter os créditos** acima.
2. **Não usar com fins comerciais.**
3. **Publicar as versões modificadas com a mesma licença.**

No SourceForge, o DynaMax aparece com outra licença, a Attribution Assurance License, que também exige manter os créditos.

Para testar no seu computador, use `config.exemplo.php` como modelo ou abra o `install.php`.
