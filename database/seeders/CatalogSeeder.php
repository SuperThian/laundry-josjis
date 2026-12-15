<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceVariant;
use App\Models\SpeedOption;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Master layanan awal Laundry Josjis. Idempoten: aman dijalankan ulang (tidak menimpa harga yang sudah diubah). */
class CatalogSeeder extends Seeder
{
    private const STEP_NAMES = [
        'inspect' => 'Inspeksi & Pretreat', 'wash' => 'Cuci', 'special_wash' => 'Cuci Khusus', 'dry' => 'Kering',
        'iron' => 'Setrika', 'finish' => 'Finishing', 'fold' => 'Lipat', 'qc' => 'Quality Control', 'packing' => 'Packing',
    ];

    public function run(): void
    {
        $kiloan = ServiceCategory::firstOrCreate(['slug' => 'laundry-kiloan'], [
            'name' => 'Laundry Kiloan', 'sort_order' => 1,
            'description' => 'Cucian harian per kilogram dengan pilihan kecepatan. Minimum pembayaran 5 kg per layanan.',
        ]);
        $premium = ServiceCategory::firstOrCreate(['slug' => 'premium-garment-care'], [
            'name' => 'Premium Garment Care', 'sort_order' => 2,
            'description' => 'Perawatan satuan untuk pakaian formal dan premium. Dihitung per pcs, tanpa minimum berat.',
        ]);

        $speeds = [
            ['regular', 'Reguler 3 Hari', 'calendar', 72, 'Selesai dalam 3 hari', 1],
            ['express', 'Express 24 Jam', 'calendar', 24, 'Selesai dalam 24 jam', 2],
            ['kilat', 'Kilat 6 Jam', 'same_day', 6, 'Selesai 6 jam, hari yang sama', 3],
            ['super_kilat', 'Super Kilat 3 Jam', 'same_day', 3, 'Selesai 3 jam, hari yang sama', 4],
        ];
        $sp = [];
        foreach ($speeds as [$code, $name, $kind, $h, $desc, $o]) {
            $sp[$code] = SpeedOption::firstOrCreate(['code' => $code], [
                'name' => $name, 'kind' => $kind, 'duration_hours' => $h, 'description' => $desc, 'sort_order' => $o,
            ]);
        }

        // [slug-nama, nama, deskripsi, work_type, harga [reg, express, kilat, super], langkah]
        $kg = [
            ['Cuci saja', 'Dicuci bersih tanpa pengeringan, cocok bila Anda ingin menjemur sendiri.', 'wash', [4000, 6000, 8000, 10000], ['wash', 'qc', 'packing']],
            ['Kering saja', 'Pengeringan mesin untuk cucian yang sudah dicuci.', 'dry', [4000, 5000, 7000, 9000], ['dry', 'qc', 'packing']],
            ['Cuci kering', 'Cuci dan kering mesin, dikemas rapi tanpa dilipat.', 'wash_dry', [5000, 8000, 12000, 15000], ['wash', 'dry', 'qc', 'packing']],
            ['Cuci kering lipat', 'Cuci, kering, lalu dilipat rapi.', 'wash_dry_fold', [6000, 9000, 14000, 18000], ['wash', 'dry', 'fold', 'qc', 'packing']],
            ['Cuci kering setrika', 'Paket lengkap: cuci, kering, setrika, dan lipat.', 'wash_dry_iron', [8000, 12000, 16000, 22000], ['wash', 'dry', 'iron', 'fold', 'qc', 'packing']],
            ['Setrika saja', 'Setrika dan lipat untuk pakaian yang sudah bersih.', 'iron', [5000, 8000, 10000, 14000], ['iron', 'fold', 'qc', 'packing']],
        ];
        $order = 0;
        foreach ($kg as [$name, $desc, $type, $prices, $steps]) {
            $svc = Service::firstOrCreate(['slug' => Str::slug($name)], [
                'service_category_id' => $kiloan->id, 'name' => $name, 'description' => $desc, 'work_type' => $type,
                'price_unit' => 'kg', 'min_qty' => 5, 'rounding_step' => 0, 'sort_order' => ++$order,
            ]);
            foreach (array_keys($sp) as $i => $code) {
                ServiceVariant::firstOrCreate(['service_id' => $svc->id, 'speed_option_id' => $sp[$code]->id], [
                    'price' => $prices[$i], 'is_default' => $code === 'regular',
                ]);
            }
            $this->steps($svc, $steps);
        }

        $pcs = [
            ['Jas', 45000], ['Blazer', 35000], ['Tuxedo', 65000], ['Dress', 35000], ['Long dress', 50000],
            ['Evening gown', 75000], ['Kebaya', 50000], ['Kebaya bordir/payet', 75000], ['Batik premium', 30000],
            ['Cheongsam', 55000], ['Pakaian sutra', 50000],
        ];
        $order = 0;
        foreach ($pcs as [$name, $price]) {
            $svc = Service::firstOrCreate(['slug' => Str::slug($name)], [
                'service_category_id' => $premium->id, 'name' => $name, 'work_type' => 'garment_care',
                'description' => 'Perawatan khusus '.Str::lower($name).' dengan pengerjaan hati-hati.',
                'price_unit' => 'pcs', 'min_qty' => null, 'rounding_step' => 0, 'sort_order' => ++$order,
            ]);
            // Hanya paket reguler yang aktif secara default; kombinasi lain dapat ditambahkan lewat Paket & Durasi.
            ServiceVariant::firstOrCreate(['service_id' => $svc->id, 'speed_option_id' => $sp['regular']->id], ['price' => $price, 'is_default' => true]);
            $this->steps($svc, ['inspect', 'special_wash', 'finish', 'qc', 'packing']);
        }

        $this->addons();
    }

    private function steps(Service $svc, array $codes): void
    {
        if ($svc->steps()->exists()) {
            return;
        }
        foreach ($codes as $i => $code) {
            $svc->steps()->create(['code' => $code, 'name' => self::STEP_NAMES[$code], 'sort_order' => $i + 1]);
        }
    }

    private function addons(): void
    {
        $defs = [
            // code, nama, unit, harga, group, deskripsi
            ['pewangi-reguler', 'Pewangi reguler', 'order', 0, 'scent', 'Pewangi standar, gratis'],
            ['tanpa-pewangi', 'Tanpa pewangi', 'order', 0, 'scent', 'Cocok untuk kulit sensitif'],
            ['pewangi-premium', 'Pewangi premium', 'order', 5000, 'scent', 'Aroma tahan lebih lama'],
            ['cuci-terpisah', 'Cuci terpisah', 'order', 10000, null, 'Cucian dicuci terpisah dari pelanggan lain'],
            ['deterjen-bayi', 'Deterjen khusus bayi', 'kg', 3000, null, 'Lembut untuk pakaian bayi'],
            ['treatment-noda', 'Treatment noda', 'pcs', 10000, null, 'Penanganan noda membandel per pcs'],
            ['setrika-uap', 'Setrika uap', 'kg', 3000, null, 'Hasil setrika lebih halus'],
            ['packing-premium', 'Packing premium', 'order', 5000, null, 'Kemasan premium siap hadiah'],
            ['hanger', 'Hanger', 'pcs', 2000, null, 'Dikembalikan dengan hanger'],
        ];
        $add = [];
        foreach ($defs as $i => [$code, $name, $unit, $price, $group, $desc]) {
            $add[$code] = Addon::firstOrCreate(['code' => $code], [
                'name' => $name, 'unit' => $unit, 'price' => $price, 'group' => $group, 'description' => $desc, 'sort_order' => $i + 1,
            ]);
        }

        $svc = fn (string $slug) => Service::where('slug', $slug)->first();
        $wash = ['cuci-saja', 'cuci-kering', 'cuci-kering-lipat', 'cuci-kering-setrika'];
        $iron = ['cuci-kering-setrika', 'setrika-saja'];
        $kiloan = array_merge($wash, ['kering-saja', 'setrika-saja']);
        $premium = Service::whereHas('category', fn ($q) => $q->where('slug', 'premium-garment-care'))->pluck('slug')->all();

        $map = [
            'pewangi-reguler' => $kiloan, 'tanpa-pewangi' => $kiloan, 'pewangi-premium' => $kiloan,
            'cuci-terpisah' => $wash, 'deterjen-bayi' => $wash,
            'treatment-noda' => array_merge($wash, $premium),
            'setrika-uap' => $iron,
            'packing-premium' => array_merge($kiloan, $premium),
            'hanger' => array_merge($iron, $premium),
        ];
        foreach ($map as $code => $slugs) {
            foreach ($slugs as $slug) {
                if ($s = $svc($slug)) {
                    $s->addons()->syncWithoutDetaching([$add[$code]->id]);
                }
            }
        }
    }
}
