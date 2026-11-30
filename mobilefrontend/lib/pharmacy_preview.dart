import 'dart:ui' show PointerDeviceKind;

import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';
import 'shop_demo.dart' show egp;

class PharmacyPreview extends StatelessWidget {
  const PharmacyPreview({
    super.key,
    required this.onPharmacy,
    required this.onProduct,
  });

  final ValueChanged<DemoPharmacy> onPharmacy;
  final ValueChanged<CatalogItem> onProduct;

  @override
  Widget build(BuildContext context) {
    final pharmacies = DemoPharmacy.values.toList()
      ..sort((first, second) => first.distanceKm.compareTo(second.distanceKm));
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text('أقرب الصيدليات في المحلة الكبرى', style: subheading),
        const Text('بيانات تجريبية · المسافة من وسط المحلة', style: bodyMuted),
        const SizedBox(height: 8),
        CardRail(
          children: [
            for (final pharmacy in pharmacies)
              SizedBox(
                width: 204,
                child: Panel(
                  padding: EdgeInsets.zero,
                  child: InkWell(
                    onTap: () => onPharmacy(pharmacy),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        _PharmacyPhoto(pharmacy: pharmacy),
                        Padding(
                          padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(pharmacy.label, style: subheading),
                              Text(pharmacy.locationLabel, style: bodyMuted),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
          ],
        ),
        const SizedBox(height: 16),
        const Text('قارن أسعار الأدوية', style: subheading),
        const SizedBox(height: 8),
        CardRail(
          children: [
            for (final item in featuredDemoItems)
              _MedicineCard(item: item, onTap: () => onProduct(item)),
          ],
        ),
      ],
    );
  }
}

class CardRail extends StatelessWidget {
  const CardRail({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    final scrollBehavior = ScrollConfiguration.of(context);
    return ScrollConfiguration(
      behavior: scrollBehavior.copyWith(
        dragDevices: {...scrollBehavior.dragDevices, PointerDeviceKind.mouse},
      ),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            spacing: 10,
            children: children,
          ),
        ),
      ),
    );
  }
}

class _MedicineCard extends StatelessWidget {
  const _MedicineCard({required this.item, required this.onTap});

  final CatalogItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final offers = demoOffersFor(item);
    return SizedBox(
      width: 204,
      child: Panel(
        padding: EdgeInsets.zero,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(item.name, style: subheading),
                Text(item.subtitle, style: bodyMuted),
                const SizedBox(height: 6),
                const Spacer(),
                Text('من ${egp(offers.first.price)}', style: subheading),
                Text('${offers.length} عروض تجريبية', style: bodyMuted),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class PharmacyPreviewScreen extends StatelessWidget {
  const PharmacyPreviewScreen({
    super.key,
    required this.pharmacy,
    required this.onProduct,
  });

  final DemoPharmacy pharmacy;
  final ValueChanged<CatalogItem> onProduct;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(pharmacy.label)),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 560),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(16),
              child: _PharmacyPhoto(pharmacy: pharmacy),
            ),
          ),
        ),
        const SizedBox(height: 12),
        Text('المحلة الكبرى · ${pharmacy.locationLabel}', style: subheading),
        const Text('صيدلية تجريبية · صورة توضيحية', style: bodyMuted),
        const SizedBox(height: 16),
        const Text('المنتجات المدرجة للتجربة', style: subheading),
        const SizedBox(height: 8),
        for (final listing in demoListings.where(
          (listing) => listing.pharmacy == pharmacy,
        ))
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Panel(
              padding: EdgeInsets.zero,
              child: ListTile(
                title: Text(listing.item.name, style: subheading),
                subtitle: Text(listing.item.subtitle, style: bodyMuted),
                trailing: Text(egp(listing.price), style: subheading),
                onTap: () => onProduct(listing.item),
              ),
            ),
          ),
      ],
    ),
  );
}

class _PharmacyPhoto extends StatelessWidget {
  const _PharmacyPhoto({required this.pharmacy});

  final DemoPharmacy pharmacy;

  @override
  Widget build(BuildContext context) => AspectRatio(
    aspectRatio: 2,
    child: Image.asset(
      pharmacy.photo,
      fit: BoxFit.cover,
      excludeFromSemantics: true,
    ),
  );
}
