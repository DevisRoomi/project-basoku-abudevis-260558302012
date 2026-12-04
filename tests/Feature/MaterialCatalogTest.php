<?php

namespace Tests\Feature;

use App\Livewire\MaterialCatalog;
use App\Models\Material;
use Database\Seeders\MaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaterialCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MaterialSeeder::class);
    }

    public function test_material_catalog_component_renders_read_only_price_board_without_duplicate_cart(): void
    {
        Livewire::test(MaterialCatalog::class)
            ->assertSee('Daftar Harga Transparan')
            ->assertSee('Hitung & Pesan di Kalkulator')
            ->assertSee('Kategori: Daging')
            ->assertSee('Kategori: Tepung')
            ->assertSee('Kategori: Bumbu')
            ->assertSee('Daging Sapi')
            ->assertSee('Daging Ayam')
            ->assertSee('Tepung Tapioka')
            ->assertSee('Bawang Putih Kupas')
            ->assertSee('Garam Kasar')
            ->assertSee('Jasa Selepan (Penggilingan)')
            ->assertSee('Tersedia')
            ->assertDontSee('Keranjang Belanja Bahan')
            ->assertDontSee('Pesan Langsung')
            ->assertDontSee('incrementItem');
    }

    public function test_welcome_and_catalog_pages_render_material_catalog_cleanly(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('id="daftar-harga"', false)
            ->assertSee('Daftar Harga Transparan')
            ->assertDontSee('Keranjang Belanja Bahan');

        $this->get('/daftar-harga')
            ->assertStatus(200)
            ->assertSeeLivewire(MaterialCatalog::class)
            ->assertSee('Katalog Harga Bahan Baku &amp; Jasa Selepan', false);
    }

    public function test_can_filter_materials_by_category(): void
    {
        Livewire::test(MaterialCatalog::class)
            ->set('activeCategory', 'tepung')
            ->assertSee('Tepung Tapioka')
            ->assertDontSee('Daging Sapi');
    }

    public function test_can_search_materials(): void
    {
        Livewire::test(MaterialCatalog::class)
            ->set('search', 'merica')
            ->assertSee('Merica Bubuk Sachet')
            ->assertDontSee('Daging Sapi');
    }

    public function test_unavailable_materials_are_hidden_from_public_price_board(): void
    {
        $material = Material::where('name', 'Tepung ProBakso')->firstOrFail();
        $material->update(['is_available' => false]);

        Livewire::test(MaterialCatalog::class)
            ->assertDontSee('Tepung ProBakso')
            ->assertSee('Tepung Tapioka');
    }

    public function test_catalog_orders_categories_logically_and_groups_pelengkap_together(): void
    {
        Livewire::test(MaterialCatalog::class)
            ->assertSeeInOrder([
                'Kategori: Daging',
                'Kategori: Tepung',
                'Kategori: Bumbu',
                'Kategori: Pelengkap & Tambahan',
            ])
            ->assertSee('Telur Ayam')
            ->assertSee('Pengenyal Sobaso')
            ->assertSee('Penyedap Masako')
            ->assertSee('Micin Sasa (MSG)')
            ->assertSee('Mie Soun Putih (Standar)')
            ->assertSee('Mie Soun Putih (Besar)')
            ->assertSee('Saos Bakso / Sambal')
            ->assertSee('Kecap Manis')
            ->assertSee('Daun Seledri');
    }

    public function test_embedded_catalog_preserves_anchor_cta_after_livewire_filter_and_can_reset_empty_search(): void
    {
        Livewire::test(MaterialCatalog::class, ['embedded' => true])
            ->set('search', 'soun')
            ->assertSee('href="#racikan-saya"', false)
            ->set('search', 'bahan-tidak-ada-xyz')
            ->assertSee('Tampilkan Semua Bahan')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('activeCategory', 'all')
            ->assertSee('Daging Sapi');
    }
}
