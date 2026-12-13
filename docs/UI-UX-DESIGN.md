# UI/UX Design

## Cores (`resources/css/app.css`)
| Uso | Tema escuro (público) | Tema claro (painel) |
|---|---|---|
| Fundo | `#0F172A` | `#F8FAFC` |
| Superfície | `#1E293B` | `#FFFFFF` |
| Texto / secundário | `#F8FAFC` / `#CBD5E1` | `#0F172A` / `#475569` |
| Link | `#FB923C` | `#9A3412` |
| Botão principal | `#C2410C` | `#C2410C` |
| Botão secundário | `#047857` | `#047857` |
| Excluir | `#B91C1C` | `#B91C1C` |
| Destaque (detalhes) | `#EA580C` | `#EA580C` |
| Vidro | branco 8%, desfoque 14px | branco 72%, desfoque 14px |

Os botões usam tons mais fechados que `#EA580C` e `#059669` porque texto branco sobre esses dois não atinge o contraste 4,5:1.

Fonte: a do sistema do aparelho.

## Componentes (`resources/views/components/ui/`)
| Componente | Uso |
|---|---|
| `<x-ui.navbar :links>` | barra fixa; menu hambúrguer abaixo de 1024px |
| `<x-ui.button variant href magnetic>` | `primary`, `secondary`, `danger`, `ghost` |
| `<x-ui.glass-card :spotlight>` | cartão de vidro |
| `<x-ui.breadcrumb :items>` | trilha de navegação |
| `<x-ui.toast />` | avisos no canto superior direito (já nos layouts) |
| `<x-ui.skeleton variant rows>` | `page`, `list`, `table` |
| `<x-ui.accordion :items>` | seções que abrem e fecham |
| `<x-ui.dropdown name label :options selected>` | seleção |
| `<x-ui.kebab-menu subject id :items>` | menu de três pontos |

**Avisos:** no servidor, `session()->flash('success' | 'updated' | 'deleted' | 'error', 'texto')`; no navegador, `window.notify('success', 'texto')`.

**Efeitos:** atributos `data-magnetic`, `data-spotlight`, `data-reveal`, `data-parallax="0.06"`.

**Layouts:** `layouts.app` (público) e `layouts.panel` (painel).

**Guia visual:** `/guia-visual`, somente no ambiente local.

## Telas de acesso (T003)
- Cartão de vidro centralizado, uma coluna; componentes `auth-card` e `field` (rótulo, dica, erro ligado ao campo).
- Erro no campo (borda e texto) e aviso em toast.
- Cadastro em dois grupos (responsável e loja), com prévia do endereço enquanto digita.
- Botão mostra "Entrando…"/"Criando…" e bloqueia envio duplo.
- Painéis: tema claro, menu conforme o papel, botão "Sair" sempre visível.

## Privacidade (T004)
- Banner de cookies em vidro, no rodapé, sem bloquear a página; "Recusar opcionais" tem o mesmo destaque de "Aceitar todos".
- "Configurar preferências" abre as categorias (`details`), desmarcadas.
- Campos do responsável aparecem quando a data indica menos de 18 anos.
- Aceite obrigatório e marketing opcional em blocos separados.

## Painel-dev (T005)
- Indicadores compactos (2 colunas no celular, 4 no computador) e bloco assimétrico abaixo.
- Tabela vira lista no celular; ações no menu de três pontos, com confirmação para suspender.
- Integrações em acordeão.

## Painel da loja (T006)
- Três blocos em acordeão com cartões de vidro; o bloco com erro abre sozinho.
- Equipe: lista com menu de três pontos e formulário ao lado.
- Vitrine: banner, logo, situação (aberta ou fechada), horários e dados legais.
