<?php

namespace Tests\Unit;

use App\Support\Markdown;
use Tests\TestCase;

// DESIGN-3011 — rendu Markdown sûr des revues, notes et rapports.
class MarkdownTest extends TestCase
{
    public function test_le_markdown_courant_est_rendu(): void
    {
        $html = Markdown::html("### Titre\n\n**Gras** et liste :\n\n- un\n- deux");
        $this->assertStringContainsString('<h3>Titre</h3>', $html);
        $this->assertStringContainsString('<strong>Gras</strong>', $html);
        $this->assertStringContainsString('<li>deux</li>', $html);
    }

    public function test_le_html_saisi_et_les_liens_dangereux_sont_neutralises(): void
    {
        $html = Markdown::html("<script>alert(1)</script>\n\n<img src=x onerror=alert(1)>\n\n[clic](javascript:alert(1)) [b](JaVaScRiPt:alert(1)) [c](data:text/html,x)");
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertDoesNotMatchRegularExpression('/<img\b[^>]*onerror/i', $html);
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $html);
        $this->assertStringNotContainsString('data:text/html', $html);
    }

    public function test_les_images_externes_sont_retirees_et_les_images_du_sgt_gardees(): void
    {
        $html = Markdown::html("![pixel](https://pistage.example/p.png) ![logo](/images/logo-kaytech-480.png) ![x](//pistage.example/p.png)");
        $this->assertStringNotContainsString('pistage.example', $html);
        $this->assertStringContainsString('[image externe retirée : pixel]', $html);
        $this->assertStringContainsString('src="/images/logo-kaytech-480.png"', $html);
    }

    public function test_le_texte_entre_chevrons_est_conserve(): void
    {
        $html = Markdown::html('Dossier www/<projet>/ et type Collection<Tache>');
        $this->assertStringContainsString('www/&lt;projet&gt;/', $html);
        $this->assertStringContainsString('Collection&lt;Tache&gt;', $html);
    }

    public function test_un_texte_vide_donne_une_chaine_vide(): void
    {
        $this->assertSame('', Markdown::html(null));
        $this->assertSame('', Markdown::html("  \n "));
    }
}
