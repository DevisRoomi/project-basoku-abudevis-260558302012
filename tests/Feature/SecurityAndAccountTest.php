<?php

namespace Tests\Feature;

use App\Livewire\Account\ManageAccount;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Models\User;
use App\Support\CheckoutHelper;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityAndAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_responses_include_production_security_headers(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('Strict-Transport-Security');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', $csp);

        $httpsResponse = $this->get('https://basoku.test/masuk');

        $httpsResponse->assertStatus(200)
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_custom_error_pages_render_basoku_branding_without_framework_defaults(): void
    {
        $response = $this->get('/halaman-tidak-ditemukan-basoku-test');

        $response->assertStatus(404)
            ->assertSee('Kode 404')
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('BASOKU');

        foreach (['403', '404', '419', '500'] as $code) {
            $rendered = view("errors.{$code}")->render();
            $this->assertStringContainsString("Kode {$code}", $rendered);
            $this->assertStringContainsString('BASOKU', $rendered);
        }
    }

    public function test_guest_can_request_password_reset_link_without_email_enumeration(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'pelanggan@example.com',
        ]);

        $this->get('/lupa-kata-sandi')
            ->assertStatus(200)
            ->assertSeeLivewire(ForgotPassword::class);

        $existing = Livewire::test(ForgotPassword::class)
            ->set('email', '  PELANGGAN@Example.com ')
            ->call('sendResetLink')
            ->assertHasNoErrors();

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $unknown = Livewire::test(ForgotPassword::class)
            ->set('email', 'tidak-terdaftar@example.com')
            ->call('sendResetLink')
            ->assertHasNoErrors();

        $this->assertNotEmpty($existing->get('statusMessage'));
        $this->assertSame($existing->get('statusMessage'), $unknown->get('statusMessage'));
    }

    public function test_guest_can_reset_password_with_valid_token_and_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => Hash::make('sandiLama123'),
        ]);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertStatus(200)
            ->assertSeeLivewire(ResetPassword::class);

        Livewire::test(ResetPassword::class, ['token' => 'token-palsu-tidak-valid'])
            ->set('email', 'reset@example.com')
            ->set('password', 'sandiBaru123')
            ->set('password_confirmation', 'sandiBaru123')
            ->call('resetPassword')
            ->assertHasErrors(['email']);

        $this->assertTrue(Hash::check('sandiLama123', (string) $user->fresh()->password));

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'reset@example.com')
            ->set('password', 'sandiBaru123')
            ->set('password_confirmation', 'sandiBaru123')
            ->call('resetPassword')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('sandiBaru123', (string) $user->fresh()->password));
        $this->assertFalse(Hash::check('sandiLama123', (string) $user->fresh()->password));
    }

    public function test_authenticated_customer_and_admin_can_update_profile_and_password_safely(): void
    {
        $this->get('/pengaturan-akun')->assertRedirect('/masuk');

        $customer = User::factory()->create([
            'name' => 'Pelanggan Lama',
            'email' => 'lama@example.com',
            'password' => Hash::make('rahasia123'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get('/pengaturan-akun')
            ->assertStatus(200)
            ->assertSeeLivewire(ManageAccount::class)
            ->assertSee('Pengaturan Akun');

        // Ubah nama saja tanpa ubah email tidak meminta kata sandi saat ini
        Livewire::actingAs($customer)
            ->test(ManageAccount::class)
            ->set('name', '  Pelanggan Nama Saja  ')
            ->call('updateProfile')
            ->assertHasNoErrors();

        $this->assertSame('Pelanggan Nama Saja', $customer->fresh()->name);

        // Ubah email tanpa kata sandi saat ini wajib ditolak
        Livewire::actingAs($customer)
            ->test(ManageAccount::class)
            ->set('name', '  Pelanggan Baru  ')
            ->set('email', '  BARU@Example.COM ')
            ->call('updateProfile')
            ->assertHasErrors(['profile_current_password']);

        $this->assertSame('lama@example.com', $customer->fresh()->email);

        // Ubah email dengan kata sandi saat ini yang valid berhasil
        Livewire::actingAs($customer)
            ->test(ManageAccount::class)
            ->set('name', '  Pelanggan Baru  ')
            ->set('email', '  BARU@Example.COM ')
            ->set('profile_current_password', 'rahasia123')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertSee('berhasil diperbarui');

        $customer->refresh();
        $this->assertSame('Pelanggan Baru', $customer->name);
        $this->assertSame('baru@example.com', $customer->email);
        $this->assertSame('customer', $customer->role);

        Livewire::actingAs($customer)
            ->test(ManageAccount::class)
            ->set('current_password', 'salah-total')
            ->set('password', 'sandiBaru999')
            ->set('password_confirmation', 'sandiBaru999')
            ->call('updatePassword')
            ->assertHasErrors(['current_password']);

        Livewire::actingAs($customer)
            ->test(ManageAccount::class)
            ->set('current_password', 'rahasia123')
            ->set('password', 'sandiBaru999')
            ->set('password_confirmation', 'sandiBaru999')
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertSee('Kata sandi Anda berhasil diubah.');

        $this->assertTrue(Hash::check('sandiBaru999', (string) $customer->fresh()->password));

        $admin = User::factory()->create([
            'name' => 'Admin Kios',
            'email' => 'admin-settings@basoku.com',
            'password' => Hash::make('adminLama123'),
        ]);
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)
            ->get('/pengaturan-akun')
            ->assertStatus(200)
            ->assertSee('Pengaturan Akun &amp; Ganti Kata Sandi', false);

        Livewire::actingAs($admin)
            ->test(ManageAccount::class)
            ->set('current_password', 'adminLama123')
            ->set('password', 'adminBaru999')
            ->set('password_confirmation', 'adminBaru999')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('adminBaru999', (string) $admin->fresh()->password));
    }

    public function test_auth_and_account_forms_render_password_visibility_toggle_and_throttle_failed_password_changes(): void
    {
        $this->get('/masuk')
            ->assertStatus(200)
            ->assertSee('Tampilkan kata sandi');

        $this->get('/daftar')
            ->assertStatus(200)
            ->assertSee('Tampilkan kata sandi');

        $customer = User::factory()->create([
            'password' => Hash::make('rahasia123'),
            'role' => 'customer',
        ]);

        $this->actingAs($customer)
            ->get('/pengaturan-akun')
            ->assertStatus(200)
            ->assertSee('Tampilkan kata sandi');

        // Percobaan current_password salah 10x wajib memicu throttle pada percobaan ke-11
        $component = Livewire::actingAs($customer)->test(ManageAccount::class);
        for ($i = 0; $i < 10; $i++) {
            $component->set('current_password', 'salah-terus')
                ->set('password', 'sandiBaru999')
                ->set('password_confirmation', 'sandiBaru999')
                ->call('updatePassword')
                ->assertHasErrors(['current_password']);
        }

        $component->set('current_password', 'rahasia123')
            ->set('password', 'sandiBaru999')
            ->set('password_confirmation', 'sandiBaru999')
            ->call('updatePassword')
            ->assertSee('Terlalu banyak percobaan ubah sandi');
    }

    public function test_password_change_and_reset_revoke_other_database_sessions(): void
    {
        config()->set('session.driver', 'database');

        $user = User::factory()->create([
            'email' => 'sesi@example.com',
            'password' => Hash::make('sandiAwal123'),
            'role' => 'customer',
        ]);

        DB::table('sessions')->insert([
            'id' => 'other-device-session-1',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.5',
            'user_agent' => 'OtherDevice/1.0',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        Livewire::actingAs($user)
            ->test(ManageAccount::class)
            ->set('current_password', 'sandiAwal123')
            ->set('password', 'sandiBaru456')
            ->set('password_confirmation', 'sandiBaru456')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-1']);

        DB::table('sessions')->insert([
            'id' => 'other-device-session-2',
            'user_id' => $user->id,
            'ip_address' => '10.0.0.6',
            'user_agent' => 'OtherDevice/2.0',
            'payload' => 'payload',
            'last_activity' => time(),
        ]);

        $token = Password::broker()->createToken($user);

        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'sesi@example.com')
            ->set('password', 'sandiReset789')
            ->set('password_confirmation', 'sandiReset789')
            ->call('resetPassword')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-2']);
    }

    public function test_register_rate_limiter_triggers_on_repeated_failed_validations_and_forgot_password_hides_throttle(): void
    {
        Notification::fake();

        $existing = User::factory()->create([
            'email' => 'sudah-ada@example.com',
        ]);

        RateLimiter::clear('register|127.0.0.1');

        // 5 percobaan gagal validasi (email duplikat) wajib tetap menghitung rate limiter
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Register::class)
                ->set('name', 'Pendaftar Uji')
                ->set('email', $existing->email)
                ->set('password', 'password123')
                ->set('password_confirmation', 'password123')
                ->call('register')
                ->assertHasErrors(['email']);
        }

        Livewire::test(Register::class)
            ->set('name', 'Pendaftar Baru')
            ->set('email', 'pendaftar-baru@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->call('register')
            ->assertSee('Terlalu banyak pendaftaran dari perangkat ini');

        // ForgotPassword tidak boleh membocorkan RESET_THROTTLED yang membedakan akun terdaftar vs tidak terdaftar
        RateLimiter::clear('forgot-password|127.0.0.1');

        $first = Livewire::test(ForgotPassword::class)
            ->set('email', $existing->email)
            ->call('sendResetLink')
            ->assertHasNoErrors();

        $second = Livewire::test(ForgotPassword::class)
            ->set('email', $existing->email)
            ->call('sendResetLink')
            ->assertHasNoErrors();

        $this->assertNotEmpty($first->get('statusMessage'));
        $this->assertSame($first->get('statusMessage'), $second->get('statusMessage'));
    }

    public function test_password_max_72_kiosk_wa_canonicalization_and_get_only_301_redirects(): void
    {
        // 1. Validasi password diseragamkan maks 72 byte (batas internal Bcrypt) di ManageAccount & ResetPassword
        $user = User::factory()->create([
            'email' => 'bcrypt@example.com',
            'password' => Hash::make('sandiAwal123'),
            'role' => 'customer',
        ]);

        $tooLongPassword = str_repeat('a', 73);
        Livewire::actingAs($user)
            ->test(ManageAccount::class)
            ->set('current_password', 'sandiAwal123')
            ->set('password', $tooLongPassword)
            ->set('password_confirmation', $tooLongPassword)
            ->call('updatePassword')
            ->assertHasErrors(['password']);

        $token = Password::broker()->createToken($user);
        Livewire::test(ResetPassword::class, ['token' => $token])
            ->set('email', 'bcrypt@example.com')
            ->set('password', $tooLongPassword)
            ->set('password_confirmation', $tooLongPassword)
            ->call('resetPassword')
            ->assertHasErrors(['password']);

        // 2. PBUG-01: Nomor WA lokal ('0851-...') di config otomatis ternormalisasi ke 62... pada CheckoutHelper
        config()->set('services.kiosk.wa_number', '0851-2279-7969');
        $this->assertSame('6285122797969', CheckoutHelper::kioskWhatsAppDigits());

        config()->set('services.kiosk.wa_number', '+62 812 9999 8888');
        $this->assertSame('6281299998888', CheckoutHelper::kioskWhatsAppDigits());

        // 3. Alias redirect bersifat permanen 301 dan GET-only (POST ditolak 405)
        $this->app['auth']->guard()->logout();
        $this->get('/katalog')->assertStatus(301)->assertRedirect('/daftar-harga');
        $this->get('/login')->assertStatus(301)->assertRedirect('/masuk');
        $this->post('/katalog')->assertStatus(405);
    }
}
