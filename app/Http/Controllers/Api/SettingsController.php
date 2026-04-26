<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    // GET /api/settings
    public function index()
    {
        $defaults = [
            'nama_toko'    => "Vault POS A'i",
            'alamat_toko'  => 'Jl. Contoh No. 123',
            'telepon_toko' => '08123456789',
            'pajak_aktif'  => 'true',
            'nilai_pajak'  => '11',
            'pesan_struk'  => 'Terima kasih telah berbelanja di toko kami!',
            'scanner_mode' => 'camera',
        ];

        $saved = StoreSetting::getAllAsArray();
        $merged = array_merge($defaults, $saved);

        // Cast types
        $merged['pajak_aktif'] = filter_var($merged['pajak_aktif'], FILTER_VALIDATE_BOOLEAN);
        $merged['nilai_pajak'] = (int) $merged['nilai_pajak'];

        return response()->json($merged);
    }

    // PUT /api/settings
    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_toko'    => 'sometimes|string|max:100',
            'alamat_toko'  => 'sometimes|string|max:255',
            'telepon_toko' => 'sometimes|string|max:20',
            'pajak_aktif'  => 'sometimes|boolean',
            'nilai_pajak'  => 'sometimes|integer|min:0|max:100',
            'pesan_struk'  => 'sometimes|string|max:255',
            'scanner_mode' => 'sometimes|in:camera,usb',
        ]);

        foreach ($validated as $key => $value) {
            StoreSetting::set($key, $value);
        }

        return response()->json(['message' => 'Pengaturan berhasil disimpan.']);
    }
}
