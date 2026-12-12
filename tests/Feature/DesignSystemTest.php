<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    public function test_guia_visual_so_existe_no_ambiente_local(): void
    {
        $this->get('/guia-visual')->assertNotFound();

        $this->app['env'] = 'production';
        $this->get('/guia-visual')->assertNotFound();

        $this->app['env'] = 'local';
        $this->get('/guia-visual')->assertOk();
    }

    public function test_guia_visual_demonstra_todos_os_componentes(): void
    {
        $this->app['env'] = 'local';
        $html = $this->get('/guia-visual')->getContent();

        foreach (['data-ui="navbar"', 'data-ui="toast"', 'data-ui="breadcrumb"', 'data-ui="skeleton-page"',
            'data-ui="skeleton-list"', 'data-ui="skeleton-table"', 'data-ui="accordion"', 'data-ui="dropdown"',
            'data-ui="kebab"', 'data-ui="button"', 'data-ui="glass-card"', 'data-magnetic', 'data-reveal',
            'data-spotlight', 'data-parallax'] as $marca) {
            $this->assertStringContainsString($marca, $html, $marca);
        }
    }

    public function test_guia_visual_e_reservado_como_slug(): void
    {
        $this->assertContains('guia-visual', config('reserved_slugs'));
    }

    public function test_breadcrumb_e_semantico_e_marca_a_pagina_atual(): void
    {
        $html = Blade::render('<x-ui.breadcrumb :items="$items" />', ['items' => [
            ['label' => 'Início', 'url' => '/'], ['label' => '<b>Pizza</b>'],
        ]]);

        $this->assertStringContainsString('aria-label="Breadcrumb"', $html);
        $this->assertStringContainsString('<ol', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringNotContainsString('<b>Pizza', $html);
    }

    public function test_menu_hamburguer_informa_o_estado_e_fecha_com_esc(): void
    {
        $html = Blade::render('<x-ui.navbar :links="[[\'label\' => \'Cardápio\', \'url\' => \'/\']]" />');

        foreach (['aria-expanded', 'aria-controls="menu-mobile"', 'x-trap', 'keydown.escape', '<noscript>'] as $parte) {
            $this->assertStringContainsString($parte, $html, $parte);
        }
    }

    public function test_toast_fica_no_canto_superior_direito_e_le_a_sessao_sem_injetar_html(): void
    {
        session()->flash('success', '</script><script>alert(1)</script>');
        $html = Blade::render('<x-ui.toast />');

        $this->assertStringContainsString('top-4 right-4 z-50', $html);
        $this->assertStringContainsString('notify', $html);
        $this->assertStringNotContainsString('<script>alert', $html);
    }

    public function test_excluir_pede_confirmacao(): void
    {
        $html = Blade::render('<x-ui.kebab-menu subject="Combo" />');

        $this->assertSame(1, substr_count($html, 'Essa'));
    }

    public function test_nenhum_item_proibido_nas_telas(): void
    {
        $files = [...File::allFiles(resource_path('views')), ...File::allFiles(resource_path('css')),
            ...File::allFiles(resource_path('js'))];

        foreach ($files as $file) {
            $content = File::get($file);
            $name = $file->getRelativePathname();

            $this->assertDoesNotMatchRegularExpression('/purple|violet|indigo|fuchsia/i', $content, $name);
            $this->assertDoesNotMatchRegularExpression('/grid-cols-3\b|repeat\(\s*3\s*,/', $content, $name);
            $this->assertDoesNotMatchRegularExpression('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}]/u', $content, $name);
        }
    }

    public function test_cores_dos_temas_tem_contraste_aa(): void
    {
        $css = File::get(resource_path('css/app.css'));

        foreach ([':root', '[data-theme="light"]'] as $selector) {
            $this->assertSame(1, preg_match('/^'.preg_quote($selector, '/').'\s*\{(.*?)\}/ms', $css, $block), $selector);
            preg_match_all('/--([\w-]+):\s*(#[0-9a-fA-F]{6})/', $block[1], $found);
            $color = array_combine($found[1], $found[2]);

            $pairs = [['text', 'bg', 4.5], ['muted', 'bg', 4.5], ['text', 'panel', 4.5], ['muted', 'panel', 4.5],
                ['link', 'bg', 4.5], ['link', 'panel', 4.5], ['on-action', 'primary', 4.5],
                ['on-action', 'secondary', 4.5], ['on-action', 'danger', 4.5], ['focus', 'bg', 3.0],
                ['focus', 'panel', 3.0]];

            foreach ($pairs as [$front, $back, $minimum]) {
                $ratio = $this->contraste($color[$front], $color[$back]);
                $this->assertGreaterThanOrEqual($minimum, $ratio, "{$selector}: {$front} sobre {$back} = {$ratio}");
            }
        }
    }

    private function contraste(string $a, string $b): float
    {
        $luminancia = function (string $hex): float {
            [$r, $g, $bl] = array_map(function (string $par): float {
                $v = hexdec($par) / 255;

                return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }, str_split(ltrim($hex, '#'), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $bl;
        };

        [$x, $y] = [$luminancia($a), $luminancia($b)];

        return round((max($x, $y) + 0.05) / (min($x, $y) + 0.05), 2);
    }
}
