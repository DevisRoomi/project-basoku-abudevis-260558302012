<?php

namespace Tests\Feature;

use App\Livewire\Admin\ManageMaterials;
use App\Livewire\MaterialCatalog;
use App\Livewire\RecipeCalculator;
use App\Models\Material;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\MaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class ManageMaterialsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([AdminUserSeeder::class, MaterialSeeder::class]);
        $this->admin = User::where('email', 'admin@basoku.com')->first();
    }

    public function test_guest_cannot_access_manage_materials(): void
    {
        $response = $this->get('/admin/bahan');
        $response->assertRedirect('/masuk');
    }

    public function test_customer_cannot_access_manage_materials(): void
    {
        $customer = User::create([
            'name' => 'Pelanggan Biasa',
            'email' => 'customer@gmail.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $response = $this->actingAs($customer)->get('/admin/bahan');
        $response->assertForbidden();
    }

    public function test_admin_can_view_materials_table(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/bahan');

        $response->assertStatus(200);
        $response->assertSeeLivewire(ManageMaterials::class);
        $response->assertSee('Kelola Harga Bahan');
        $response->assertSee('Daging Sapi');
        $response->assertSee('Tepung Tapioka');
    }

    public function test_admin_can_open_add_modal(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->assertSet('showModal', false)
            ->call('openAddModal')
            ->assertSet('showModal', true)
            ->assertSet('isEditing', false)
            ->assertSet('name', '');
    }

    public function test_admin_can_add_new_material(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openAddModal')
            ->set('name', 'Lada Putih Bubuk')
            ->set('category', 'bumbu')
            ->set('unit', 'gram')
            ->set('package_unit', 'Pack')
            ->set('package_weight', 100.00)
            ->set('package_price', 6500.00)
            ->set('price', 65.00)
            ->set('is_available', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showModal', false)
            ->assertSee('Lada Putih Bubuk')
            ->assertSee('berhasil ditambahkan');

        $this->assertDatabaseHas('materials', [
            'name' => 'Lada Putih Bubuk',
            'category' => 'bumbu',
            'unit' => 'gram',
            'package_unit' => 'Pack',
            'package_weight' => 100.00,
            'package_price' => 6500.00,
            'price' => 65.00,
            'is_available' => true,
        ]);
    }

    public function test_admin_can_edit_existing_material(): void
    {
        $material = Material::where('name', 'Daging Sapi')->first();

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $material->id)
            ->assertSet('showModal', true)
            ->assertSet('isEditing', true)
            ->assertSet('name', 'Daging Sapi')
            ->set('price', 145.00) // update price from 140 to 145
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showModal', false)
            ->assertSee('berhasil diperbarui');

        $this->assertDatabaseHas('materials', [
            'id' => $material->id,
            'price' => 145.00,
        ]);
    }

    public function test_validation_fails_when_fields_are_invalid(): void
    {
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openAddModal')
            ->set('name', '')
            ->set('price', -10)
            ->call('save')
            ->assertHasErrors(['name', 'price']);
    }

    public function test_admin_can_toggle_material_availability(): void
    {
        $material = Material::where('name', 'Daging Sapi')->first();
        $this->assertTrue((bool) $material->is_available);

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('toggleAvailability', $material->id)
            ->assertSee('diubah menjadi');

        $this->assertFalse((bool) $material->fresh()->is_available);

        // Toggle back to available
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('toggleAvailability', $material->id)
            ->assertSee('diubah menjadi');

        $this->assertTrue((bool) $material->fresh()->is_available);
    }

    public function test_price_change_instantly_affects_public_catalog_and_calculator(): void
    {
        $material = Material::where('name', 'Daging Sapi')->first();

        // 1. Admin updates price of Daging Sapi from 140 to 180
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $material->id)
            ->set('price', 180.00)
            ->call('save')
            ->assertHasNoErrors();

        // 2. Verify that public MaterialCatalog immediately reflects the updated price
        Livewire::test(MaterialCatalog::class)
            ->assertSee('180');

        // 3. Verify that public RecipeCalculator uses the new price dynamically in UI and calculation
        // 500g sapi (180/g = 90.000) + Seimbang 500g campur (250g tapioka 4.500 + 250g sagu 6.000) + 7 bumbu skala 1.6x (8.476) + selepan (7.500) = 116.476
        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'start_from_zero')
            ->set('meatType', 'sapi')
            ->set('meatWeight', 500)
            ->assertSee('Rp 180.000/kg')
            ->assertSet('totalProportionalCost', 116476.0);
    }

    public function test_admin_materials_displays_accurate_units_and_updates_selling_mode(): void
    {
        $garlic = Material::where('name', 'Bawang Putih Kupas')->first();

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->assertSee('Timbang Bebas')
            ->assertSee('Kemasan Utuh')
            ->assertSee('Eceran Satuan')
            ->assertDontSee('Rp 2.500 / g')
            ->assertDontSee('Rp 4.500 / g')
            ->call('openEditModal', $garlic->id)
            ->assertSet('selling_mode', 'curah')
            ->set('selling_mode', 'kemasan')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'id' => $garlic->id,
            'selling_mode' => 'kemasan',
        ]);
    }

    public function test_updating_package_price_and_weight_auto_calculates_base_price_and_normalizes_commas(): void
    {
        $salt = Material::where('name', 'Garam Kasar')->first();

        // 1. Mode curah / kemasan: Rp 3.000 / 250g => Rp 12/g otomatis
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $salt->id)
            ->set('package_weight', '250')
            ->set('package_price', '3000')
            ->assertSet('price', 12.0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'id' => $salt->id,
            'package_price' => 3000.00,
            'price' => 12.00,
        ]);

        // 2. Mode satuan: harga dasar otomatis sama dengan harga kemasan penuh (mendukung koma desimal)
        $egg = Material::where('name', 'Telur Ayam')->first();
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $egg->id)
            ->set('selling_mode', 'satuan')
            ->set('package_price', '2750,5')
            ->assertSet('price', 2750.5)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'id' => $egg->id,
            'package_price' => 2750.50,
            'price' => 2750.50,
        ]);
    }

    public function test_indonesian_thousands_separator_and_direct_price_edit_syncs_package_price(): void
    {
        $tapioka = Material::where('name', 'Tepung Tapioka')->firstOrFail();

        // 1. Input ribuan Indonesia "10.000" untuk 500g => 10000.0 & Rp 20/g (bukan Rp 10!)
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $tapioka->id)
            ->set('package_price', '10.000')
            ->assertSet('price', 20.0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'id' => $tapioka->id,
            'package_price' => 10000.00,
            'price' => 20.00,
        ]);

        // 2. Edit langsung harga dasar daging (Rp 150/g) otomatis menyinkronkan package_price (Rp 150.000/kg)
        $beef = Material::where('name', 'Daging Sapi')->firstOrFail();
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $beef->id)
            ->set('price', 150)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('materials', [
            'id' => $beef->id,
            'price' => 150.00,
            'package_price' => 150000.00,
        ]);
    }

    public function test_admin_cannot_create_duplicate_material_name_and_renaming_core_material_preserves_calculator_lookup(): void
    {
        // 1. Validasi nama unik menolak duplikasi
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openAddModal')
            ->set('name', 'Daging Sapi')
            ->set('category', 'daging')
            ->set('price', 140)
            ->call('save')
            ->assertHasErrors(['name']);

        // 2. Rename bahan inti "Bawang Putih Kupas" -> "Bawang Lokal Super" + ubah harga ke Rp 60/g tetap terbaca via slug kanonik
        $garlic = Material::where('slug', 'bawang-putih-kupas')->firstOrFail();

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $garlic->id)
            ->set('name', 'Bawang Lokal Super')
            ->set('package_weight', 100)
            ->set('package_price', 6000)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('bawang-putih-kupas', $garlic->fresh()->slug);

        $calc = Livewire::test(RecipeCalculator::class)
            ->set('startType', 'start_from_zero')
            ->set('meatWeight', 500);

        $garlicRow = collect($calc->get('breakdown'))->firstWhere('material_id', $garlic->id);
        $this->assertNotNull($garlicRow);
        $this->assertSame('Bawang Lokal Super', $garlicRow['name']);
        $this->assertEquals(60.0, (float) $garlicRow['price_per_gram']);
    }

    public function test_admin_can_delete_any_material_and_syncs_unit_for_satuan_items(): void
    {
        // 1. Tambah bahan satuan baru dengan package_unit 'Ikat' tanpa mengisi unit -> unit otomatis sinkron menjadi 'Ikat'
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openAddModal')
            ->assertSee('Jadikan Bahan Inti')
            ->assertSee('@pointerdown="backdropPointerDown = ($event.target === $el)"', false)
            ->assertSee('if (backdropPointerDown) { $wire.closeModal(); }', false)
            ->set('name', 'Daun Seledri Segar')
            ->set('category', 'bumbu')
            ->set('selling_mode', 'satuan')
            ->set('package_unit', 'Ikat')
            ->set('package_weight', 50)
            ->set('package_price', 3000)
            ->call('save')
            ->assertHasNoErrors();

        $custom = Material::where('name', 'Daun Seledri Segar')->firstOrFail();
        $this->assertSame('Ikat', $custom->unit);

        // 2. Bahan non-inti bisa dihapus lewat deleteMaterial
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->assertSee('Hapus')
            ->call('deleteMaterial', $custom->id)
            ->assertSee('telah dihapus');

        $this->assertSoftDeleted('materials', ['id' => $custom->id]);

        // 3. Bahan berstatus Inti (termasuk daging/tepung) juga tetap memiliki opsi hapus (soft-delete menjaga laporan CSV historis)
        $beef = Material::where('slug', 'daging-sapi')->firstOrFail();
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('deleteMaterial', $beef->id)
            ->assertSee('telah dihapus');

        $this->assertSoftDeleted('materials', ['id' => $beef->id]);

        // Kalkulator tetap aman tanpa error 500 meski Daging Sapi dihapus admin
        Livewire::test(RecipeCalculator::class)
            ->assertSee('Stok Bahan Sedang Kosong');
    }

    public function test_material_cache_populates_and_auto_invalidates_on_admin_updates(): void
    {
        $cached = Material::cachedAll();
        $this->assertTrue(Cache::has(Material::CACHE_KEY));
        $beef = $cached->firstWhere('slug', 'daging-sapi');
        $this->assertNotNull($beef);

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $beef->id)
            ->set('price', 155)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(Cache::has(Material::CACHE_KEY));
        $refreshed = Material::cachedAll()->firstWhere('slug', 'daging-sapi');
        $this->assertEquals(155.0, (float) $refreshed->price);
    }

    public function test_admin_can_toggle_core_status_and_optional_core_note_for_any_material(): void
    {
        $sobaso = Material::where('slug', 'pengenyal-sobaso')->firstOrFail();
        $this->assertFalse($sobaso->isCoreMaterial());

        // 1. Admin mengaktifkan Pengenyal Sobaso sebagai Bahan Inti beserta penjelasan opsional
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $sobaso->id)
            ->set('is_core', true)
            ->set('core_dose_per_kg', '1')
            ->set('core_note', 'Pengenyal opsional • 1 sachet/kg daging')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Pengenyal opsional • 1 sachet/kg daging');

        $sobaso->refresh();
        $this->assertTrue($sobaso->isCoreSeasoningMaterial());
        $this->assertEquals(1.0, (float) $sobaso->core_dose_per_kg);
        $this->assertSame('Pengenyal opsional • 1 sachet/kg daging', $sobaso->core_note);

        // Pengenyal Sobaso kini otomatis masuk kalkulator
        $calc = Livewire::test(RecipeCalculator::class);
        $this->assertNotNull(collect($calc->get('breakdown'))->firstWhere('name', 'Pengenyal Sobaso'));

        // 2. Admin dapat melepas status Inti bahan apa saja lewat tombol toggleCoreStatus (termasuk daging/tepung — tidak permanen)
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('toggleCoreStatus', $sobaso->id)
            ->assertSee('Bahan Tambahan / Pelengkap Biasa');

        $this->assertFalse($sobaso->fresh()->isCoreMaterial());

        $beef = Material::where('slug', 'daging-sapi')->firstOrFail();
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('toggleCoreStatus', $beef->id)
            ->assertSee('Bahan Tambahan / Pelengkap Biasa');

        $this->assertFalse($beef->fresh()->isCoreMaterial());

        // Dan bisa diaktifkan kembali sebagai Inti + penjelasan opsional lewat modal Edit
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $beef->id)
            ->set('is_core', true)
            ->set('core_note', 'Daging sapi paha segar utama')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Daging sapi paha segar utama');

        $this->assertTrue($beef->fresh()->isCoreMaterial());
    }

    public function test_kemasan_requires_package_fields_decimal_zero_point_is_not_inflated_and_seeder_preserves_admin_prices(): void
    {
        // 1. Mode kemasan wajib mengisi package_weight & package_price agar tidak pernah ditagih seharga 1 gram
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openAddModal')
            ->set('name', 'Tepung Khusus Tanpa Kemasan')
            ->set('category', 'tepung')
            ->set('selling_mode', 'kemasan')
            ->set('price', 20)
            ->set('package_weight', null)
            ->set('package_price', null)
            ->call('save')
            ->assertHasErrors(['package_weight', 'package_price']);

        // Fallback effectivePackagePrice(500.0) juga tetap mengalikan berat fallback bila package_weight null di DB
        $fallbackMat = new Material(['selling_mode' => 'kemasan', 'unit' => 'gram', 'price' => 18.0]);
        $this->assertEquals(9000.0, $fallbackMat->effectivePackagePrice(500.0));

        // 2. Desimal 3 digit diawali nol ("0.500") tidak boleh terinflasi 1000x menjadi 500
        $merica = Material::where('slug', 'merica-bubuk-sachet')->firstOrFail();
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $merica->id)
            ->set('core_dose_per_kg', '0.500')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertEquals(0.5, (float) $merica->fresh()->core_dose_per_kg);

        // 3. Menjalankan ulang MaterialSeeder bersifat non-destruktif (harga & flag custom admin tetap terjaga)
        $beef = Material::where('slug', 'daging-sapi')->firstOrFail();
        $beef->update(['price' => 165.00, 'package_price' => 165000.00]);
        $this->seed(MaterialSeeder::class);
        $this->assertEquals(165.0, (float) $beef->fresh()->price);
        $this->assertEquals(165000.0, (float) $beef->fresh()->package_price);
    }

    public function test_editing_material_to_soft_deleted_name_succeeds_and_uniqueness_is_case_insensitive(): void
    {
        // BUG-01: Hapus bahan X (SoftDelete), lalu ubah nama bahan aktif Y menjadi nama bahan X -> tidak boleh crash SQLSTATE[23000]
        $seledri = Material::where('slug', 'daun-seledri')->firstOrFail();
        $seledriName = $seledri->name;
        $seledri->delete();
        $this->assertSoftDeleted('materials', ['id' => $seledri->id]);

        $sobaso = Material::where('slug', 'pengenyal-sobaso')->firstOrFail();

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $sobaso->id)
            ->set('name', $seledriName)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('berhasil diperbarui');

        $this->assertSame($seledriName, $sobaso->fresh()->name);

        // PBUG-03: Validasi unik baris aktif bersifat case-insensitive di SQLite maupun MySQL
        $kecap = Material::where('slug', 'kecap-manis')->firstOrFail();
        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openEditModal', $kecap->id)
            ->set('name', strtolower($seledriName))
            ->call('save')
            ->assertHasErrors(['name']);

        // PBUG-03: Menambah ulang nama bahan yang masih di arsip terhapus dengan huruf kapital berbeda tetap memulihkan baris lama
        $saos = Material::where('slug', 'saos-bakso')->firstOrFail();
        $saosId = $saos->id;
        $saos->delete();

        Livewire::actingAs($this->admin)
            ->test(ManageMaterials::class)
            ->call('openAddModal')
            ->set('name', strtolower($saos->name))
            ->set('category', 'tambahan')
            ->set('selling_mode', 'satuan')
            ->set('unit', 'Botol')
            ->set('package_unit', 'Botol')
            ->set('package_weight', 300)
            ->set('package_price', '10.000')
            ->set('price', '10.000')
            ->call('save')
            ->assertHasNoErrors();

        $restored = Material::findOrFail($saosId);
        $this->assertNull($restored->deleted_at);
        $this->assertSame(strtolower($saos->name), $restored->name);
    }
}
