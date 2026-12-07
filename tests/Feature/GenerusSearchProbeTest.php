<?php

namespace Tests\Feature;

use App\Http\Livewire\Administrasi\Generus\Index;
use App\Models\Desa;
use App\Models\User;
use Livewire\Livewire;
use Tests\TestCase;

class GenerusSearchProbeTest extends TestCase
{
    public function test_probe_search()
    {
        $user = User::first();
        $this->actingAs($user);

        $desa = Desa::accessibleBy($user)->first();

        $c = Livewire::test(Index::class);
        $c->call('parameterUpdated', $desa->ms_desa_id);

        $c->set('search', '');
        $dom = $c->lastRenderedDom;
        fwrite(STDERR, "\nempty search: rows=" . substr_count($dom, 'wire:key="generus-') . " emptyState=" . (str_contains($dom, 'Tidak Ada Data Generus') ? 'YES' : 'NO') . "\n");
        fwrite(STDERR, "kelompok tabs in dom=" . substr_count($dom, 'id="tabKelompok') . "\n");

        $c->set('search', 'yafa');
        $dom = $c->lastRenderedDom;
        fwrite(STDERR, "yafa search: rows=" . substr_count($dom, 'wire:key="generus-') . " emptyState=" . (str_contains($dom, 'Tidak Ada Data Generus') ? 'YES' : 'NO') . "\n");

        $c->set('search', 'zzzznotexist');
        $dom = $c->lastRenderedDom;
        fwrite(STDERR, "nomatch search: rows=" . substr_count($dom, 'wire:key="generus-') . " emptyState=" . (str_contains($dom, 'Tidak Ada Data Generus') ? 'YES' : 'NO') . "\n");

        $this->assertTrue(true);
    }
}
