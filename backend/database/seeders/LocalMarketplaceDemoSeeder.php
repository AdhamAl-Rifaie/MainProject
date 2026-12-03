<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\CatalogProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\DosageForm;
use App\Domain\Listings\Models\PharmacyProduct;
use App\Domain\Orders\Actions\AdvancePickupOrder;
use App\Domain\Orders\Actions\CreatePickupOrder;
use App\Domain\Orders\Models\Order;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalMarketplaceDemoSeeder extends Seeder
{
    public const BRANCH_NAMES = [
        'delta' => 'صيدلية الدلتا التجريبية',
        'station' => 'صيدلية المحطة التجريبية',
        'palms' => 'صيدلية النخيل التجريبية',
        'safwa' => 'صيدلية الصفوة التجريبية',
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Shared demo credentials are only for local or test environments.');
        }

        DB::transaction(function (): void {
            $this->call(CatalogLookupSeeder::class);
            $users = $this->createAccounts();
            $pharmacies = $this->createPharmacies($users);
            $this->call(LocalPharmacyPhotosSeeder::class);
            $products = $this->createProducts();

            foreach ($pharmacies as $index => $pharmacy) {
                foreach ($products as $position => $product) {
                    if ($position > 2 && ($index + $position) % 4 === 0) {
                        continue;
                    }
                    $pharmacy->pharmacyProducts()->firstOrCreate(['catalog_product_id' => $product->id], [
                        'price' => 34.50 + ($position * 13) + (($index + $position) % 4 * 7.25),
                        'listing_status' => PharmacyProduct::ACTIVE,
                    ]);
                }
            }

            $this->createExamples($users, $pharmacies[0]);
        });
    }

    private function createAccounts(): array
    {
        $roles = [
            'admin' => User::ROLE_ADMIN,
            'developer' => User::ROLE_DEVELOPER,
            'owner' => User::ROLE_OWNER,
            'staff' => User::ROLE_STAFF,
            'customer' => User::ROLE_CUSTOMER,
        ];
        $users = [];
        foreach ($roles as $label => $role) {
            $name = 'Marketplace Demo '.ucfirst($label);
            $email = $label.'@email.com';
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'role' => $role, 'password' => 'newpassword123',
            ]);
            if ($user->name !== $name || $user->role !== $role) {
                throw new RuntimeException("Demo address $email is already assigned to an existing account.");
            }
            $users[$label] = $user;
        }

        return $users;
    }

    private function createPharmacies(array $users): array
    {
        $hours = collect(range(1, 7))->flatMap(fn ($day) => [
            ['weekday' => $day, 'opens_at' => '00:00', 'closes_at' => '12:00'],
            ['weekday' => $day, 'opens_at' => '12:00', 'closes_at' => '00:00'],
        ])->all();

        $pharmacies = [];
        foreach ([
            [self::BRANCH_NAMES['delta'], 'شكري القوتلي', 30.9742, 31.1690],
            [self::BRANCH_NAMES['station'], 'ميدان المحطة', 30.9708, 31.1675],
            [self::BRANCH_NAMES['palms'], 'أبو شاهين', 30.9780, 31.1540],
            [self::BRANCH_NAMES['safwa'], 'منشية البكري', 30.9582, 31.1765],
        ] as [$name, $address, $latitude, $longitude]) {
            $pharmacy = Pharmacy::firstOrNew(['name' => $name]);
            if (! $pharmacy->exists) {
                $pharmacy->forceFill([
                    'address' => $address, 'latitude' => $latitude, 'longitude' => $longitude,
                    'city' => 'المحلة الكبرى', 'governorate' => 'الغربية', 'status' => Pharmacy::ACTIVE,
                    'platform_verified_at' => now(), 'confirmed_at' => now(), 'confirmed_by' => $users['owner']->id,
                    'accepting_requests' => true, 'operating_hours' => $hours,
                ])->save();
                $pharmacy->decisions()->create(['actor_id' => $users['admin']->id, 'event' => 'verified', 'reason' => 'Synthetic local demo']);
            }
            $pharmacy->users()->syncWithoutDetaching([
                $users['admin']->id => ['role' => User::ROLE_ADMIN],
                $users['owner']->id => ['role' => User::ROLE_OWNER],
                $users['staff']->id => ['role' => User::ROLE_STAFF],
            ]);
            $pharmacies[] = $pharmacy;
        }

        return $pharmacies;
    }

    private function createProducts(): array
    {
        $tablet = DosageForm::where('name', 'Tablet')->value('id');
        $products = [];
        foreach ([
            ['باراسيتامول تجريبي ٥٠٠ مجم · ٢٤ قرص', CatalogProduct::MEDICINE, 'General medicines', 24, 'tablet'],
            ['باراسيتامول تجريبي ٥٠٠ مجم · ١٢ قرص', CatalogProduct::MEDICINE, 'General medicines', 12, 'tablet'],
            ['فيتامين سي تجريبي', CatalogProduct::SUPPLEMENT, 'General supplements', 30, 'tablet'],
            ['محلول ملحي تجريبي', CatalogProduct::MEDICINE, 'General medicines', 100, 'ml'],
            ['مرطب بشرة تجريبي', CatalogProduct::COSMETIC, 'Skin Care', 75, 'ml'],
            ['شامبو تجريبي', CatalogProduct::COSMETIC, 'Hair Care', 200, 'ml'],
        ] as [$name, $type, $category, $quantity, $unit]) {
            $product = CatalogProduct::firstOrNew(['name' => $name]);
            if (! $product->exists) {
                $product->forceFill([
                    'product_type' => $type,
                    'category_id' => Category::where('name', $category)->where('product_type', $type)->value('id'),
                    'dosage_form_id' => $unit === 'tablet' ? $tablet : null,
                    'strengths' => str_starts_with($name, 'باراسيتامول') ? [['ingredient' => 'Paracetamol', 'value' => 500, 'unit' => 'mg']] : null,
                    'package_quantity' => $quantity, 'package_unit' => $unit,
                    'manufacturer' => 'شركة تجريبية', 'description' => 'بيانات عينة لاختبار التطبيق.',
                    'status' => CatalogProduct::PUBLISHED, 'first_published_at' => now(),
                ])->save();
            }
            $products[] = $product;
        }

        return $products;
    }

    private function createExamples(array $users, Pharmacy $pharmacy): void
    {
        $listing = $pharmacy->pharmacyProducts()->firstOrFail();
        foreach ([
            '0a000000-0000-4000-8000-000000000001' => [],
            '0a000000-0000-4000-8000-000000000002' => ['accepted', 'preparing', 'ready_for_pickup'],
        ] as $key => $statuses) {
            if (Order::where('customer_id', $users['customer']->id)->where('checkout_key', $key)->exists()) {
                continue;
            }
            $order = app(CreatePickupOrder::class)->create($users['customer'], $pharmacy->id, $key, [[
                'listing_id' => $listing->id, 'quantity' => 1,
                'unit_price_minor' => (int) str_replace('.', '', $listing->price),
            ]]);
            foreach ($statuses as $status) {
                app(AdvancePickupOrder::class)->forPharmacy($users['owner'], (string) $pharmacy->id, $order->id, $status);
            }
        }
    }
}
