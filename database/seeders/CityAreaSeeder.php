<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CityAreaSeeder extends Seeder
{
    public function run()
    {
        $areas = [
            // --- PROVINSI (38) ---
            'Aceh', 'Sumatera Utara', 'Sumatera Barat', 'Riau', 'Kepulauan Riau', 
            'Jambi', 'Sumatera Selatan', 'Kepulauan Bangka Belitung', 'Bengkulu', 'Lampung', 
            'DKI Jakarta', 'Jawa Barat', 'Banten', 'Jawa Tengah', 'DI Yogyakarta', 'Jawa Timur', 
            'Bali', 'Nusa Tenggara Barat', 'Nusa Tenggara Timur', 
            'Kalimantan Barat', 'Kalimantan Tengah', 'Kalimantan Selatan', 'Kalimantan Timur', 'Kalimantan Utara', 
            'Sulawesi Utara', 'Gorontalo', 'Sulawesi Tengah', 'Sulawesi Barat', 'Sulawesi Selatan', 'Sulawesi Tenggara', 
            'Maluku', 'Maluku Utara', 
            'Papua', 'Papua Barat', 'Papua Tengah', 'Papua Pegunungan', 'Papua Selatan', 'Papua Barat Daya',

            // --- KOTA/KABUPATEN UTAMA ---
            'Jakarta Pusat', 'Jakarta Utara', 'Jakarta Barat', 'Jakarta Selatan', 'Jakarta Timur',
            'Bogor', 'Depok', 'Tangerang', 'Tangerang Selatan', 'Bekasi',
            'Bandung', 'Cimahi', 'Cirebon', 'Sukabumi', 'Tasikmalaya',
            'Semarang', 'Surakarta (Solo)', 'Salatiga', 'Magelang', 'Pekalongan', 'Tegal',
            'Yogyakarta',
            'Surabaya', 'Malang', 'Kediri', 'Blitar', 'Madiun', 'Mojokerto', 'Pasuruan', 'Probolinggo', 'Batu',
            'Denpasar', 'Mataram', 'Bima', 'Kupang',
            'Banda Aceh', 'Lhokseumawe', 'Langsa', 'Medan', 'Binjai', 'Pematangsiantar',
            'Padang', 'Bukittinggi', 'Pekanbaru', 'Dumai', 'Jambi', 'Palembang', 'Lubuklinggau',
            'Bengkulu', 'Bandar Lampung', 'Metro', 'Pangkalpinang', 'Tanjungpinang', 'Batam',
            'Pontianak', 'Singkawang', 'Palangka Raya', 'Banjarmasin', 'Banjarbaru',
            'Balikpapan', 'Samarinda', 'Bontang', 'Tarakan',
            'Manado', 'Bitung', 'Palu', 'Makassar', 'Parepare', 'Palopo', 'Kendari', 'Baubau', 'Gorontalo',
            'Ambon', 'Ternate', 'Jayapura', 'Sorong',
        ];

        $now = now();
        foreach ($areas as $name) {
            DB::table('areas')->updateOrInsert(
                ['name' => $name],
                ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
