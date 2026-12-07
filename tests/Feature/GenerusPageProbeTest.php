<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class GenerusPageProbeTest extends TestCase
{
    public function test_probe_page()
    {
        $user = User::first();
        $this->actingAs($user);

        $res = $this->get(route('administrasi.generasi-penerus'));
        $html = $res->getContent();

        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML($html);
        libxml_clear_errors();

        $xp = new \DOMXPath($doc);
        $inputs = $xp->query('//input[@placeholder="Ketik nama generus..."]');
        fwrite(STDERR, "\ninput found=" . $inputs->length . "\n");

        foreach ($inputs as $input) {
            $node = $input;
            $closest = null;
            while ($node) {
                if ($node instanceof \DOMElement && $node->hasAttribute('wire:id')) {
                    $closest = $node->getAttribute('wire:id');
                    $name = '';
                    $init = $node->getAttribute('wire:initial-data');
                    if ($init) {
                        $decoded = json_decode(html_entity_decode($init), true);
                        $name = $decoded['fingerprint']['name'] ?? '';
                    }
                    fwrite(STDERR, "closest wire:id={$closest} name={$name}\n");
                    break;
                }
                $node = $node->parentNode;
            }
            if (!$closest) {
                fwrite(STDERR, "NO wire:id ancestor!\n");
            }
        }

        $this->assertTrue(true);
    }
}
