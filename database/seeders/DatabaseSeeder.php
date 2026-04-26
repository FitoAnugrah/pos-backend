<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Notification;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Admin User ───────────────────────────────────────────────
        User::create([
            'name'     => "Admin POS A'i",
            'email'    => 'admin@pos.ai',
            'password' => Hash::make('password123'),
            'role'     => 'admin',
        ]);
        User::create([
            'name'     => 'Kasir 1',
            'email'    => 'kasir1@pos.ai',
            'password' => Hash::make('password123'),
            'role'     => 'kasir',
        ]);

        // ── 2. Store Settings ───────────────────────────────────────────
        $settings = [
            'nama_toko'    => "Vault POS A'i",
            'alamat_toko'  => 'Jl. Contoh No. 123, Jakarta Selatan',
            'telepon_toko' => '08123456789',
            'pajak_aktif'  => 'true',
            'nilai_pajak'  => '11',
            'pesan_struk'  => 'Terima kasih telah berbelanja di toko kami!',
            'scanner_mode' => 'camera',
        ];
        foreach ($settings as $key => $value) {
            StoreSetting::create(['key' => $key, 'value' => $value]);
        }

        // ── 3. Products (dari stokData.js) ──────────────────────────────
        $products = [
            [
                'name' => 'Beras Premium 5kg', 'sku' => 'BR-PRM-005',
                'category' => 'Sembako', 'stock' => 45, 'min_stock' => 10,
                'price' => 82500, 'capital_price' => 75000,
                'thumb' => 'rice', 'badge' => 'Premium Quality',
            ],
            [
                'name' => 'Coca-Cola 1.5L', 'sku' => 'CK-150-112',
                'category' => 'Minuman', 'stock' => 8, 'min_stock' => 12,
                'price' => 15000, 'capital_price' => 11500,
                'thumb' => 'drink', 'badge' => 'Best Seller',
            ],
            [
                'name' => 'Chitato Sapi Panggang', 'sku' => 'CT-SPG-032',
                'category' => 'Snack', 'stock' => 112, 'min_stock' => 20,
                'price' => 12500, 'capital_price' => 9000,
                'thumb' => 'chips', 'badge' => 'Ready Stock',
            ],
            [
                'name' => 'Yupi Gummy Bears', 'sku' => 'YP-GBR-118',
                'category' => 'Snack', 'stock' => 56, 'min_stock' => 14,
                'price' => 8000, 'capital_price' => 5500,
                'thumb' => 'candy', 'badge' => 'Kids Favorite',
            ],
            [
                'name' => 'Telur Ayam Negeri 1kg', 'sku' => 'TL-AYM-240',
                'category' => 'Sembako', 'stock' => 3, 'min_stock' => 8,
                'price' => 28500, 'capital_price' => 24000,
                'thumb' => 'rice', 'badge' => 'Fresh Daily',
            ],
            [
                'name' => 'Minyak Goreng 1L', 'sku' => 'MG-001-LTR',
                'category' => 'Sembako', 'stock' => 30, 'min_stock' => 10,
                'price' => 25000, 'capital_price' => 20000,
                'thumb' => 'rice', 'badge' => 'Tersedia',
            ],
            [
                'name' => 'Susu UHT Full Cream 1L', 'sku' => 'SK-UHT-001',
                'category' => 'Minuman', 'stock' => 24, 'min_stock' => 6,
                'price' => 18500, 'capital_price' => 14000,
                'thumb' => 'drink', 'badge' => 'Tersedia',
            ],
            [
                'name' => 'Teh Botol 450ml', 'sku' => 'TB-450-BTL',
                'category' => 'Minuman', 'stock' => 48, 'min_stock' => 12,
                'price' => 5000, 'capital_price' => 3500,
                'thumb' => 'drink', 'badge' => 'Tersedia',
            ],
            [
                'name' => 'Sabun Cuci Piring 800ml', 'sku' => 'SP-800-BTL',
                'category' => 'Kebutuhan Rumah', 'stock' => 15, 'min_stock' => 5,
                'price' => 22000, 'capital_price' => 17000,
                'thumb' => 'candy', 'badge' => 'Tersedia',
            ],
            [
                'name' => 'Kopi Sachet Arabica', 'sku' => 'KP-ARC-SCH',
                'category' => 'Minuman', 'stock' => 100, 'min_stock' => 20,
                'price' => 4000, 'capital_price' => 2800,
                'thumb' => 'drink', 'badge' => 'Tersedia',
            ],
        ];

        foreach ($products as $productData) {
            Product::create($productData);
        }

        // ── 4. Members (contoh awal) ─────────────────────────────────────
        $members = [
            [
                'member_id' => 'MBR-0001', 'name' => 'Andi Wijaya',
                'phone' => '081234567890', 'email' => 'andi@email.com',
                'level' => 'GOLD', 'points' => 2450, 'status' => 'Active Account',
                'joined_date' => '2024-01-15',
            ],
            [
                'member_id' => 'MBR-0002', 'name' => 'Siti Rahma',
                'phone' => '082345678901', 'email' => 'siti@email.com',
                'level' => 'SILVER', 'points' => 890, 'status' => 'Active Account',
                'joined_date' => '2024-03-22',
            ],
            [
                'member_id' => 'MBR-0003', 'name' => 'Budi Santoso',
                'phone' => '083456789012', 'email' => null,
                'level' => 'BRONZE', 'points' => 120, 'status' => 'Active Account',
                'joined_date' => '2024-06-10',
            ],
        ];

        foreach ($members as $memberData) {
            Member::create($memberData);
        }

        // ── 5. Notifications (contoh awal) ───────────────────────────────
        Notification::create([
            'title' => 'Stok Menipis: Coca-Cola 1.5L',
            'body'  => 'Stok Coca-Cola 1.5L tersisa 8 unit (min: 12 unit). Segera lakukan restock.',
            'type'  => 'warning',
        ]);
        Notification::create([
            'title' => 'Stok Menipis: Telur Ayam Negeri 1kg',
            'body'  => 'Stok Telur Ayam Negeri 1kg tersisa 3 unit (min: 8 unit). Segera lakukan restock.',
            'type'  => 'warning',
        ]);
        Notification::create([
            'title'   => 'Sistem POS berhasil diaktifkan',
            'body'    => "Selamat datang di POS A'i! Sistem telah siap digunakan.",
            'type'    => 'success',
            'is_read' => true,
        ]);
    }
}
