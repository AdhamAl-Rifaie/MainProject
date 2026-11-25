import 'dart:math' as math;

import 'catalog_item.dart';

// The reference point and the sample pharmacies are all in El Mahalla El Kubra.
const _cityCenterLatitude = 30.970632;
const _cityCenterLongitude = 31.166902;

enum DemoPharmacy {
  masar('صيدلية مسار', 'شكري القوتلي', 30.9742, 31.1690),
  manara('صيدلية المنارة', 'منشية البكري', 30.9582, 31.1765),
  senabel('صيدلية السنابل', 'أبو شاهين', 30.9780, 31.1540),
  ward('صيدلية الورد', 'محب', 30.9700, 31.1605);

  const DemoPharmacy(this.label, this.area, this.latitude, this.longitude);

  final String label;
  final String area;
  final double latitude;
  final double longitude;

  String get photo => 'assets/images/pharmacies/$name.jpg';

  double get distanceKm {
    const earthRadiusKm = 6371;
    const degreesToRadians = math.pi / 180;
    final halfLatitude =
        (latitude - _cityCenterLatitude) * degreesToRadians / 2;
    final halfLongitude =
        (longitude - _cityCenterLongitude) * degreesToRadians / 2;
    final haversine =
        math.pow(math.sin(halfLatitude), 2) +
        math.cos(_cityCenterLatitude * degreesToRadians) *
            math.cos(latitude * degreesToRadians) *
            math.pow(math.sin(halfLongitude), 2);
    return 2 * earthRadiusKm * math.asin(math.sqrt(haversine));
  }

  String get locationLabel => '$area · ${distanceKm.toStringAsFixed(1)} كم';
}

class DemoListing {
  const DemoListing(this.item, this.pharmacy, this.price);

  final CatalogItem item;
  final DemoPharmacy pharmacy;
  final int price;
}

const _tablets = CatalogItem(
  'دواء تجريبي',
  'أقراص · ٥٠٠ مجم · عبوة ٢٤ قرص',
  'medicine',
);
const _syrup = CatalogItem(
  'شراب تجريبي',
  'شراب · ١٠٠ مجم / ٥ مل · عبوة ١٢٠ مل',
  'medicine',
);
const _vitamins = CatalogItem('فيتامين تجريبي', 'عبوة ٣٠ قطعة', 'supplement');
const _care = CatalogItem('منتج عناية تجريبي', 'عبوة ١٠٠ مل', 'cosmetic');
const _children = CatalogItem('منتج أطفال تجريبي', 'عبوة ٦٠ قطع', 'children');

const featuredDemoItems = [_tablets, _syrup, _vitamins];
const demoItems = [...featuredDemoItems, _care, _children];

const demoListings = [
  DemoListing(_tablets, DemoPharmacy.masar, 62),
  DemoListing(_tablets, DemoPharmacy.manara, 55),
  DemoListing(_tablets, DemoPharmacy.ward, 65),
  DemoListing(_syrup, DemoPharmacy.masar, 84),
  DemoListing(_syrup, DemoPharmacy.senabel, 74),
  DemoListing(_syrup, DemoPharmacy.ward, 79),
  DemoListing(_vitamins, DemoPharmacy.masar, 124),
  DemoListing(_vitamins, DemoPharmacy.manara, 115),
  DemoListing(_vitamins, DemoPharmacy.senabel, 109),
  DemoListing(_care, DemoPharmacy.masar, 85),
  DemoListing(_care, DemoPharmacy.senabel, 92),
  DemoListing(_children, DemoPharmacy.ward, 170),
  DemoListing(_children, DemoPharmacy.manara, 159),
];

List<DemoListing> demoOffersFor(CatalogItem item) =>
    demoListings.where((listing) => listing.item == item).toList()
      ..sort((first, second) => first.price.compareTo(second.price));

List<DemoListing> simulatedOffersFor(CatalogItem item) {
  final variant = '${item.name} ${item.subtitle}';
  // Keep the sample prices stable when reopening the same catalog variant.
  final price =
      40 +
      variant.codeUnits.fold<int>(0, (seed, unit) => (seed * 31 + unit) % 90);
  return [
    DemoListing(item, DemoPharmacy.manara, price),
    DemoListing(item, DemoPharmacy.masar, price + 7),
    DemoListing(item, DemoPharmacy.ward, price + 12),
  ];
}
