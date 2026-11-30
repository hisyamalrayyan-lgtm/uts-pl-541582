<?php

namespace Tests\Feature;

use App\Models\Produk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tes untuk fitur stok_minimum (Langkah 3 plan.md).
 * File ini di-commit SEBELUM implementasi — semua tes di sini harus MERAH
 * saat pertama kali dijalankan, lalu HIJAU setelah commit implementasi.
 */
class StokMinimumTest extends TestCase
{
    use RefreshDatabase;

    private function authenticateUser(): User
    {
        $user = User::create([
            'name'     => 'Hisyam Tester',
            'email'    => 'tester_' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
        ]);
        Sanctum::actingAs($user);
        return $user;
    }

    /**
     * [AC-1] stok_minimum tersimpan dengan benar saat membuat produk baru.
     */
    public function test_create_produk_stores_stok_minimum(): void
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/produk', [
            'nama'          => 'Beras Premium',
            'kategori'      => 'Bahan Pokok',
            'harga'         => 70000,
            'stok'          => 100,
            'stok_minimum'  => 20,
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.stok_minimum', 20);
        $this->assertDatabaseHas('produks', [
            'nama'         => 'Beras Premium',
            'stok_minimum' => 20,
        ]);
    }

    /**
     * [AC-1] stok_minimum default ke 0 jika tidak disertakan.
     */
    public function test_stok_minimum_defaults_to_zero_when_omitted(): void
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/produk', [
            'nama'      => 'Gula Pasir',
            'kategori'  => 'Bahan Pokok',
            'harga'     => 15000,
            'stok'      => 50,
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('data.stok_minimum', 0);
    }

    /**
     * [AC-3] stok_minimum negatif ditolak dengan 422.
     */
    public function test_stok_minimum_negative_returns_422(): void
    {
        $this->authenticateUser();

        $response = $this->postJson('/api/produk', [
            'nama'         => 'Minyak Goreng',
            'kategori'     => 'Bahan Pokok',
            'harga'        => 25000,
            'stok'         => 10,
            'stok_minimum' => -1,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['stok_minimum']);
    }

    /**
     * [AC-2] GET /api/produk/stok-rendah mengembalikan produk dengan stok <= stok_minimum.
     */
    public function test_stok_rendah_endpoint_returns_low_stock_products(): void
    {
        $this->authenticateUser();

        // Produk dengan stok rendah (stok 5, minimum 10) → harus muncul
        Produk::create([
            'nama'         => 'Tepung Terigu',
            'kategori'     => 'Bahan Pokok',
            'harga'        => 12000,
            'stok'         => 5,
            'stok_minimum' => 10,
        ]);

        // Produk dengan stok cukup (stok 20, minimum 10) → tidak muncul
        Produk::create([
            'nama'         => 'Kopi Arabika',
            'kategori'     => 'Minuman',
            'harga'        => 80000,
            'stok'         => 20,
            'stok_minimum' => 10,
        ]);

        $response = $this->getJson('/api/produk/stok-rendah');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.nama', 'Tepung Terigu');
        $response->assertJsonPath('total', 1);
    }

    /**
     * [AC-2] Produk dengan stok_minimum = 0 dan stok = 0 ikut muncul di stok-rendah.
     */
    public function test_product_with_zero_stok_and_zero_minimum_appears_in_stok_rendah(): void
    {
        $this->authenticateUser();

        Produk::create([
            'nama'         => 'Produk Habis',
            'kategori'     => 'Umum',
            'harga'        => 5000,
            'stok'         => 0,
            'stok_minimum' => 0,
        ]);

        $response = $this->getJson('/api/produk/stok-rendah');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    /**
     * [AC-4] Setelah stok diperbarui di atas stok_minimum, produk hilang dari stok-rendah.
     */
    public function test_product_disappears_from_stok_rendah_after_restock(): void
    {
        $this->authenticateUser();

        $produk = Produk::create([
            'nama'         => 'Mie Instan',
            'kategori'     => 'Makanan',
            'harga'        => 3500,
            'stok'         => 5,
            'stok_minimum' => 10,
        ]);

        // Sebelum restock — harus muncul
        $before = $this->getJson('/api/produk/stok-rendah');
        $before->assertStatus(200);
        $before->assertJsonCount(1, 'data');

        // Restock
        $this->putJson('/api/produk/' . $produk->id, [
            'nama'         => 'Mie Instan',
            'kategori'     => 'Makanan',
            'harga'        => 3500,
            'stok'         => 15,
            'stok_minimum' => 10,
        ])->assertStatus(200);

        // Setelah restock — harus hilang
        $after = $this->getJson('/api/produk/stok-rendah');
        $after->assertStatus(200);
        $after->assertJsonCount(0, 'data');
    }
}
