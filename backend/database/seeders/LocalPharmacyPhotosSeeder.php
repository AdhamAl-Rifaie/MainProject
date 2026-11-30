<?php

namespace Database\Seeders;

use App\Models\Pharmacy;
use Illuminate\Database\Seeder;

class LocalPharmacyPhotosSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo pharmacy photos are only seeded locally.');
        }

        foreach ([
            'صيدلية الدلتا التجريبية' => 'delta.jpg',
            'صيدلية المحطة التجريبية' => 'station.jpg',
            'صيدلية النخيل التجريبية' => 'palms.jpg',
            'صيدلية الصفوة التجريبية' => 'safwa.jpg',
        ] as $pharmacy => $photo) {
            Pharmacy::where('name', $pharmacy)->whereNull('photo_path')
                ->update(['photo_path' => 'images/pharmacies/'.$photo]);
        }
    }
}
