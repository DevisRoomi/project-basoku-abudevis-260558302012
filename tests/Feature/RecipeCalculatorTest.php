<?php

namespace Tests\Feature;

use App\Livewire\RecipeCalculator;
use App\Models\Material;
use App\Models\Order;
use App\Models\RecipeFormula;
use App\Models\SavedRecipe;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class RecipeCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(MaterialSeeder::class);
    }

    public function test_calculator_renders_initial_state_with_default_seimbang_one_kg_and_supports_simulation_kustom(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->assertSet('meatWeight', 1000)
            ->assertSet('preference', 'seimbang')
            ->assertSet('flourMode', 'blend')
            ->assertSet('flourType', 'tapioka')
            ->assertSet('secondaryFlourType', 'sagu')
            ->assertSet('flourBlendRatio', '1:1')
            ->assertSee('Hitung Berdasarkan Berat')
            ->assertSee('Sesuaikan Anggaran')
            ->assertSee('Mulai dari Nol')
            ->assertSee('Sapi')
            ->assertSee('1 kg')
            ->assertSee('Campur 2 Tepung')
            ->assertSee('Kustom Bebas')
            ->assertSee('Seimbang')
            ->assertSee('Pakai Jasa')
            ->assertSee('RESMI: Formula resep terverifikasi langsung oleh kios selepan BASOKU.')
            ->assertSee('Daging Sapi')
            ->assertSee('Tepung Tapioka')
            ->assertSee('Tepung Sagu')
            ->assertSee('Bawang Putih Kupas')
            ->assertSee('Bawang Merah Goreng')
            ->assertSee('Garam Kasar')
            ->assertSee('Micin Sasa (MSG)')
            ->assertSee('Penyedap Masako')
            ->assertSee('Merica Bubuk Sachet')
            ->assertSee('Telur Ayam')
            ->assertSee('Jasa Selepan Pasar')
            ->assertSee('Biaya Bahan Terpakai')
            ->assertSee('Uang Belanja Pasar')
            ->set('preference', 'kustom')
            ->assertSee('SIMULASI: Formula resep dan takaran kemasan sedang menunggu konfirmasi toko.');
    }

    public function test_scaling_meat_weight_updates_breakdown_and_totals(): void
    {
        // Default 1 kg Sapi Seimbang (1:1 campur Tapioka 500g + Sagu 500g + 7 bumbu skala 1.6x + Selepan)
        $component = Livewire::test(RecipeCalculator::class)
            ->assertSet('meatWeight', 1000)
            ->assertSet('totalProportionalCost', 192952.0)
            ->assertSet('totalMarketCost', 193500.0);

        // Ubah ke Enak 500g -> 86.460 prop / 100.500 pasar; lalu Enak 1 kg -> 168.420 prop / 180.000 pasar
        $component->set('preference', 'enak')
            ->set('meatWeight', 500)
            ->assertSet('totalProportionalCost', 86460.0)
            ->assertSet('totalMarketCost', 100500.0)
            ->set('meatWeight', 1000)
            ->assertSet('totalProportionalCost', 168420.0)
            ->assertSet('totalMarketCost', 180000.0);

        // Pastikan Bawang Merah Goreng 30g/kg tepat Rp 2.500 tunai los pasar
        $friedOnion = collect($component->get('breakdown'))->firstWhere('name', 'Bawang Merah Goreng');
        $this->assertNotNull($friedOnion);
        $this->assertEquals(30.0, (float) $friedOnion['weight']);
        $this->assertEquals(2500.0, (float) $friedOnion['market_cost']);
    }

    public function test_own_meat_does_not_charge_for_meat(): void
    {
        // Default 1 kg Seimbang tanpa biaya daging: 192.952 - 140.000 = 52.952
        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'own_meat')
            ->assertSet('totalProportionalCost', 52952.0)
            ->assertSee('Bawa Sendiri');
    }

    public function test_toggle_grinding_adjusts_totals(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->assertSet('useGrinding', true)
            ->assertSet('totalProportionalCost', 192952.0)
            ->toggle('useGrinding')
            ->assertSet('useGrinding', false)
            ->assertSet('totalProportionalCost', 177952.0);
    }

    public function test_budget_mode_displays_error_when_budget_is_insufficient(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->set('calculationMode', 'budget')
            ->set('budget', 50000)
            ->assertSet('budgetError', 'Anggaran Anda belum mencukupi. Minimal butuh Rp 101.500 untuk belanja kemasan pasar racikan standar 500 gram.')
            ->assertSee('Anggaran Belum Mencukupi')
            ->assertSee('Minimal butuh Rp 101.500 untuk belanja kemasan pasar racikan standar 500 gram.')
            ->assertSet('breakdown', [])
            ->assertSet('totalProportionalCost', 0.0);
    }

    public function test_budget_mode_calculates_meat_weight_when_budget_is_sufficient(): void
    {
        $component = Livewire::test(RecipeCalculator::class)
            ->set('calculationMode', 'budget')
            ->set('budget', 150000)
            ->assertSet('budgetError', null)
            ->assertDontSee('Anggaran Belum Mencukupi');

        $computedWeight = (int) $component->get('meatWeight');
        $this->assertGreaterThan(500, $computedWeight);
        $this->assertLessThanOrEqual(150000.0, (float) $component->get('totalMarketCost'));
    }

    public function test_own_meat_mode_forces_weight_input_and_hides_budget_mode(): void
    {
        $component = Livewire::test(RecipeCalculator::class)
            ->set('calculationMode', 'budget')
            ->set('budget', 50000)
            ->assertNotSet('budgetError', null)
            ->set('startType', 'own_meat')
            ->assertSet('calculationMode', 'weight')
            ->assertSet('budgetError', null)
            ->assertSee('Jenis Daging yang Anda Bawa')
            ->assertSee('Berat Daging yang Anda Bawa (Gram)')
            ->assertDontSee('Sesuaikan Anggaran')
            ->set('meatWeight', 1500)
            ->set('calculationMode', 'budget')
            ->assertSet('calculationMode', 'weight')
            ->assertSet('meatWeight', 1500);

        // Kembali ke Mulai dari Nol menampilkan tab Sesuaikan Anggaran kembali
        $component->set('startType', 'start_from_zero')
            ->assertSee('Sesuaikan Anggaran');
    }

    public function test_open_and_close_checkout_modal(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->assertSet('showCheckoutModal', false)
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', true)
            ->assertSee('Data Pengambilan')
            ->assertSee('Nama Lengkap')
            ->call('closeCheckout')
            ->assertSet('showCheckoutModal', false)
            ->assertDontSee('Data Pengambilan');
    }

    public function test_checkout_validation_requires_name_and_pickup_time(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->call('openCheckout')
            ->set('customerName', '')
            ->set('customerPhone', '')
            ->set('pickupTime', '')
            ->call('processCheckout')
            ->assertHasErrors(['customerName', 'customerPhone', 'pickupTime']);
    }

    public function test_process_checkout_saves_order_and_items_and_redirects_to_whatsapp(): void
    {
        $pickupDate = now()->addDays(2)->setTime(8, 0)->format('Y-m-d\TH:i');

        $test = Livewire::test(RecipeCalculator::class)
            ->set('startType', 'start_from_zero')
            ->set('meatType', 'sapi')
            ->set('meatWeight', 500)
            ->set('flourType', 'tapioka')
            ->set('preference', 'seimbang')
            ->set('useGrinding', true)
            ->call('openCheckout')
            ->set('customerName', 'Pak Sukadi')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout');

        // 1. Assert database record exists in orders table
        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Pak Sukadi',
            'customer_phone' => '081234567890',
            'start_type' => 'start_from_zero',
            'meat_weight' => 500.000,
            'preference' => 'seimbang',
            'grinding_fee' => 7500.00,
            // Daging 70rb + Tapioka 250g (1 pack 9rb) + Sagu 250g (1 pack 6rb) + 7 bumbu pasar (9rb) + Selepan 7,5rb = 101.500
            'total_price' => 101500.00,
            'status' => 'pending',
        ]);

        $order = Order::where('customer_name', 'Pak Sukadi')->first();
        $this->assertNotNull($order);

        // 2. Assert order items are saved in order_items table (termasuk kedua tepung campuran & bumbu satuan)
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Daging Sapi',
            'quantity' => 500.000,
            'unit_price' => 140.00,
            'subtotal' => 70000.00,
        ]);

        // Tapioka & Sagu (campur 1:1 pada seimbang 500g total -> 250g Tapioka [1 Pack 9rb] + 250g Sagu [1 Pack 6rb])
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Tepung Tapioka (pakai 250g)',
            'quantity' => 1.000,
            'unit' => 'Pack',
            'unit_price' => 9000.00,
            'subtotal' => 9000.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Tepung Sagu (pakai 250g)',
            'quantity' => 1.000,
            'unit' => 'Pack',
            'unit_price' => 6000.00,
            'subtotal' => 6000.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Telur Ayam',
            'quantity' => 1.000,
            'unit' => 'Butir',
            'unit_price' => 2500.00,
            'subtotal' => 2500.00,
        ]);

        // 3. Assert confirmation modal stays open with #BSK- order code, single Jasa Selepan WA URL, and track URL
        $expectedOrderCode = $order->orderCode();
        $test->assertSet('showCheckoutModal', true)
            ->assertSet('confirmedOrderCode', $expectedOrderCode)
            ->assertSee('Pesanan Berhasil Dicatat')
            ->assertSee($expectedOrderCode);

        $waUrl = (string) $test->get('confirmedWaUrl');
        $decodedWa = urldecode($waUrl);
        $this->assertStringContainsString('https://wa.me/6285122797969', $waUrl);
        $this->assertStringContainsString(urlencode('Pak Sukadi'), $waUrl);
        $this->assertStringContainsString(urlencode($expectedOrderCode), $waUrl);
        $this->assertStringContainsString('Campur Tapioka + Sagu (1:1)', $decodedWa);
        $this->assertSame(1, substr_count($decodedWa, 'Jasa Selepan'));

        $trackUrl = (string) $test->get('confirmedTrackUrl');
        $this->assertStringContainsString('/lacak-pesanan', $trackUrl);
        $this->assertStringContainsString(urlencode($expectedOrderCode), $trackUrl);

        // 4. Calling processCheckout again while confirmation is active must NOT create a duplicate order
        $test->call('processCheckout');
        $this->assertSame(1, Order::where('customer_name', 'Pak Sukadi')->count());
    }

    public function test_flour_packaging_market_rules(): void
    {
        // 1. Mode 1 Jenis Tepung: Daging 500g rasio enak (20%) -> tepung tapioka 100g (kemasan pack 500g) -> wajib beli 1 pack @500g
        $component = Livewire::test(RecipeCalculator::class)
            ->call('setFlourMode', 'single')
            ->set('preference', 'enak')
            ->set('meatWeight', 500);

        $breakdown = $component->get('breakdown');
        $tapioca = collect($breakdown)->firstWhere('name', 'Tepung Tapioka');
        $this->assertNotNull($tapioca);
        $this->assertEquals(100.0, $tapioca['weight']);
        $this->assertStringContainsString('Beli 1 Pack @500g', $tapioca['note']);
        $this->assertEquals(9000.0, $tapioca['market_cost']); // 1 pack * Rp 9.000

        // 2. Daging 3750g rasio 20% -> tepung tapioka 750g -> wajib beli 2 pack @500g = 1.000g
        $component->set('meatWeight', 3750);
        $breakdown = $component->get('breakdown');
        $tapioca = collect($breakdown)->firstWhere('name', 'Tepung Tapioka');
        $this->assertEquals(750.0, $tapioca['weight']);
        $this->assertStringContainsString('Beli 2 Pack @500g', $tapioca['note']);
        $this->assertEquals(18000.0, $tapioca['market_cost']); // 2 pack * Rp 9.000

        // 3. Varian ProBakso (kemasan pack 250g, Rp 10.000/pack) untuk 500g daging -> butuh 100g -> wajib beli 1 pack
        $component->set('meatWeight', 500)
            ->set('flourType', 'probakso');
        $breakdown = $component->get('breakdown');
        $probakso = collect($breakdown)->firstWhere('name', 'Tepung ProBakso');
        $this->assertNotNull($probakso);
        $this->assertEquals(100.0, $probakso['weight']);
        $this->assertStringContainsString('Beli 1 Pack @250g', $probakso['note']);
        $this->assertEquals(10000.0, $probakso['market_cost']); // 1 pack * Rp 10.000
    }

    public function test_checkout_ignores_tampered_client_price_and_recalculates_server_side(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->set('startType', 'start_from_zero')
            ->set('preference', 'seimbang')
            ->set('useGrinding', true)
            // Manipulasi nilai publik terkunci oleh attacker wajib ditolak langsung oleh Livewire
            ->set('totalProportionalCost', 100.0);
    }

    public function test_pickup_time_validation_rejects_past_time_and_outside_operating_hours(): void
    {
        // 1. Kurang dari 1 jam dari sekarang
        $tooSoon = now()->addMinutes(20)->format('Y-m-d\TH:i');

        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->call('openCheckout')
            ->set('customerName', 'Budi Santoso')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $tooSoon)
            ->call('processCheckout')
            ->assertHasErrors(['pickupTime']);

        // 2. Di luar jam operasional (kios tutup: misal pkl 16.00 WIB)
        $outsideHours = now()->addDays(1)->setTime(16, 0)->format('Y-m-d\TH:i');

        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->call('openCheckout')
            ->set('customerName', 'Budi Santoso')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $outsideHours)
            ->call('processCheckout')
            ->assertHasErrors(['pickupTime']);

        // 3. Valid: jam buka kios (pkl 08.00 WIB besok)
        $validPickup = now()->addDays(1)->setTime(8, 0)->format('Y-m-d\TH:i');

        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->call('openCheckout')
            ->set('customerName', 'Budi Santoso')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $validPickup)
            ->call('processCheckout')
            ->assertHasNoErrors();
    }

    public function test_calculator_loads_saved_recipe_from_query_parameter(): void
    {
        $user = User::factory()->create();
        $extraMat = Material::where('name', 'Telur Ayam')->first();
        $recipe = SavedRecipe::create([
            'user_id' => $user->id,
            'name' => 'Resep Bakso Ayam ProBakso Kustom',
            'meat_weight' => 1250,
            'start_type' => 'start_from_zero',
            'preference' => 'kustom',
            'recipe_details' => [
                ['name' => 'Daging Ayam', 'weight' => 1250, 'is_meat' => true],
                ['name' => 'Tepung ProBakso', 'weight' => 375],
                ['name' => 'Telur Ayam', 'material_id' => $extraMat->id, 'qty' => 2, 'weight' => 120, 'is_extra' => true],
            ],
            'estimated_total' => 150000,
        ]);

        Livewire::actingAs($user)
            ->withQueryParams(['recipe_id' => $recipe->id])
            ->test(RecipeCalculator::class)
            ->assertSet('meatWeight', 1250)
            ->assertSet('meatType', 'ayam')
            ->assertSet('flourType', 'probakso')
            ->assertSet('preference', 'kustom')
            ->assertSet('customFlourRatio', 30)
            ->assertSet('useGrinding', false)
            ->assertSet('extraItems.'.$extraMat->id, 2)
            ->assertSet('startType', 'start_from_zero');
    }

    public function test_calculator_blocks_loading_other_users_saved_recipe_idor(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $recipe = SavedRecipe::create([
            'user_id' => $owner->id,
            'name' => 'Resep Rahasia Pemilik',
            'meat_weight' => 2750,
            'start_type' => 'own_meat',
            'preference' => 'enak',
            'recipe_details' => [],
            'estimated_total' => 150000,
        ]);

        // Guest tidak boleh memuat resep milik pengguna lain
        Livewire::withQueryParams(['recipe_id' => $recipe->id])
            ->test(RecipeCalculator::class)
            ->assertSet('meatWeight', 1000)
            ->assertSet('preference', 'seimbang')
            ->assertSet('startType', 'start_from_zero');

        // User lain tidak boleh memuat resep milik $owner
        Livewire::actingAs($otherUser)
            ->withQueryParams(['recipe_id' => $recipe->id])
            ->test(RecipeCalculator::class)
            ->assertSet('meatWeight', 1000)
            ->assertSet('preference', 'seimbang')
            ->assertSet('startType', 'start_from_zero');
    }

    public function test_switching_from_ingredients_only_back_to_meat_mode_restores_valid_meat_weight(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'ingredients_only')
            ->assertSet('meatWeight', 0)
            ->assertSet('useGrinding', false)
            ->set('startType', 'start_from_zero')
            ->assertSet('meatWeight', 1000)
            ->assertSet('useGrinding', true);
    }

    public function test_calculator_blocks_checkout_when_selected_core_material_is_unavailable(): void
    {
        Material::where('name', 'Daging Sapi')->firstOrFail()->update(['is_available' => false]);
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'start_from_zero')
            ->set('meatType', 'sapi')
            ->assertSee('Stok Bahan Sedang Kosong')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', false)
            ->set('customerName', 'Pak Ahmad')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasErrors(['calculation']);

        $this->assertDatabaseMissing('orders', ['customer_name' => 'Pak Ahmad']);
    }

    public function test_extra_materials_do_not_leak_raw_blade_syntax(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->assertDontSee('{{ number_format', false)
            ->assertSee('@60g', false);
    }

    public function test_custom_flour_ratio_calculation(): void
    {
        // 1000g daging, rasio kustom 25% -> tepung 250g
        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 1000)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 25)
            ->assertSee('Kustom Bebas')
            ->assertSee('25% Tepung');
    }

    public function test_ingredients_only_mode_without_meat(): void
    {
        $tapioka = Material::where('name', 'Tepung Tapioka')->firstOrFail();
        $garlic = Material::where('name', 'Bawang Putih Kupas')->firstOrFail();

        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'ingredients_only')
            ->call('incrementExtra', $tapioka->id)
            ->call('incrementExtra', $tapioka->id)
            ->call('incrementExtra', $garlic->id)
            ->assertSet('meatWeight', 0)
            ->assertSet('useGrinding', false)
            ->assertSee('Beli Bahan Saja')
            ->assertSee('Tanpa Daging');
    }

    public function test_calculator_loads_transferred_materials_from_session(): void
    {
        $material = Material::where('name', 'Merica Bubuk Sachet')->first();
        session(['selected_materials' => [$material->id => 3]]);

        Livewire::test(RecipeCalculator::class)
            ->assertSet('extraItems.'.$material->id, 3)
            ->assertSee('Merica Bubuk Sachet')
            ->assertSee('Pelengkap Kios');
    }

    public function test_calculator_can_increment_and_decrement_extra_materials(): void
    {
        $material = Material::where('name', 'Telur Ayam')->first();

        Livewire::test(RecipeCalculator::class)
            ->call('incrementExtra', $material->id)
            ->assertSet('extraItems.'.$material->id, 1)
            ->assertSee('Telur Ayam')
            ->call('incrementExtra', $material->id)
            ->assertSet('extraItems.'.$material->id, 2)
            ->call('decrementExtra', $material->id)
            ->assertSet('extraItems.'.$material->id, 1)
            ->call('decrementExtra', $material->id)
            ->assertSet('extraItems', []);
    }

    public function test_ingredients_only_mode_does_not_force_flour_and_blocks_empty_checkout(): void
    {
        $egg = Material::where('name', 'Telur Ayam')->first();
        $pepper = Material::where('name', 'Merica Bubuk Sachet')->first();

        // 1. Pindah ke Beli Bahan Saja -> tepung tidak dipaksa (0 item) & checkout diblokir sampai pilih bahan
        $component = Livewire::test(RecipeCalculator::class)
            ->set('startType', 'ingredients_only')
            ->assertSet('breakdown', [])
            ->assertSet('totalMarketCost', 0.0)
            ->assertSee('Belum Ada Bahan Dipilih')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', false);

        // 2. Pilih hanya Telur Ayam & Merica Bubuk tanpa tepung -> breakdown hanya berisi 2 item tersebut
        $component->call('incrementExtra', $egg->id)
            ->call('incrementExtra', $pepper->id)
            ->assertSet('totalMarketCost', 3500.0)
            ->assertSee('Telur Ayam')
            ->assertSee('Merica Bubuk Sachet')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', true);

        $itemNames = collect($component->get('breakdown'))->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['Telur Ayam', 'Merica Bubuk Sachet'], $itemNames);
    }

    public function test_calculator_step_5_displays_live_ratios_from_admin_database(): void
    {
        RecipeFormula::updateOrCreate(
            ['code' => 'enak'],
            [
                'name' => 'Racikan Enak (Spesial Daging)',
                'meat_ratio' => 1.0,
                'flour_ratio' => 0.2,
                'spice_ratio' => 0.05,
                'is_simulation' => false,
                'description' => 'Rasio admin 5 banding 1.',
            ]
        );

        Livewire::test(RecipeCalculator::class)
            ->assertSee('20% Tepung')
            ->assertSee('Daging 5 : 1 Tepung')
            ->assertSee('1 kg daging + 200g tepung')
            ->assertSee('Rasio admin 5 banding 1.');
    }

    public function test_custom_flour_ratio_supports_up_to_450_percent_and_persists_in_wa_and_saved_recipe(): void
    {
        $user = User::factory()->create();
        $pickupDate = now()->addDays(2)->setTime(8, 0)->format('Y-m-d\TH:i');

        // 1. 1 kg daging + 350% tepung (cilok / bakso aci 1:3,5) -> total 3.500g (campur 1:1 = 1.750g Tapioka + 1.750g Sagu)
        $component = Livewire::actingAs($user)
            ->test(RecipeCalculator::class)
            ->set('meatWeight', 1000)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 350)
            ->assertSee('1 kg daging + 3,5 kg tepung')
            ->assertSee('Bakso Aci / Cilok Daging');

        $tapioka = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Tapioka');
        $sagu = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Sagu');
        $this->assertEquals(1750.0, (float) $tapioka['weight']);
        $this->assertEquals(36000.0, (float) $tapioka['market_cost']); // 4 pack @500g * Rp 9.000
        $this->assertEquals(1750.0, (float) $sagu['weight']);
        $this->assertEquals(42000.0, (float) $sagu['market_cost']); // 7 pack @250g * Rp 6.000

        // 2. Pastikan default nama simpan resep menyertakan angka % kustom
        $component->call('openSaveModal');
        $this->assertStringContainsString('Kustom 350%', (string) $component->get('recipeName'));
        $component->call('saveRecipe')->assertHasNoErrors();

        $saved = SavedRecipe::where('user_id', $user->id)->latest('id')->firstOrFail();

        // 3. Reload saved recipe -> rasio 350% dijumlahkan dari kedua tepung (1.750g + 1.750g = 3.500g -> 350%, bukan 175%!)
        Livewire::actingAs($user)
            ->withQueryParams(['recipe_id' => $saved->id])
            ->test(RecipeCalculator::class)
            ->assertSet('preference', 'kustom')
            ->assertSet('flourMode', 'blend')
            ->assertSet('customFlourRatio', 350);

        // 4. Pesan WA memuat rasio kustom aktual (Kustom (350% Tepung))
        $checkout = Livewire::actingAs($user)
            ->test(RecipeCalculator::class)
            ->set('meatWeight', 1000)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 350)
            ->call('openCheckout')
            ->set('customerName', 'Pedagang Cilok')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasNoErrors();

        $waUrl = (string) $checkout->get('confirmedWaUrl');
        $this->assertStringContainsString('Kustom (350% Tepung)', urldecode($waUrl));
    }

    public function test_curah_seasonings_round_cash_without_forcing_whole_packs_while_flour_stays_packaged(): void
    {
        $component = Livewire::test(RecipeCalculator::class)
            ->set('preference', 'enak')
            ->set('meatWeight', 500);

        $breakdown = collect($component->get('breakdown'));
        $tapioka = $breakdown->firstWhere('name', 'Tepung Tapioka');
        $sagu = $breakdown->firstWhere('name', 'Tepung Sagu');
        $garlic = $breakdown->firstWhere('name', 'Bawang Putih Kupas');
        $friedOnion = $breakdown->firstWhere('name', 'Bawang Merah Goreng');
        $salt = $breakdown->firstWhere('name', 'Garam Kasar');

        // Tepung campuran tetap wajib kemasan utuh (50g Tapioka -> 1 Pack @500g sisa 450g; 50g Sagu -> 1 Pack @250g sisa 200g)
        $this->assertSame(9000.0, (float) $tapioka['market_cost']);
        $this->assertSame(450, (int) $tapioka['excess_grams']);
        $this->assertSame(6000.0, (float) $sagu['market_cost']);
        $this->assertSame(200, (int) $sagu['excess_grams']);

        // Bawang Putih Kupas curah (15g @ Rp40 = Rp600 -> bulat tunai Rp 1.000, tanpa sisa pack)
        $this->assertSame(1000.0, (float) $garlic['market_cost']);
        $this->assertSame(0, (int) $garlic['excess_grams']);
        $this->assertSame('Timbang pas los', $garlic['package_info']);

        // Bawang Merah Goreng curah (15g @ Rp80 = Rp1.200 -> bulat tunai Rp 1.500, tanpa sisa pack)
        $this->assertSame(1500.0, (float) $friedOnion['market_cost']);
        $this->assertSame(0, (int) $friedOnion['excess_grams']);
        $this->assertSame('Timbang pas los', $friedOnion['package_info']);

        // Garam Kasar curah (10g @ Rp6 = Rp60 -> minimal tunai Rp 500, tanpa paksa 1kg)
        $this->assertSame(500.0, (float) $salt['market_cost']);
        $this->assertSame(0, (int) $salt['excess_grams']);
        $this->assertSame('Timbang pas los', $salt['package_info']);
    }

    public function test_clearing_numeric_inputs_to_empty_string_does_not_throw_error(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', '')
            ->assertHasNoErrors()
            ->assertSee('Sapi (500g)')
            ->assertDontSee('Sapi (0g)')
            ->assertSet('totalProportionalCost', 96476.0)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', '')
            ->assertHasNoErrors()
            ->assertSet('totalProportionalCost', 86460.0)
            ->set('calculationMode', 'budget')
            ->set('budget', '')
            ->assertHasNoErrors()
            ->assertSet('totalProportionalCost', 0.0)
            ->set('startType', 'ingredients_only')
            ->assertHasNoErrors()
            ->assertSet('totalMarketCost', 0.0);
    }

    public function test_budget_mode_handles_huge_budget_without_overflow(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'start_from_zero')
            ->set('useGrinding', false)
            ->set('calculationMode', 'budget')
            ->set('budget', '999999999999999')
            ->assertSet('budgetError', null)
            ->assertSet('meatWeight', 50000);
    }

    public function test_transferring_daging_from_catalog_maps_to_main_meat_without_double_charging(): void
    {
        $chicken = Material::where('name', 'Daging Ayam')->firstOrFail();
        $egg = Material::where('name', 'Telur Ayam')->firstOrFail();

        session(['selected_materials' => [
            $chicken->id => 2, // 2 x 1000g (kemasan 1kg) = 2000g daging ayam
            $egg->id => 1,
        ]]);

        $component = Livewire::test(RecipeCalculator::class)
            ->assertSet('meatType', 'ayam')
            ->assertSet('meatWeight', 2000)
            ->assertSet('extraItems', [$egg->id => 1]);

        $chickenRows = collect($component->get('breakdown'))->where('name', 'Daging Ayam');
        $this->assertCount(1, $chickenRows);
    }

    public function test_custom_mode_dynamically_scales_seasoning_with_flour_ratio(): void
    {
        // 20% tepung -> 5% bumbu (25g total untuk 500g daging: 15g bawang, 10g garam)
        $low = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 20);
        $lowGarlic = collect($low->get('breakdown'))->firstWhere('name', 'Bawang Putih Kupas');
        $this->assertEquals(15.0, (float) $lowGarlic['weight']);

        // 200% tepung -> 12% bumbu (60g total untuk 500g daging: 36g bawang, 24g garam)
        $mid = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 200);
        $midGarlic = collect($mid->get('breakdown'))->firstWhere('name', 'Bawang Putih Kupas');
        $this->assertEquals(36.0, (float) $midGarlic['weight']);

        // 350% tepung (cilok) -> 18% bumbu (90g total untuk 500g daging: 54g bawang, 36g garam)
        $high = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 350);
        $highGarlic = collect($high->get('breakdown'))->firstWhere('name', 'Bawang Putih Kupas');
        $this->assertEquals(54.0, (float) $highGarlic['weight']);
    }

    public function test_floating_point_pack_and_cash_rounding_does_not_overcharge(): void
    {
        // Mode 1 tepung: 12500g daging * 220% tepung = tepat 27500g = tepat 55 pack @500g (Rp 495.000, bukan 56 pack)
        $component = Livewire::test(RecipeCalculator::class)
            ->call('setFlourMode', 'single')
            ->set('meatWeight', 12500)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 220);

        $tapioka = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Tapioka');
        $this->assertEquals(27500.0, (float) $tapioka['weight']);
        $this->assertEquals(495000.0, (float) $tapioka['market_cost']);

        // 12500g daging * 5% bumbu * 40% garam = 250g * Rp 6 = tepat Rp 1.500 (bukan Rp 2.000)
        $saltComponent = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 12500)
            ->set('preference', 'kustom')
            ->set('customFlourRatio', 20);

        $salt = collect($saltComponent->get('breakdown'))->firstWhere('name', 'Garam Kasar');
        $this->assertEquals(1500.0, (float) $salt['market_cost']);
    }

    public function test_ingredients_only_checkout_persists_bahan_saja_and_accurate_pack_order_items(): void
    {
        $tapioka = Material::where('name', 'Tepung Tapioka')->firstOrFail();
        $egg = Material::where('name', 'Telur Ayam')->firstOrFail();
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'ingredients_only')
            ->call('incrementExtra', $tapioka->id)
            ->call('incrementExtra', $tapioka->id)
            ->call('incrementExtra', $egg->id)
            ->call('incrementExtra', $egg->id)
            ->call('incrementExtra', $egg->id)
            ->call('openCheckout')
            ->set('customerName', 'Ibu Warteg')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasNoErrors();

        $order = Order::where('customer_name', 'Ibu Warteg')->firstOrFail();
        $this->assertSame('bahan_saja', $order->preference);
        $this->assertEquals(25500.0, (float) $order->total_price);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Tepung Tapioka',
            'quantity' => 2.000,
            'unit_price' => 9000.00,
            'subtotal' => 18000.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Telur Ayam',
            'quantity' => 3.000,
            'unit_price' => 2500.00,
            'subtotal' => 7500.00,
        ]);
    }

    public function test_unavailable_seasoning_or_probakso_blocks_checkout_without_silent_fallback(): void
    {
        Material::where('name', 'Bawang Putih Kupas')->firstOrFail()->update(['is_available' => false]);

        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'start_from_zero')
            ->assertSee('Stok Bahan Sedang Kosong')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', false);

        Material::where('name', 'Bawang Putih Kupas')->firstOrFail()->update(['is_available' => true]);
        Material::where('name', 'Tepung ProBakso')->firstOrFail()->update(['is_available' => false]);

        $probaksoTest = Livewire::test(RecipeCalculator::class)
            ->set('flourType', 'probakso')
            ->assertSee('Stok Bahan Sedang Kosong')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', false);

        $names = collect($probaksoTest->get('breakdown'))->pluck('name')->all();
        $this->assertNotContains('Tepung Tapioka', $names);
    }

    public function test_malformed_pickup_time_fails_validation_cleanly_without_exception(): void
    {
        Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->call('openCheckout')
            ->set('customerName', 'Pelanggan Tes')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', 'bukan-tanggal-valid')
            ->call('processCheckout')
            ->assertHasErrors(['pickupTime']);
    }

    public function test_own_meat_checkout_stores_zero_unit_price_and_subtotal_for_customer_meat(): void
    {
        $validPickup = now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');

        Livewire::test(RecipeCalculator::class)
            ->set('startType', 'own_meat')
            ->set('meatType', 'sapi')
            ->set('meatWeight', 1000)
            ->set('preference', 'enak')
            ->call('openCheckout')
            ->set('customerName', 'Bu Dewi Own Meat')
            ->set('customerPhone', '081234567811')
            ->set('pickupTime', $validPickup)
            ->call('processCheckout')
            ->assertHasNoErrors();

        $order = Order::where('customer_name', 'Bu Dewi Own Meat')->firstOrFail();
        $this->assertSame('own_meat', $order->start_type);
        $this->assertTrue($order->isOwnMeat());

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Daging Sapi',
            'quantity' => 1000.000,
            'unit_price' => 0.00,
            'subtotal' => 0.00,
        ]);
    }

    public function test_checkout_accepts_and_normalizes_formatted_whatsapp_phone_numbers(): void
    {
        $validPickup = now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');

        $component = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->call('openCheckout')
            ->set('customerName', 'Pak Agus Format WA')
            ->set('customerPhone', '0812-3456 7890')
            ->set('pickupTime', $validPickup)
            ->call('processCheckout')
            ->assertHasNoErrors()
            ->assertSet('customerPhone', '081234567890')
            ->assertSet('showCheckoutModal', true);

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Pak Agus Format WA',
            'customer_phone' => '081234567890',
        ]);
        $this->assertStringContainsString('081234567890', urldecode((string) $component->get('confirmedWaUrl')));
    }

    public function test_transferring_only_non_meat_items_from_catalog_switches_to_ingredients_only_without_double_flour(): void
    {
        $tapioka = Material::where('name', 'Tepung Tapioka')->firstOrFail();
        $pepper = Material::where('name', 'Merica Bubuk Sachet')->firstOrFail();

        session(['selected_materials' => [
            $tapioka->id => 2,
            $pepper->id => 1,
        ]]);

        $component = Livewire::test(RecipeCalculator::class)
            ->assertSet('startType', 'ingredients_only')
            ->assertSet('meatWeight', 0)
            ->assertSet('useGrinding', false)
            ->assertSet('extraItems', [
                $tapioka->id => 2,
                $pepper->id => 1,
            ]);

        $breakdown = collect($component->get('breakdown'));
        $this->assertCount(1, $breakdown->where('name', 'Tepung Tapioka'));
        $this->assertCount(1, $breakdown->where('name', 'Merica Bubuk Sachet'));
        $this->assertCount(0, $breakdown->where('name', 'Daging Sapi'));
    }

    public function test_transferring_meat_and_flour_from_catalog_maps_primary_flour_without_duplication(): void
    {
        $chicken = Material::where('name', 'Daging Ayam')->firstOrFail();
        $probakso = Material::where('name', 'Tepung ProBakso')->firstOrFail();
        $egg = Material::where('name', 'Telur Ayam')->firstOrFail();

        session(['selected_materials' => [
            $chicken->id => 2,
            $probakso->id => 1,
            $egg->id => 1,
        ]]);

        $component = Livewire::test(RecipeCalculator::class)
            ->assertSet('startType', 'start_from_zero')
            ->assertSet('meatType', 'ayam')
            ->assertSet('meatWeight', 2000)
            ->assertSet('flourType', 'probakso')
            ->assertSet('extraItems', [$egg->id => 1]);

        $breakdown = collect($component->get('breakdown'));
        $this->assertCount(1, $breakdown->where('name', 'Tepung ProBakso'));
        $this->assertCount(0, $breakdown->where('name', 'Tepung Tapioka'));
    }

    public function test_manual_numeric_inputs_bind_on_blur_instead_of_live_debounce_to_prevent_mid_typing_overwrite(): void
    {
        $html = Livewire::test(RecipeCalculator::class)
            ->set('preference', 'kustom')
            ->html();

        $this->assertStringContainsString('wire:model.live.blur="meatWeight"', $html);
        $this->assertStringNotContainsString('wire:model.blur="meatWeight"', $html);
        $this->assertStringNotContainsString('wire:model.live.debounce.300ms="meatWeight"', $html);
        $this->assertStringContainsString('wire:model.live.blur="customFlourRatio"', $html);
        $this->assertStringNotContainsString('wire:model.blur="customFlourRatio"', $html);
        $this->assertStringNotContainsString('wire:model.live.debounce.200ms="customFlourRatio"', $html);
    }

    public function test_checkout_aborts_if_extra_item_becomes_unavailable_before_confirmation(): void
    {
        $egg = Material::where('name', 'Telur Ayam')->firstOrFail();
        $pickupDate = now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i');

        $component = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 500)
            ->call('incrementExtra', $egg->id)
            ->call('openCheckout');

        // Simulasikan bahan tambahan habis sebelum tombol konfirmasi ditekan
        $egg->update(['is_available' => false]);

        $component->set('customerName', 'Pak Hendro Anti Parsial')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasErrors(['calculation'])
            ->assertSee('Telur Ayam');

        $this->assertDatabaseMissing('orders', ['customer_name' => 'Pak Hendro Anti Parsial']);
    }

    public function test_transferring_two_meats_and_flour_packs_keeps_primary_meat_and_maps_flour_ratio(): void
    {
        $beef = Material::where('name', 'Daging Sapi')->firstOrFail();
        $chicken = Material::where('name', 'Daging Ayam')->firstOrFail();
        $tapioka = Material::where('name', 'Tepung Tapioka')->firstOrFail();

        session(['selected_materials' => [
            $beef->id => 1,    // 1.000g daging sapi (dipilih sebagai daging utama)
            $chicken->id => 1, // daging kedua berbeda jenis -> diabaikan dengan notifikasi
            $tapioka->id => 2, // 2 pack @500g = 1.000g tepung -> rasio kustom 100%
        ]]);

        Livewire::test(RecipeCalculator::class)
            ->assertSet('startType', 'start_from_zero')
            ->assertSet('meatType', 'sapi')
            ->assertSet('meatWeight', 1000)
            ->assertSet('flourType', 'tapioka')
            ->assertSet('preference', 'kustom')
            ->assertSet('customFlourRatio', 100)
            ->assertSee('Kalkulator hanya mendukung 1 jenis daging utama');
    }

    public function test_all_core_materials_including_meat_can_be_bought_as_extras_in_both_modes(): void
    {
        $chicken = Material::where('name', 'Daging Ayam')->firstOrFail();
        $egg = Material::where('name', 'Telur Ayam')->firstOrFail();
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        $component = Livewire::test(RecipeCalculator::class)
            ->set('startType', 'ingredients_only')
            ->assertSee('Pilih Bahan Kios Bebas (Semua Kategori)')
            ->call('incrementExtra', $chicken->id)
            ->call('incrementExtra', $egg->id)
            ->assertSet('totalMarketCost', 42500.0)
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', true)
            ->set('customerName', 'Ibu Daging Satuan')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasNoErrors();

        $order = Order::where('customer_name', 'Ibu Daging Satuan')->firstOrFail();
        $this->assertSame('ingredients_only', $order->start_type);
        $this->assertEquals(42500.0, (float) $order->total_price);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'material_id' => $chicken->id,
            'material_name' => 'Daging Ayam',
            'quantity' => 1.000,
            'unit' => 'Kg',
            'unit_price' => 40000.00,
            'subtotal' => 40000.00,
        ]);

        // Pada mode racikan (Step 8), semua barang inti (termasuk daging eceran, bumbu, telur, tepung) juga tetap bisa ditambah sebagai ekstra
        $extraInRecipe = Livewire::test(RecipeCalculator::class)
            ->assertSee('Daging Ayam')
            ->call('incrementExtra', $chicken->id)
            ->call('incrementExtra', $egg->id)
            ->assertSet('extraItems', [
                $chicken->id => 1,
                $egg->id => 1,
            ]);

        $extraChickenRow = collect($extraInRecipe->get('breakdown'))
            ->first(fn (array $row): bool => ($row['name'] ?? '') === 'Daging Ayam' && ! empty($row['is_extra']));
        $this->assertNotNull($extraChickenRow);
        $this->assertEquals(40000.0, (float) $extraChickenRow['market_cost']);
    }

    public function test_flour_blend_ratios_split_weights_accurately_and_auto_swap_identical_selection(): void
    {
        // 1 kg daging, Seimbang (100% = 1.000g tepung), default Tapioka + Sagu 1:1 -> 500g Tapioka (1 pack) + 500g Sagu (2 pack)
        $component = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 1000)
            ->set('preference', 'seimbang')
            ->assertSet('flourMode', 'blend')
            ->assertSet('flourBlendRatio', '1:1');

        $tapioka = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Tapioka');
        $sagu = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Sagu');
        $this->assertEquals(500.0, (float) $tapioka['weight']);
        $this->assertSame(1, (int) $tapioka['packs_needed']);
        $this->assertEquals(500.0, (float) $sagu['weight']);
        $this->assertSame(2, (int) $sagu['packs_needed']);

        // Ubah perbandingan ke 3:1 -> 750g Tapioka (2 pack) + 250g Sagu (1 pack pas!)
        $component->set('flourBlendRatio', '3:1');
        $tapioka = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Tapioka');
        $sagu = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Sagu');
        $this->assertEquals(750.0, (float) $tapioka['weight']);
        $this->assertSame(2, (int) $tapioka['packs_needed']);
        $this->assertEquals(250.0, (float) $sagu['weight']);
        $this->assertSame(1, (int) $sagu['packs_needed']);
        $this->assertSame(0, (int) $sagu['excess_grams']);

        // Ubah ke 2:1 pada 100g total -> 67g + 33g = tepat 100g (tanpa desimal aneh)
        $component->set('meatWeight', 500)
            ->set('preference', 'enak')
            ->set('flourBlendRatio', '2:1');
        $tapioka = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Tapioka');
        $sagu = collect($component->get('breakdown'))->firstWhere('name', 'Tepung Sagu');
        $this->assertEquals(67.0, (float) $tapioka['weight']);
        $this->assertEquals(33.0, (float) $sagu['weight']);

        // Memilih Tepung 1 sama dengan Tepung 2 otomatis swap agar tidak ada baris tepung ganda
        $component->set('flourType', 'sagu')
            ->assertSet('flourType', 'sagu')
            ->assertSet('secondaryFlourType', 'tapioka');

        $this->assertCount(1, collect($component->get('breakdown'))->where('name', 'Tepung Sagu'));
        $this->assertCount(1, collect($component->get('breakdown'))->where('name', 'Tepung Tapioka'));
    }

    public function test_skipping_core_spices_updates_totals_omits_order_items_and_adds_whatsapp_note(): void
    {
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        $component = Livewire::test(RecipeCalculator::class)
            ->set('meatWeight', 1000)
            ->set('preference', 'enak')
            ->assertSet('totalMarketCost', 180000.0);

        // Skip Micin (Rp 1.000) dan Telur Ayam (Rp 2.500) -> total pasar turun Rp 3.500 menjadi Rp 176.500
        $component->call('toggleCoreSpice', 'micin-sasa')
            ->call('toggleCoreSpice', 'telur-ayam')
            ->assertSet('totalMarketCost', 176500.0)
            ->assertSee('Catatan Racikan:')
            ->assertSee('Tanpa Micin Sasa (MSG), Telur Ayam');

        $breakdownNames = collect($component->get('breakdown'))->pluck('name')->all();
        $this->assertNotContains('Micin Sasa (MSG)', $breakdownNames);
        $this->assertNotContains('Telur Ayam', $breakdownNames);

        // Checkout: item yang di-skip tidak tersimpan di order_items dan WA memuat catatan eksplisit
        $component->call('openCheckout')
            ->set('customerName', 'Pak Warung Tanpa Micin')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasNoErrors();

        $order = Order::where('customer_name', 'Pak Warung Tanpa Micin')->firstOrFail();
        $this->assertEquals(176500.0, (float) $order->total_price);
        $this->assertDatabaseMissing('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Micin Sasa (MSG)',
        ]);
        $this->assertDatabaseMissing('order_items', [
            'order_id' => $order->id,
            'material_name' => 'Telur Ayam',
        ]);

        $decodedWa = urldecode((string) $component->get('confirmedWaUrl'));
        $this->assertStringContainsString('*Catatan Racikan:* Tanpa Micin Sasa (MSG), Telur Ayam', $decodedWa);

        // Aktifkan semua kembali memulihkan total Rp 180.000
        $component->call('closeCheckout')
            ->call('resetCoreSpices')
            ->assertSet('skippedCoreSpices', [])
            ->assertSet('totalMarketCost', 180000.0);
    }

    public function test_unavailable_core_spice_or_secondary_flour_can_be_resolved_by_skipping_or_switching_mode(): void
    {
        // 1. Jika Micin habis -> blokir checkout saat aktif, langsung lolos saat pembeli klik Skip Micin
        Material::where('slug', 'micin-sasa')->firstOrFail()->update(['is_available' => false]);

        $spiceTest = Livewire::test(RecipeCalculator::class)
            ->assertSee('Stok Bahan Sedang Kosong')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', false)
            ->call('toggleCoreSpice', 'micin-sasa')
            ->assertSet('availabilityError', null)
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', true);

        Material::where('slug', 'micin-sasa')->firstOrFail()->update(['is_available' => true]);

        // 2. Jika Tepung Sagu (tepung kedua) habis -> blokir saat mode blend, lolos saat beralih ke mode 1 jenis tepung
        Material::where('slug', 'tepung-sagu')->firstOrFail()->update(['is_available' => false]);

        Livewire::test(RecipeCalculator::class)
            ->assertSet('flourMode', 'blend')
            ->assertSee('Stok Bahan Sedang Kosong')
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', false)
            ->call('setFlourMode', 'single')
            ->assertSet('availabilityError', null)
            ->call('openCheckout')
            ->assertSet('showCheckoutModal', true);
    }

    public function test_saved_recipe_preserves_flour_blend_ratio_and_skipped_core_spices_on_reload(): void
    {
        $user = User::factory()->create();

        $component = Livewire::actingAs($user)
            ->test(RecipeCalculator::class)
            ->set('meatWeight', 1000)
            ->set('preference', 'seimbang')
            ->set('flourBlendRatio', '3:1')
            ->set('secondaryFlourType', 'probakso')
            ->call('toggleCoreSpice', 'micin-sasa')
            ->call('toggleCoreSpice', 'bawang-merah-goreng')
            ->call('openSaveModal')
            ->set('recipeName', 'Racikan Campur ProBakso Tanpa Micin')
            ->call('saveRecipe')
            ->assertHasNoErrors();

        $saved = SavedRecipe::where('user_id', $user->id)->latest('id')->firstOrFail();

        Livewire::actingAs($user)
            ->withQueryParams(['recipe_id' => $saved->id])
            ->test(RecipeCalculator::class)
            ->assertSet('flourMode', 'blend')
            ->assertSet('flourType', 'tapioka')
            ->assertSet('secondaryFlourType', 'probakso')
            ->assertSet('flourBlendRatio', '3:1')
            ->assertSet('skippedCoreSpices', ['micin-sasa', 'bawang-merah-goreng']);
    }

    public function test_follow_up_pelengkap_order_switches_to_serving_complements_and_calculates_accurate_total(): void
    {
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');
        $mie7k = Material::where('slug', 'mie-soun-putih-standar')->firstOrFail();
        $mie10k = Material::where('slug', 'mie-soun-putih-besar')->firstOrFail();
        $saos = Material::where('slug', 'saos-bakso')->firstOrFail();
        $kecap = Material::where('slug', 'kecap-manis')->firstOrFail();
        $seledri = Material::where('slug', 'daun-seledri')->firstOrFail();

        // Checkout pesanan racikan pertama lalu klik tombol Belanja Pelengkap Lagi
        $component = Livewire::test(RecipeCalculator::class)
            ->call('openCheckout')
            ->set('customerName', 'Bu Rini')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate)
            ->call('processCheckout')
            ->assertHasNoErrors()
            ->assertSee('Belanja Pelengkap Lagi')
            ->call('startFollowUpPelengkapOrder')
            ->assertSet('showCheckoutModal', false)
            ->assertSet('startType', 'ingredients_only')
            ->assertSet('looseCategoryFilter', 'pelengkap_kuah')
            ->assertSet('extraItems', []);

        // Beli 1 Mie 7k + 1 Mie 10k + 1 Saos 10k + 1 Kecap 12k + 2 Seledri @2.5k = Rp 44.000
        $component->call('incrementExtra', $mie7k->id)
            ->call('incrementExtra', $mie10k->id)
            ->call('incrementExtra', $saos->id)
            ->call('incrementExtra', $kecap->id)
            ->call('incrementExtra', $seledri->id)
            ->call('incrementExtra', $seledri->id)
            ->assertSet('totalMarketCost', 44000.0);
    }

    public function test_odd_weight_blend_has_no_phantom_pack_and_stays_monotonic(): void
    {
        // 5002g Enak (20%) campur 3:1 -> 1000g tepung bulat -> 750g Tapioka + 250g Sagu (tepat 1 Pack Sagu, bukan 2 Pack hantu!)
        $calc5002 = Livewire::test(RecipeCalculator::class)
            ->set('preference', 'enak')
            ->set('flourMode', 'blend')
            ->set('flourType', 'tapioka')
            ->set('secondaryFlourType', 'sagu')
            ->set('flourBlendRatio', '3:1')
            ->set('meatWeight', 5002);

        $saguRow = collect($calc5002->get('breakdown'))->firstWhere('flour_key', 'sagu');
        $this->assertNotNull($saguRow);
        $this->assertEquals(250.0, (float) $saguRow['weight']);
        $this->assertSame(1, (int) $saguRow['packs_needed']);

        $calc5004 = Livewire::test(RecipeCalculator::class)
            ->set('preference', 'enak')
            ->set('flourMode', 'blend')
            ->set('flourType', 'tapioka')
            ->set('secondaryFlourType', 'sagu')
            ->set('flourBlendRatio', '3:1')
            ->set('meatWeight', 5004);

        // Biaya 5004g tidak boleh lebih murah dari 5002g (monoton penuh untuk binary search Mode Anggaran)
        $this->assertGreaterThanOrEqual((float) $calc5002->get('totalMarketCost'), (float) $calc5004->get('totalMarketCost'));
    }

    public function test_checkout_requires_reconfirmation_when_admin_changes_price_mid_checkout(): void
    {
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');
        $beef = Material::where('slug', 'daging-sapi')->firstOrFail();

        $component = Livewire::test(RecipeCalculator::class)
            ->call('openCheckout')
            ->set('customerName', 'Pak Hendra')
            ->set('customerPhone', '081234567890')
            ->set('pickupTime', $pickupDate);

        $oldTotal = (float) $component->get('totalMarketCost');

        // Admin menaikkan harga Daging Sapi tepat saat modal checkout pembeli terbuka
        $beef->update(['price' => 180.00, 'package_price' => 180000.00]);

        // Klik simpan pertama harus menahan pesanan & memberi tahu total terbaru
        $component->call('processCheckout')
            ->assertHasErrors(['calculation'])
            ->assertSet('confirmedOrderCode', null);

        $this->assertGreaterThan($oldTotal, (float) $component->get('totalMarketCost'));
        $this->assertSame(0, Order::where('customer_name', 'Pak Hendra')->count());

        // Klik simpan kedua setelah melihat harga terbaru berhasil menyimpan dengan total segar
        $component->call('processCheckout')
            ->assertHasNoErrors();

        $this->assertSame(1, Order::where('customer_name', 'Pak Hendra')->count());
    }

    public function test_budget_mode_checkout_requires_reconfirmation_when_meat_weight_shrinks(): void
    {
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');
        $beef = Material::where('slug', 'daging-sapi')->firstOrFail();

        $component = Livewire::test(RecipeCalculator::class)
            ->set('calculationMode', 'budget')
            ->set('budget', 250000)
            ->call('openCheckout')
            ->set('customerName', 'Bu Ningsih Budget')
            ->set('customerPhone', '081234567891')
            ->set('pickupTime', $pickupDate);

        $quotedWeight = (int) $component->get('checkoutQuotedMeatWeight');
        $this->assertGreaterThan(500, $quotedWeight);

        // Admin menaikkan harga Daging Sapi saat modal terbuka -> dalam mode Anggaran berat daging menyusut
        $beef->update(['price' => 190.00, 'package_price' => 190000.00]);

        $component->call('processCheckout')
            ->assertHasErrors(['calculation'])
            ->assertSet('confirmedOrderCode', null);

        $newWeight = (int) $component->get('checkoutQuotedMeatWeight');
        $this->assertLessThan($quotedWeight, $newWeight);
        $this->assertSame(0, Order::where('customer_name', 'Bu Ningsih Budget')->count());

        // Klik simpan kedua setelah melihat berat daging terbaru berhasil menyimpan 1 pesanan
        $component->call('processCheckout')
            ->assertHasNoErrors();

        $order = Order::where('customer_name', 'Bu Ningsih Budget')->firstOrFail();
        $this->assertSame($newWeight, (int) $order->meat_weight);
    }

    public function test_checkout_idempotency_key_blocks_concurrent_lock_and_duplicate_retry(): void
    {
        $pickupDate = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        $component = Livewire::test(RecipeCalculator::class)
            ->call('openCheckout')
            ->set('customerName', 'Pak Dedi Idempoten')
            ->set('customerPhone', '081234567892')
            ->set('pickupTime', $pickupDate);

        $idempotencyKey = (string) $component->get('checkoutIdempotencyKey');
        $this->assertNotSame('', $idempotencyKey);

        // 1. Jika permintaan paralel sedang memegang lock untuk kunci yang sama, klik kedua ditahan (0 pesanan ganda)
        $activeLock = \Illuminate\Support\Facades\Cache::lock("basoku.checkout.lock.{$idempotencyKey}", 15);
        $this->assertTrue($activeLock->get());
        try {
            $component->call('processCheckout')
                ->assertHasErrors(['calculation'])
                ->assertSet('confirmedOrderCode', null);
            $this->assertSame(0, Order::where('customer_name', 'Pak Dedi Idempoten')->count());
        } finally {
            $activeLock->release();
        }

        // 2. Setelah lock bebas, simpan pertama berhasil membuat tepat 1 pesanan
        $component->call('processCheckout')
            ->assertHasNoErrors();
        $firstCode = (string) $component->get('confirmedOrderCode');
        $this->assertNotSame('', $firstCode);
        $this->assertSame(1, Order::where('customer_name', 'Pak Dedi Idempoten')->count());

        // 3. Simulasi retry jaringan dengan kunci idempotensi yang sudah selesai tetap mengembalikan kode yang sama (tetap 1 pesanan)
        $donePayload = \Illuminate\Support\Facades\Cache::get("basoku.checkout.done.{$idempotencyKey}");
        $this->assertIsArray($donePayload);
        $this->assertSame($firstCode, $donePayload['code'] ?? null);
    }
}
