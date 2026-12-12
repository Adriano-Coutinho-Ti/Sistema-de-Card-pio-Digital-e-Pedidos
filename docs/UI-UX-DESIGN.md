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
