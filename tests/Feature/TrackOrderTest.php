<?php

namespace Tests\Feature;

use App\Livewire\Auth\Register;
use App\Livewire\RecipeCalculator;
use App\Livewire\TrackOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Database\Seeders\MaterialSeeder;
use Database\Seeders\RecipeFormulaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class TrackOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_render_public_order_tracking_page(): void
    {
        $response = $this->get('/lacak-pesanan');

        $response->assertStatus(200);
        $response->assertSeeLivewire(TrackOrder::class);
        $response->assertSee('Lacak Status Pesanan');
    }

    public function test_guest_can_track_order_with_matching_code_and_phone(): void
    {
        $order = Order::create([
            'customer_name' => 'Pak Slamet',
            'customer_phone' => '081234567890',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 1000,
            'preference' => 'seimbang',
            'grinding_fee' => 15000,
            'total_price' => 171000,
            'status' => 'processing',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'material_name' => 'Daging Sapi',
            'quantity' => 1000,
            'unit' => 'gram',
            'unit_price' => 140,
            'subtotal' => 140000,
        ]);

        $orderCode = $order->orderCode();

        // Mendukung format internasional 628... meski disimpan sebagai 08...
        Livewire::test(TrackOrder::class)
            ->set('orderCode', $orderCode)
            ->set('phoneNumber', '6281234567890')
            ->call('searchOrder')
            ->assertHasNoErrors()
            ->assertSet('trackedOrderId', $order->id)
            ->assertSee('Pak Slamet')
            ->assertSee('Sedang Digiling / Diproses')
            ->assertSee('Daging Sapi');
    }

    public function test_guest_cannot_track_order_with_mismatched_phone_number(): void
    {
        $order = Order::create([
            'customer_name' => 'Bu Ani Rahasia',
            'customer_phone' => '081234567890',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'enak',
            'grinding_fee' => 7500,
            'total_price' => 93500,
            'status' => 'pending',
        ]);

        Livewire::test(TrackOrder::class)
            ->set('orderCode', $order->orderCode())
            ->set('phoneNumber', '089999999999')
            ->call('searchOrder')
            ->assertSet('trackedOrderId', null)
            ->assertSee('Pesanan tidak ditemukan')
            ->assertDontSee('Bu Ani Rahasia');
    }

    public function test_tracked_order_id_is_locked_against_idor_tampering(): void
    {
        $order = Order::create([
            'customer_name' => 'Korban IDOR',
            'customer_phone' => '081234567890',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'enak',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'pending',
        ]);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(TrackOrder::class)
            ->set('trackedOrderId', $order->id);
    }

    public function test_array_code_query_parameter_does_not_crash_track_order_page(): void
    {
        $response = $this->get('/lacak-pesanan?code[]=123');

        $response->assertStatus(200);
        $response->assertSee('Lacak Status Pesanan');
    }

    public function test_track_order_displays_bawa_sendiri_for_own_meat_order(): void
    {
        $order = Order::create([
            'customer_name' => 'Pak Hendra Own Meat',
            'customer_phone' => '081234567899',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'own_meat',
            'meat_weight' => 1000,
            'preference' => 'seimbang',
            'grinding_fee' => 15000,
            'total_price' => 30000,
            'status' => 'pending',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'material_name' => 'Daging Sapi (Bawa Sendiri)',
            'quantity' => 1000,
            'unit' => 'gram',
            'unit_price' => 0,
            'subtotal' => 0,
        ]);

        Livewire::test(TrackOrder::class)
            ->set('orderCode', $order->orderCode())
            ->set('phoneNumber', '081234567899')
            ->call('searchOrder')
            ->assertSee('Daging Sapi (Bawa Sendiri)')
            ->assertSee('Bawa Sendiri');
    }

    public function test_guest_can_self_cancel_verified_pending_order_but_not_processing_order(): void
    {
        $pendingOrder = Order::create([
            'customer_name' => 'Tamu Batal Mandiri',
            'customer_phone' => '081234567801',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'pending',
        ]);

        $processingOrder = Order::create([
            'customer_name' => 'Tamu Sedang Giling',
            'customer_phone' => '081234567802',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'processing',
        ]);

        Livewire::test(TrackOrder::class)
            ->set('orderCode', $pendingOrder->orderCode())
            ->set('phoneNumber', '081234567801')
            ->call('searchOrder')
            ->assertSee('Batalkan Pesanan')
            ->call('cancelTrackedOrder')
            ->assertSee('berhasil dibatalkan')
            ->assertSee('Pesanan Dibatalkan');

        $this->assertSame('cancelled', $pendingOrder->fresh()->status);
        $this->assertSame('customer', $pendingOrder->fresh()->cancelled_by);
        $this->assertNotNull($pendingOrder->fresh()->cancelled_at);

        Livewire::test(TrackOrder::class)
            ->set('orderCode', $processingOrder->orderCode())
            ->set('phoneNumber', '081234567802')
            ->call('searchOrder')
            ->assertDontSee('Batalkan Pesanan')
            ->call('cancelTrackedOrder')
            ->assertSee('tidak dapat dibatalkan secara mandiri');

        $this->assertSame('processing', $processingOrder->fresh()->status);
    }

    public function test_sequential_id_lookup_is_blocked_for_tokenized_orders_but_preserved_for_legacy_orders(): void
    {
        $modernOrder = Order::create([
            'customer_name' => 'Pelanggan Token Modern',
            'customer_phone' => '081234567811',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'pending',
        ]);

        $sequentialModernCode = '#BSK-'.str_pad((string) $modernOrder->id, 5, '0', STR_PAD_LEFT);

        // Pesanan modern bertoken wajib menolak pencarian berdasarkan nomor ID sekuensial
        Livewire::test(TrackOrder::class)
            ->set('orderCode', $sequentialModernCode)
            ->set('phoneNumber', '081234567811')
            ->call('searchOrder')
            ->assertSet('trackedOrderId', null)
            ->assertDontSee('Pelanggan Token Modern');

        // Pesanan lama tanpa tracking_code tetap dapat dilacak lewat kode #BSK-0000X
        $legacyOrder = Order::create([
            'customer_name' => 'Pelanggan Legacy Lama',
            'customer_phone' => '081234567812',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'pending',
        ]);
        $legacyOrder->forceFill(['tracking_code' => null])->saveQuietly();

        Livewire::test(TrackOrder::class)
            ->set('orderCode', '#BSK-'.str_pad((string) $legacyOrder->id, 5, '0', STR_PAD_LEFT))
            ->set('phoneNumber', '081234567812')
            ->call('searchOrder')
            ->assertSet('trackedOrderId', $legacyOrder->id)
            ->assertSee('Pelanggan Legacy Lama');
    }

    public function test_guest_cannot_cancel_member_order_and_terminal_order_disables_polling(): void
    {
        $member = User::factory()->create(['role' => 'customer']);

        $memberOrder = Order::create([
            'user_id' => $member->id,
            'customer_name' => 'Anggota Terdaftar',
            'customer_phone' => '081234567822',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'pending',
        ]);

        $activeView = Livewire::test(TrackOrder::class)
            ->set('orderCode', $memberOrder->orderCode())
            ->set('phoneNumber', '081234567822')
            ->call('searchOrder')
            ->assertSet('trackedOrderId', $memberOrder->id)
            ->assertDontSee('Batalkan Pesanan');

        $this->assertStringContainsString('wire:poll.visible.15s', $activeView->html());

        $activeView->call('cancelTrackedOrder')
            ->assertSee('terhubung dengan akun pelanggan BASOKU');

        $this->assertSame('pending', $memberOrder->fresh()->status);

        $completedOrder = Order::create([
            'customer_name' => 'Tamu Sudah Selesai',
            'customer_phone' => '081234567823',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'completed',
        ]);

        $completedView = Livewire::test(TrackOrder::class)
            ->set('orderCode', $completedOrder->orderCode())
            ->set('phoneNumber', '081234567823')
            ->call('searchOrder')
            ->assertSet('trackedOrderId', $completedOrder->id);

        $this->assertStringNotContainsString('wire:poll.visible.15s', $completedView->html());
    }

    public function test_guest_checkout_auto_tracks_and_claims_order_on_register_within_same_session_only(): void
    {
        $this->seed(MaterialSeeder::class);
        $this->seed(RecipeFormulaSeeder::class);

        $pickup = now()->addDay()->setTime(8, 0)->format('Y-m-d\TH:i');

        $calc = Livewire::test(RecipeCalculator::class)
            ->call('openCheckout')
            ->set('customerName', 'Tamu Session Klaim')
            ->set('customerPhone', '081234567899')
            ->set('pickupTime', $pickup)
            ->call('processCheckout')
            ->assertHasNoErrors();

        $order = Order::where('customer_name', 'Tamu Session Klaim')->firstOrFail();
        $this->assertNull($order->user_id);

        // 1. Browser yang sama mengunjungi /lacak-pesanan?code=... langsung melihat progres pesanan tanpa mengetik ulang WA
        $this->get('/lacak-pesanan?code='.urlencode($order->orderCode()))
            ->assertStatus(200)
            ->assertSee('Tamu Session Klaim');

        // 2. Saat tamu mendaftar akun di browser yang sama, pesanan tamu otomatis tertaut ke akun barunya
        Livewire::test(Register::class)
            ->set('name', 'Tamu Jadi Member')
            ->set('email', 'tamu-klaim@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertHasNoErrors();

        $registered = User::where('email', 'tamu-klaim@example.com')->firstOrFail();
        $this->assertSame($registered->id, $order->fresh()->user_id);

        // 3. Browser/session lain tanpa session ID order tetap tidak bisa auto-track hanya dari query ?code=...
        session()->forget('recent_guest_order_ids');
        $otherOrder = Order::create([
            'customer_name' => 'Tamu Orang Lain',
            'customer_phone' => '081234567888',
            'pickup_at' => now()->addDay()->setTime(8, 0),
            'start_type' => 'start_from_zero',
            'meat_weight' => 500,
            'preference' => 'seimbang',
            'grinding_fee' => 7500,
            'total_price' => 88000,
            'status' => 'pending',
        ]);

        $this->get('/lacak-pesanan?code='.urlencode($otherOrder->orderCode()))
            ->assertStatus(200)
            ->assertDontSee('Tamu Orang Lain');
    }
}
