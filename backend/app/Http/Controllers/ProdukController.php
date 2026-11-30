<?php

namespace App\Http\Controllers;

use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ProdukController extends Controller
{
    /**
     * Helper untuk mendapatkan identitas pemanggil tanpa membocorkan data pribadi.
     */
    private function resolveActor(Request $request): string
    {
        return $request->user() ? ('user_id:' . $request->user()->id) : ('ip:' . $request->ip());
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $produks = Produk::all();

            return response()->json([
                'status'  => 'success',
                'message' => 'Daftar produk berhasil diambil',
                'data'    => $produks,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil daftar produk dari basis data', [
                'actor'      => $this->resolveActor($request),
                'action'     => 'index_produk',
                'error_type' => get_class($e),
                'reason'     => 'Koneksi ke server basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $actor = $this->resolveActor($request);

        // 1. Validasi Input
        $validator = Validator::make($request->all(), [
            'nama'          => 'required|string|max:255',
            'kategori'      => 'required|string|max:100',
            'harga'         => 'required|numeric|min:0',
            'stok'          => 'required|integer|min:0',
            'stok_minimum'  => 'nullable|integer|min:0',
            'deskripsi'     => 'nullable|string',
        ]);

        // LOG 2 (WARNING): Validasi Gagal
        if ($validator->fails()) {
            Log::warning('Validasi penambahan produk gagal', [
                'actor'          => $actor,
                'action'         => 'store_produk',
                'invalid_fields' => array_keys($validator->errors()->toArray()),
                'reason'         => 'Input dari klien tidak memenuhi aturan validasi yang ditetapkan',
            ]);

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // 2. Simpan ke Basis Data
        try {
            $produk = Produk::create(array_merge(
                $validator->validated(),
                ['stok_minimum' => $request->input('stok_minimum', 0)]
            ));

            // LOG 1 (INFO): Berhasil Menyimpan Data
            Log::info('Produk baru berhasil disimpan ke basis data', [
                'actor'       => $actor,
                'action'      => 'store_produk',
                'produk_id'   => $produk->id,
                'nama_produk' => $produk->nama,
                'kategori'    => $produk->kategori,
                'reason'      => 'Data produk baru berhasil divalidasi dan disimpan ke basis data',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil dibuat',
                'data'    => $produk,
            ], 201);
        } catch (\Throwable $e) {
            // LOG 3 (ERROR): Gagal Menghubungi Basis Data
            Log::error('Gagal menghubungi basis data saat menyimpan produk', [
                'actor'      => $actor,
                'action'     => 'store_produk',
                'error_type' => get_class($e),
                'reason'     => 'Koneksi ke basis data terputus atau query SQL gagal dieksekusi: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Produk $produk)
    {
        return response()->json([
            'status'  => 'success',
            'message' => 'Detail produk berhasil diambil',
            'data'    => $produk,
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Produk $produk)
    {
        $actor = $this->resolveActor($request);

        $validator = Validator::make($request->all(), [
            'nama'          => 'sometimes|required|string|max:255',
            'kategori'      => 'sometimes|required|string|max:100',
            'harga'         => 'sometimes|required|numeric|min:0',
            'stok'          => 'sometimes|required|integer|min:0',
            'stok_minimum'  => 'nullable|integer|min:0',
            'deskripsi'     => 'nullable|string',
        ]);

        if ($validator->fails()) {
            Log::warning('Validasi pembaruan produk gagal', [
                'actor'          => $actor,
                'action'         => 'update_produk',
                'produk_id'      => $produk->id,
                'invalid_fields' => array_keys($validator->errors()->toArray()),
                'reason'         => 'Input pembaruan tidak valid',
            ]);

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $produk->update(array_merge(
                $validator->validated(),
                $request->has('stok_minimum') ? ['stok_minimum' => $request->input('stok_minimum', 0)] : []
            ));

            Log::info('Produk berhasil diperbarui di basis data', [
                'actor'       => $actor,
                'action'      => 'update_produk',
                'produk_id'   => $produk->id,
                'nama_produk' => $produk->nama,
                'reason'      => 'Perubahan data produk berhasil disimpan ke basis data',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil diperbarui',
                'data'    => $produk->fresh(),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal memperbarui produk pada basis data', [
                'actor'      => $actor,
                'action'     => 'update_produk',
                'produk_id'  => $produk->id,
                'error_type' => get_class($e),
                'reason'     => 'Koneksi basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * GET /api/produk/stok-rendah
     * Mengembalikan produk yang stoknya <= stok_minimum.
     */
    public function stokRendah(Request $request)
    {
        try {
            $produks = Produk::whereColumn('stok', '<=', 'stok_minimum')->get();

            Log::info('Daftar produk dengan stok rendah berhasil diambil', [
                'actor'  => $this->resolveActor($request),
                'action' => 'stok_rendah_query',
                'total'  => $produks->count(),
                'reason' => 'Query stok_rendah berhasil dijalankan',
            ]);

            return response()->json([
                'status' => 'success',
                'data'   => $produks,
                'total'  => $produks->count(),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal mengambil daftar produk stok rendah', [
                'actor'      => $this->resolveActor($request),
                'action'     => 'stok_rendah_query',
                'error_type' => get_class($e),
                'reason'     => 'Koneksi basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Produk $produk)
    {
        $actor = $this->resolveActor($request);

        try {
            $produkId = $produk->id;
            $namaProduk = $produk->nama;
            $produk->delete();

            Log::info('Produk berhasil dihapus dari basis data', [
                'actor'       => $actor,
                'action'      => 'destroy_produk',
                'produk_id'   => $produkId,
                'nama_produk' => $namaProduk,
                'reason'      => 'Baris data produk berhasil dihapus dari basis data',
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil dihapus',
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Gagal menghapus produk dari basis data', [
                'actor'      => $actor,
                'action'     => 'destroy_produk',
                'produk_id'  => $produk->id,
                'error_type' => get_class($e),
                'reason'     => 'Koneksi basis data gagal: ' . $e->getMessage(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghubungi basis data',
            ], 500);
        }
    }
}
