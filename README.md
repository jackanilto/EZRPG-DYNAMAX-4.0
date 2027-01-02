<p align="center"><img src="docs/imagens/logo.svg" alt="Reino de Arthan" width="480"></p>

# Reino de Arthan

RPG de navegador em português, feito em PHP e MySQL, com monstros que aprendem como você luta. É baseado no **ezRPG**, de Zeggy, e no **ezRPG DynaMax**, de [Bogatabeav](https://github.com/bogatabeav). Veja os [créditos](#20-créditos).

**Versão atual: 5.7.1** (01/01/2027)

![Luta contra a Águia de Fogo](docs/imagens/batalha.jpg)

## Índice

1. [Especificações](#1-especificações)
2. [Batalha por turnos](#2-batalha-por-turnos)
3. [Inteligência dos monstros](#3-inteligência-dos-monstros)
4. [Monstros](#4-monstros)
5. [Personagem](#5-personagem)
6. [Arena entre jogadores](#6-arena-entre-jogadores)
7. [Economia e poções](#7-economia-e-poções)
8. [Exploração](#8-exploração)
9. [Cidade, mina, caça e pesca](#9-cidade-mina-caça-e-pesca)
10. [Forja e materiais](#10-forja-e-materiais)
11. [Missões e história](#11-missões-e-história)
12. [Comunidade](#12-comunidade)
13. [Visual e celular](#13-visual-e-celular)
14. [Painel de administração](#14-painel-de-administração)
15. [Tarefas automáticas](#15-tarefas-automáticas)
16. [Segurança](#16-segurança)
17. [Instalação e atualização](#17-instalação-e-atualização)
18. [Onde mexer no código](#18-onde-mexer-no-código)
19. [Histórico de modificações](#19-histórico-de-modificações)
20. [Créditos](#20-créditos)
21. [Licença e uso livre](#21-licença-e-uso-livre)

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
| Conteúdo inicial | 10 monstros, 5 armas, 29 armaduras e acessórios, 7 poções, 18 animais e peixes, 5 minas e 9 materiais |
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
- **Poção de vida** do inventário pode ser bebida na luta: gasta o turno, até 2 por luta, sem gastar o Recuperar.
- **Lutar no automático** resolve a luta de uma vez.
- **Tentar fugir** funciona de 25% a 85% das vezes, conforme a agilidade.
- A luta fica salva: dá para fechar a página e voltar depois.
- No computador, as teclas **1 a 5** escolhem o golpe.
- O dano do último turno aparece sobre o retrato de cada lutador.

![Fim da luta com o resumo dos turnos](docs/imagens/vitoria.jpg)

### Fugir, se curar e voltar

O dano causado em um monstro **continua valendo** quando você foge, empata ou é derrotado. Dá tempo de se curar e voltar, mas ele se recupera o tempo todo, cada um no seu ritmo, sempre mais devagar que o jogador.

- A vida dele aparece na lista de monstros, na ficha e na página inicial, com o tempo que falta para ficar inteiro.
- Empate também guarda o ferimento. Luta deixada parada por mais de 2 minutos conta como descanso para o monstro.
- A ficha mostra com quanta vida você o deixou, há quanto tempo, e quanto ele já recuperou.
- Ele só volta inteiro de uma vez depois que você vence.
- Cada jogador tem os seus próprios ferimentos.
- O ritmo é ajustado no painel, no campo **Recuperação completa (minutos)**.

![Monstro ferido depois de uma fuga](docs/imagens/ferido.jpg)

### Luta animada

A luta acontece em um palco HTML5 (Canvas), com personagens de corpo inteiro, sem plugin nem biblioteca externa.

![Luta animada](docs/imagens/anim-palco.gif)

- **11 monstros articulados:** humanoides, quadrúpedes, ave e feiticeiro, cada um com o seu jeito de atacar e de cair.
- **Herói com o seu equipamento:** as cores mudam com a faixa de cada peça, aparecem escudo, capa e colar, e a arma brilha a partir de +7.
- **7 cenários** para os monstros, com neve, brasas, folhas ou névoa, e uma arena com plateia para as lutas entre jogadores.
- **Cada golpe tem o seu movimento:** o pesado salta e treme a tela, o rápido avança direto, a defesa solta faíscas azuis.
- **Sem recarregar a página** entre os turnos. Lutas longas têm o botão **Pular**.
- **Som** opcional, começa desligado.
- Quem decide o resultado é sempre o servidor; o palco só mostra. Com **reduzir movimento** ligado no aparelho, ou sem JavaScript, a luta aparece em retratos.

Em **Painel > Monstros > Editar > Corpo na luta animada** você escolhe o corpo de um monstro novo. No automático, ele segue a imagem, e uma imagem desconhecida usa o Morto-vivo.

![Os monstros](docs/imagens/corpos.jpg)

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

| Monstro | Nível | Inteligência | Estilo | Vida | Ouro | Recupera tudo em |
|---|---|---|---|---|---|---|
| Morto-vivo | 1 | 1 | Equilibrado | 40 | 30 | 9 h |
| Lobisomem | 2 | 2 | Agressivo | 55 | 45 | 3 h |
| Guardião da Floresta | 4 | 3 | Cauteloso | 160 | 80 | 4 h 30 min |
| Minotauro | 6 | 4 | Furioso | 230 | 120 | 7 h 30 min |
| Fera da Neve | 8 | 5 | Agressivo | 300 | 170 | 6 h |
| Águia de Fogo | 10 | 6 | Astuto | 360 | 230 | 3 h 45 min |
| Caveira Ancestral | 13 | 7 | Cauteloso | 490 | 320 | 12 h |
| Unicórnio Sombrio | 16 | 8 | Astuto | 580 | 450 | 4 h 30 min |
| Carneiro do Abismo | 20 | 9 | Furioso | 680 | 650 | 6 h 45 min |
| Senhor do Cristal | 25 | 10 | Astuto | 800 | 1000 | 5 h 15 min |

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

## 7. Economia e poções

**Loja:** mostra quanto cada item melhora em relação ao que você usa. Na revenda, paga metade do preço.

![Loja](docs/imagens/loja.jpg)

### Inventário e equipamento

O personagem fica no centro, com um espaço para cada peça, e a bolsa em grade ao lado.

| Espaço | O que dá | Conjunto inicial / médio / avançado |
|---|---|---|
| Arma | Ataque | de +2 a +30, em 5 armas |
| Armadura | Defesa | de +1 a +22, em 5 armaduras |
| Escudo | Proteção | 2% / 3% / 4% |
| Elmo | Proteção | 1% / 2% / 3% |
| Pernas | Proteção | 1% / 2% / 3% |
| Botas | Proteção | 1% / 1% / 2% |
| Capa | Proteção | 1% / 2% / 2% |
| Luvas | Dano causado | 1% / 2% / 3% |
| Colar | Dano causado | 1% / 1% / 2% |
| Anel | Dano causado | 1% / 2% / 3% |

- **Proteção** diminui o dano recebido. **Dano causado** aumenta o seu.
- Toque em um item para ver os detalhes, a comparação com o que você usa e os botões.
- No computador, dois cliques equipam ou usam. Também dá para arrastar da bolsa para o personagem e de volta.
- Itens iguais ocupam um quadro só, com a quantidade.
- A borda mostra a faixa de preço: cinza até 399 de ouro, azul até 1.499 e dourada acima disso.
- Para trocar o desenho de um item, salve `images/items/NUMERO.png`, com o número que aparece em `edit_item.php?id=` no painel.

![Inventário](docs/imagens/inventario.jpg)

### Poções e bufs

À venda na loja e no mercado, e achadas na exploração. São usadas pelo inventário.

| Poção | Efeito | Duração | Preço |
|---|---|---|---|
| Vida pequena | Recupera 25% da vida | na hora | 60 |
| Vida grande | Recupera 50% da vida | na hora | 160 |
| Energia pequena | Recupera 3 de energia | na hora | 180 |
| Energia grande | Recupera 6 de energia | na hora | 340 |
| Elixir de força | +15% de força | 20 min | 200 |
| Elixir de agilidade | +15% de agilidade | 20 min | 180 |
| Elixir de vigor | +15% de vida máxima | 30 min | 190 |

- Os elixires são bufs: a imagem da poção aparece logo acima do avatar, com contagem regressiva, em todas as páginas.
- Dá para ter os três bufs ao mesmo tempo, mas não repetir um que ainda está ativo.
- Força e agilidade valem para a luta que começar com o buf ativo, contra monstros e na arena.
- Até 3 poções de energia por dia e 2 de vida por luta.
- O lugar do avatar (acima do menu ou na coluna da direita) é escolhido em **Painel > Tema e colunas**.

![Poções na loja](docs/imagens/pocoes.jpg)

**Mercado:** venda entre jogadores, com taxa de 10% na hora de anunciar. O valor da venda cai no banco do vendedor.

![Mercado](docs/imagens/mercado.jpg)

**Banco:** guarda o ouro e rende juros uma vez por dia.

Botões de 25%, 50% e tudo preenchem a quantia.

![Banco](docs/imagens/banco.jpg)

**Hospital:** recupera a vida por ouro. Se não der para pagar tudo, cura uma parte.

![Hospital](docs/imagens/hospital.jpg)

## 8. Exploração

São 100 buscas por dia. Quando acabam, a tela mostra quanto falta para voltarem. Em cada uma você pode achar:

| Resultado | Chance |
|---|---|
| Ouro | 38% |
| Encontro com um monstro do seu nível, se houver | 14% |
| Energia | 8% |
| Pontos de atributo | 2% |
| Poção sorteada | 4% |
| Madeira | 20% |
| Nada | 14% |

![Exploração](docs/imagens/explorar.jpg)

## 9. Cidade, mina, caça e pesca

A cidade reúne os lugares do jogo em um mapa clicável e em uma lista, que é melhor no celular. O nome dela muda em **Painel > Cidade e minas**.

![Cidade](docs/imagens/cidade.jpg)

### Mina

Um turno vai de 1 a 8 horas, em tempo real, e continua contando com o jogo fechado. O máximo é de 8 horas por dia. O turno completo paga o dia inteiro; nos menores, cada hora vale menos:

| Horas | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 |
|---|---|---|---|---|---|---|---|---|
| Parte do pagamento do dia | 7,5% | 16% | 27% | 39% | 52% | 66% | 83% | 100% |

Oito turnos de 1 hora somam 60% do que paga um turno de 8.

| Mina | Nível | Turno completo |
|---|---|---|
| Carvão | 1 | 160 |
| Ferro | 5 | 400 |
| Prata | 10 | 900 |
| Ouro | 16 | 1.600 |
| Cristal | 22 | 3.000 |

- Durante o turno não dá para lutar, explorar, caçar nem pescar. Loja, banco, inventário e fórum continuam abertos.
- Quem sai antes recebe só pelas horas completas, com o valor do turno menor. As horas não trabalhadas voltam para o dia.
- O tempo que falta aparece acima do avatar.

![Mina](docs/imagens/mina.jpg)

### Caça e pesca

São 10 saídas de caça e 10 de pesca por dia, sem gastar energia.

| Jeito | Chance | O que traz | Se falhar |
|---|---|---|---|
| Ir com calma | 75% | 80% comum, 18% incomum, 2% raro | Nada |
| Arriscar | 45% | 30% comum, 50% incomum, 20% raro | Perde 5% da vida |

Agilidade aumenta a chance na caça e vitalidade na pesca, em até 15%.

| Lugar | Nível | Comum | Incomum | Raro |
|---|---|---|---|---|
| Campo | 1 | Lebre, 6 | Raposa, 15 | Veado-branco, 48 |
| Floresta | 6 | Javali, 16 | Cervo, 40 | Urso-negro, 125 |
| Montanha | 12 | Cabra-montesa, 34 | Lobo-cinzento, 85 | Leopardo-das-neves, 270 |
| Lago | 1 | Tilápia, 6 | Carpa, 15 | Carpa dourada, 48 |
| Rio | 6 | Truta, 16 | Dourado, 40 | Pintado gigante, 125 |
| Alto-mar | 12 | Robalo, 34 | Atum, 85 | Peixe-espada, 270 |

![Caça](docs/imagens/caca.jpg)

### Feira

Compra o que foi caçado e pescado. O preço de cada produto muda todo dia, entre 80% e 120% do normal, e é igual para todos. Também dá para vender a outros jogadores no mercado.

![Feira](docs/imagens/feira.jpg)

## 10. Forja e materiais

Na forja o jogador cria peças, melhora as que já tem e desmancha caça e pesca.

![Forja](docs/imagens/forja.jpg)

### Materiais

| Material | De onde vem | Preço no ferreiro |
|---|---|---|
| Madeira | Exploração | 6 |
| Carvão | Todas as minas | 8 |
| Ferro | Minas de carvão e de ferro | 15 |
| Prata | Mina de prata | 40 |
| Pepita de ouro | Mina de ouro | 90 |
| Couro | Desmanchar caça | 12 |
| Escama | Desmanchar pesca | 12 |
| Essência | Vencer monstros até 3 níveis abaixo do seu, ou mais fortes | 60 |
| Cristal | Mina de cristal | 350 |

- Um turno completo na mina rende 12 do minério principal (4 na de cristal) e 6 do secundário. Turnos menores rendem menos, como no pagamento.
- Cada animal ou peixe pode ser vendido na feira ou desmanchado, e a tela mostra quanto daria dos dois jeitos.

### Criar

Custa um quarto do preço da loja, mais os materiais. A receita sai do espaço e do preço da peça, então o que for cadastrado no painel já pode ser criado. Há 15% de chance de sair uma obra-prima, já em +2.

![Criar](docs/imagens/forja-criar.jpg)

### Melhorar até +10

| Para | +1 a +3 | +4 | +5 | +6 | +7 | +8 | +9 | +10 |
|---|---|---|---|---|---|---|---|---|
| Chance | 100% | 90% | 80% | 70% | 60% | 50% | 40% | 30% |

- Falhar gasta os materiais. De +5 em diante, também tira um nível, mas nunca abaixo de +3.
- Um cristal por tentativa impede a perda de nível.
- A peça nunca quebra.
- Cada nível soma 3% ao ataque ou à defesa da peça (no mínimo 0,2), ou 0,1% às peças de porcentagem.
- O nível acompanha a peça no mercado, e a loja paga 10% a mais por nível.

## 11. Missões e história

![Missões](docs/imagens/missoes.jpg)

### A história de Arthan

São 10 capítulos curtos que contam o que aconteceu com o fundador da vila e apresentam cada parte do jogo: loja, luta, caça, feira, mina e forja. No último, o jogador enfrenta o **Rei das Cinzas**, nível 12, que só aparece para quem chegou lá. Quem termina ganha 3 cristais e o título **Herói de Arthan**, mostrado no perfil.

![Rei das Cinzas](docs/imagens/chefe.jpg)

### Quadro da taverna

- Três missões por dia, conforme o nível: uma de luta, uma de coleta e uma na vila.
- Cada uma paga ouro (40 + 25 por nível), experiência (5 por nível) e material.
- Completar as três dá um bônus de 10 de ouro por nível, multiplicado pelos dias seguidos, até o sétimo. Todo sétimo dia dá também 1 cristal.
- Pular um dia recomeça a sequência.

## 12. Comunidade

- **Fórum** com categorias, tópicos fixos e trancados, citação, imagens e vídeos do YouTube.
- **Mensagens** entre jogadores.
- **Perfil** com avatar, assinatura, vitórias e derrotas.
- **Ranking** por nível, riqueza, atributos ou vitórias.

![Fórum](docs/imagens/forum.jpg)

![Tópico do fórum](docs/imagens/topico.jpg)

**Minha conta:** avatar, assinatura, nome, e-mail e senha.

![Minha conta](docs/imagens/conta.jpg)

## 13. Visual e celular

### Animações

Feitas só com SVG, CSS e um pouco de JavaScript, sem vídeo nem biblioteca externa. O personagem usa as cores do que está equipado: bronze, aço ou ouro.

| Explorar e caçar | Mina |
|---|---|
| ![Andando](docs/imagens/anim-andar.gif) | ![Minerando](docs/imagens/anim-mina.gif) |

| Forja | Pesca |
|---|---|
| ![Forjando](docs/imagens/anim-forja.gif) | ![Pescando](docs/imagens/anim-pesca.gif) |

A luta tem um palco próprio, explicado na [seção 2](#2-batalha-por-turnos).

Na cidade, o personagem passeia pela rua. Quem pede menos movimento no sistema do aparelho vê tudo parado.

O logo fica em `images/logo.svg` e o ícone da aba em `images/icone.svg`. O logo aparece enquanto o nome for Reino de Arthan; com outro nome em **Painel > Nome e idioma**, aparece o texto.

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

## 14. Painel de administração

Entra quem tem nível de administrador acima de 20. Ver jogadores exige 75, editar exige 85 e mudar nome e idioma exige 90.

**Resumo:** jogadores, economia, lutas e os monstros que mais vencem.

![Resumo do painel](docs/imagens/painel-resumo.jpg)

**Editar jogador:** progresso, atributos, ouro e conta, além de trocar senha, banir e apagar.

![Editar jogador](docs/imagens/painel-jogador.jpg)

**Monstros:** atributos, inteligência, estilo e imagem. Também dá para apagar a memória de um monstro.

![Editar monstro](docs/imagens/painel-monstro.jpg)

**Itens e poções:** armas, armaduras e acessórios, com o espaço de cada peça, poções, com efeito, força e duração, e animais e peixes, com lugar, raridade e preço.

**Cidade e minas:** nome da cidade, e nível, pagamento e minério de cada mina.

![Editar poção](docs/imagens/painel-pocao.jpg)

**Regras do jogo:** acesso, batalha e banco numa página só.

![Regras do jogo](docs/imagens/painel-regras.jpg)

O painel cuida ainda de menu do jogo, módulos, limpeza e registros.

## 15. Tarefas automáticas

Ficam em **Painel > Regras do jogo > Tarefas automáticas**, com o endereço pronto, o comando para Windows e para Linux ou cPanel, e o botão **Executar agora**.

| Tarefa | Sugestão | O que faz | Por comando |
|---|---|---|---|
| `vida` | a cada 10 minutos | Devolve 10% da vida (ajustável) | `php cron/vida.php` |
| `energia` | a cada 10 minutos | Devolve 1 de energia | `php cron/revive.php` |
| `diario` | Não precisa agendar: roda sozinha na primeira visita do dia | Enche vida e energia, libera juros, renova as buscas e desconta um dia das suspensões do fórum | `php cron/reset.php` |

O endereço tem uma chave secreta (`cron.php?vida=CHAVE`). Sem ela nada é executado. Não divulgue o endereço; se vazar, troque a chave no painel.

![Tarefas automáticas](docs/imagens/painel-tarefas.jpg)

## 16. Segurança

- Senhas guardadas com bcrypt. As antigas são convertidas no primeiro login.
- Proteção contra requisições forjadas (CSRF) em todos os formulários.
- Textos dos jogadores são escapados, o que barra código malicioso (XSS).
- Consultas ao banco com parâmetros separados, contra injeção de SQL.
- Depois de 8 senhas erradas em 10 minutos, o IP fica bloqueado até o prazo passar.
- Avatares são recriados pelo servidor, com limite de 2 MB.
- Preços e donos dos itens vêm sempre do banco, nunca do formulário.
- A senha do banco fica em `config.local.php`, fora do Git.

## 17. Instalação e atualização

**Do zero**

1. Crie um banco vazio, com usuário e senha.
2. Envie os arquivos para o servidor.
3. Abra `seusite/install.php`, preencha e clique em **Instalar ou atualizar**.
4. Apague o `install.php`.
5. Configure as [tarefas automáticas](#15-tarefas-automáticas).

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

**Recuperação de senha por e-mail**

Em **Painel > Nome, idioma e e-mail**, preencha o remetente com um endereço do seu domínio, confira o endereço do jogo, salve e use **Enviar um teste para mim**. Até o remetente ser preenchido, a página avisa que a recuperação está desligada. O link vale 1 hora e uma vez só, e o banco guarda apenas o resumo dele.

**Publicação automática pelo GitHub**

O arquivo `.github/workflows/deploy.yml` envia o jogo para a hospedagem a cada push no ramo `main`.

1. Instale o jogo na hospedagem uma vez, com o `install.php`.
2. Na hospedagem, crie uma conta de FTP que aponte direto para a pasta do jogo.
3. No GitHub, em **Settings > Secrets and variables > Actions**, crie `FTP_SERVER`, `FTP_USERNAME` e `FTP_PASSWORD`.
4. Faça um push, ou use **Actions > Publicar no site > Run workflow**.

Antes de enviar, ele confere se há erro de sintaxe no PHP e, se houver, não publica. O `config.local.php` e os avatares dos jogadores ficam como estão no servidor. Mudanças só no README ou em `docs/` não disparam o envio.

## 18. Onde mexer no código

| Quero mudar | Arquivo |
|---|---|
| Dano, cura e chance de erro | `lib/battle_engine.php` |
| Ferimentos e recuperação dos monstros | `lib/wounds.php` |
| Espaços de equipamento e o que cada um dá | `lib/equipment.php` |
| Desenhos dos itens | `images/items/` |
| Capítulos, missões do dia e prêmios | `lib/quests.php` |
| Envio de e-mail | `lib/mailer.php` |
| Materiais, receitas e chances da forja | `lib/forge.php` |
| Palco da luta: corpos, cenários, golpes e som | `lib/palco.js` |
| Personagem e cenas animadas | `lib/scene.php` e a seção Cenas de `templates/game.css` |
| Pagamento da mina, saídas, chances e preços da feira | `lib/work.php` |
| Mapa da cidade | `images/city/cidade.svg` |
| Poções, bufs e limites de uso | `lib/potions.php` |
| Desenhos das poções | `images/potions/` |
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
| Tabelas e dados iniciais | `lib/migrate.php` e `lib/upgrade.php` |

## 19. Histórico de modificações

A cada mudança no jogo:

1. Acrescente a modificação no topo desta lista, com versão e data.
2. Atualize a seção da característica que mudou e a versão no início deste arquivo.
3. Troque a foto em `docs/imagens/`, mantendo o mesmo nome, se a tela mudou.
4. Atualize `$version` em `config.php`.

### 5.7.1 (02/01/2027)

**Corrigido**

- O dano causado no monstro também vale depois de uma derrota. Antes ele voltava inteiro. Apontado por Janilto.
- Os monstros se recuperavam mais rápido que o jogador. Agora levam o triplo do tempo. Quem já tinha mudado o valor no painel fica com o seu.
- A ficha do monstro mostra o histórico: com quanta vida ficou, há quanto tempo e quanto recuperou.

### 5.7 (02/01/2027)

**Novo**

- Luta animada em HTML5, com personagens de corpo inteiro. Pedido de Janilto.
- Lutas da arena também são reproduzidas, com o equipamento dos dois jogadores.
- Escolha do corpo de cada monstro no painel.

**Mudou**

- Os turnos não recarregam mais a página.

### 5.6 (02/01/2027)

**Novo**

- Missões do dia, com prêmio que cresce em dias seguidos.
- História de Arthan em 10 capítulos, com chefe próprio e título.
- "Esqueci minha senha", por e-mail.

**Segurança**

- Cadastro com proteção contra robôs: campo escondido, tempo mínimo e limite de contas por conexão, ajustável em **Painel > Regras do jogo**.

**Mudou**

- Quem está trabalhando na mina não pode ser atacado na arena.

### 5.5.3 (01/01/2027)

- A publicação pelo GitHub não envia mais arquivos vazios, que derrubavam a conexão FTPS.

### 5.5.2 (01/01/2027)

- Publicação automática na hospedagem pelo GitHub.

### 5.5.1 (01/01/2027)

- O jogo ganhou nome próprio: **Reino de Arthan**, escolhido por Janilto. Antes era RPG Dynamax.
- Logo na entrada e no topo, e ícone na aba do navegador.
- Quem ainda usava o nome antigo passa para o novo sozinho. Um nome próprio escolhido no painel é mantido.

### 5.5 (01/01/2027)

**Novo**

- Forja: criar peças, melhorar até +10 e desmanchar caça e pesca. Escolha de Janilto.
- 9 materiais, vindos da mina, da caça, da pesca, da exploração e dos monstros.
- Personagem animado na exploração, caça, pesca, mina, forja e cidade, com as cores do equipamento.
- Lutas contra monstros animadas golpe a golpe.

**Mudou**

- A mina paga em ouro e também em minério.
- Parte das buscas que não achavam nada agora rende madeira.

### 5.4 (01/01/2027)

**Novo**

- Cidade com mapa clicável. Mina, caça, pesca e feira. Ideias de Janilto.
- Turnos de mina de 1 a 8 horas, com pagamento maior por hora no turno completo.
- 18 animais e peixes, em seis lugares, com preço que muda todo dia.
- Página **Cidade e minas** no painel, e cadastro de animais em **Itens e poções**.
- Cidade, Mina e Caça e pesca entram sozinhas no menu do jogo.

**Mudou**

- No celular, o atalho Loja virou Cidade, que leva à loja e aos outros lugares.

### 5.3 (01/01/2027)

**Novo**

- Inventário com personagem, dez espaços de equipamento e bolsa em grade. Ideia de Janilto, inspirada em Lineage 2.
- 24 peças: escudo, elmo, pernas, botas, capa, luvas, colar e anel, em três faixas.
- Proteção e dano causado, em porcentagem, contam nas lutas com monstros e na arena.
- Filtro por espaço na loja e escolha do espaço no painel.

**Mudou**

- Cada item tem o seu desenho na loja, no mercado e no inventário.
- As armas e armaduras antigas foram para os espaços Arma e Armadura, e o que estava em uso continua em uso.

### 5.2 (01/01/2027)

**Novo**

- Poções de vida e energia, e elixires de força, agilidade e vigor. Ideia de Janilto.
- Bufs em uso aparecem acima do avatar, com a imagem da poção e contagem regressiva.
- Poção de vida pode ser usada durante a luta.
- Poções na loja, no mercado, no inventário e na exploração, e cadastro delas no painel.

**Mudou**

- O avatar ficou maior e aparece em todas as páginas, na coluna lateral.

### 5.1 (01/01/2027)

**Novo**

- O monstro continua ferido depois de uma fuga ou empate, e cada um se recupera no seu ritmo. Ideia de Janilto.
- Vida atual e tempo de recuperação na lista, na ficha e no início.
- Campo de recuperação no cadastro de monstros.
- O banco se atualiza sozinho quando os arquivos novos são copiados.

### 5.0.1 (01/01/2027)

**Corrigido**

- A virada do dia dependia de agendamento. Sem ele, as buscas, os juros e a energia não voltavam. Agora ela roda sozinha na primeira visita depois da meia-noite.
- Com as buscas esgotadas, a tela de exploração só apagava os botões. Agora explica o motivo e mostra quanto falta.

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

## 20. Créditos

| Quem | O que fez | Onde encontrar |
|---|---|---|
| **Zeggy** | Criou o ezRPG, o motor que deu origem a tudo | [ezRPG no SourceForge](https://sourceforge.net/projects/ezrpg/), [ezrpg-legacy no GitHub](https://github.com/ezrpg-legacy) |
| **Bogatabeav** | Criou o ezRPG DynaMax: fórum, módulos, colunas e menus. Também revisou o mercado | [GitHub](https://github.com/bogatabeav), [DynaMax no SourceForge](https://sourceforge.net/projects/dynamax/) |
| **MasterTester** | Mercado entre jogadores | Citado em `market.php` |
| **CheapDevotion** | Coautor do painel original: itens, banimentos, menus, temas e colunas | Citado em arquivos de `gm/` |
| **Zen** | Cadastro de monstros original | Citado em `gm/register_monster.php` |
| **Matthew James Taylor** | Modelo de colunas usado nos temas clássicos | [matthewjamestaylor.com](http://matthewjamestaylor.com) |
| **Janilto Oliveira (Janiltojack)** | Reino de Arthan (antes RPG Dynamax): tradução, personalização e direção do projeto | [GitHub](https://github.com/jackanilto) |
| **Claude, da Anthropic** | Programação das versões 4.0 a 5.0, a pedido de Janilto | |
| **Huerta Tipográfica** | Fontes Alegreya e Alegreya Sans (licença OFL) | [GitHub](https://github.com/huertatipografica/Alegreya) |
| **Lucide** | Ícones (licença ISC) | [lucide.dev](https://lucide.dev) |

Os nomes vieram dos cabeçalhos dos arquivos originais. O OpenHub e o HotScripts também apontam Zeggy como responsável pelo ezRPG, e o SourceForge aponta Bogatabeav como mantenedor do DynaMax.

Se você participou e não está na lista, abra uma issue que o seu nome entra.

![Página de créditos](docs/imagens/creditos.jpg)

## 21. Licença e uso livre

Pode baixar, usar, estudar, modificar e republicar. O arquivo `LICENSE.txt`, que veio com o projeto, é a [Creative Commons BY-NC-SA 3.0](https://creativecommons.org/licenses/by-nc-sa/3.0/), e ela pede três coisas:

1. **Manter os créditos** acima.
2. **Não usar com fins comerciais.**
3. **Publicar as versões modificadas com a mesma licença.**

No SourceForge, o DynaMax aparece com outra licença, a Attribution Assurance License, que também exige manter os créditos.

Para testar no seu computador, use `config.exemplo.php` como modelo ou abra o `install.php`.
