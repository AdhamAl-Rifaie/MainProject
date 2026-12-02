import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'pharmacy_preview.dart';
import 'pilot_location.dart';
import 'public_pharmacy.dart';

class MarketplaceHome extends StatefulWidget {
  const MarketplaceHome({
    super.key,
    required this.api,
    required this.onSearch,
    required this.onDirectory,
    required this.onPharmacy,
    required this.onProduct,
    this.onPrescription,
    this.demoContent,
  });

  final AuthApi? api;
  final VoidCallback onSearch;
  final VoidCallback onDirectory;
  final ValueChanged<PublicPharmacy> onPharmacy;
  final ValueChanged<CatalogItem> onProduct;
  final VoidCallback? onPrescription;
  final Widget? demoContent;

  @override
  State<MarketplaceHome> createState() => _MarketplaceHomeState();
}

class _MarketplaceHomeState extends State<MarketplaceHome> {
  late Future<List<PublicPharmacy>> _nearby = _loadNearby();
  late Future<List<CatalogItem>> _featured = _loadFeatured();

  Future<List<PublicPharmacy>> _loadNearby() async {
    final response = await widget.api!.nearbyPharmacies(
      mahallaCenterLatitude,
      mahallaCenterLongitude,
    );
    return (response['data'] as List)
        .cast<Map<String, dynamic>>()
        .map(PublicPharmacy.fromJson)
        .toList();
  }

  Future<List<CatalogItem>> _loadFeatured() async {
    final response = await widget.api!.catalogPage(1);
    return (response['data'] as List)
        .cast<Map<String, dynamic>>()
        .take(6)
        .map(CatalogItem.fromJson)
        .toList();
  }

  @override
  Widget build(BuildContext context) => Center(
    child: ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 1080),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 20),
        children: [
          Panel(
            color: blue,
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    const Icon(
                      Icons.location_on_outlined,
                      size: 18,
                      color: Colors.white,
                    ),
                    const SizedBox(width: 6),
                    const Expanded(
                      child: Text(
                        'المحلة الكبرى',
                        style: TextStyle(color: Colors.white),
                      ),
                    ),
                    if (widget.api == null)
                      const Text(
                        'نسخة تجريبية',
                        style: TextStyle(color: Colors.white),
                      ),
                  ],
                ),
                const SizedBox(height: 5),
                Text(
                  'محتاج إيه النهاردة؟',
                  style: heading.copyWith(color: Colors.white),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: widget.onSearch,
                  style: FilledButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: ink,
                    alignment: AlignmentDirectional.centerStart,
                  ),
                  icon: const Icon(Icons.search_rounded),
                  label: const Text('ابحث عن دواء أو منتج صحي'),
                ),
              ],
            ),
          ),
          if (widget.onPrescription case final onPrescription?) ...[
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: onPrescription,
              icon: const Icon(Icons.upload_file),
              label: const Text('إرسال روشتة للصيدلية'),
            ),
          ],
          if (widget.api != null) ...[
            const SizedBox(height: 15),
            Row(
              children: [
                const Expanded(
                  child: Text('أقرب الصيدليات بعروض نشطة', style: subheading),
                ),
                TextButton(
                  onPressed: widget.onDirectory,
                  child: const Text('ابحث عن صيدلية'),
                ),
              ],
            ),
            const Text('المسافة من وسط المحلة الكبرى', style: bodyMuted),
            const SizedBox(height: 9),
            FutureBuilder(
              future: _nearby,
              builder: (context, snapshot) {
                if (snapshot.connectionState != ConnectionState.done) {
                  return const LinearProgressIndicator();
                }
                if (snapshot.hasError) {
                  return OutlinedButton(
                    onPressed: () {
                      setState(() {
                        _nearby = _loadNearby();
                      });
                    },
                    child: const Text('تعذّر تحميل الصيدليات · حاول مرة أخرى'),
                  );
                }
                final pharmacies = snapshot.requireData;
                if (pharmacies.isEmpty) {
                  return const Panel(
                    child: Text(
                      'لا توجد صيدليات بعروض نشطة حاليًا.',
                      style: bodyMuted,
                    ),
                  );
                }
                return CardRail(
                  children: [
                    for (final pharmacy in pharmacies)
                      _NearbyCard(
                        pharmacy: pharmacy,
                        onTap: () => widget.onPharmacy(pharmacy),
                      ),
                  ],
                );
              },
            ),
            const SizedBox(height: 16),
            Row(
              children: [
                const Expanded(
                  child: Text('منتجات من الكتالوج', style: subheading),
                ),
                TextButton(
                  onPressed: widget.onSearch,
                  child: const Text('عرض الكتالوج'),
                ),
              ],
            ),
            FutureBuilder(
              future: _featured,
              builder: (context, snapshot) {
                if (snapshot.connectionState != ConnectionState.done) {
                  return const LinearProgressIndicator();
                }
                if (snapshot.hasError) {
                  return OutlinedButton(
                    onPressed: () {
                      setState(() {
                        _featured = _loadFeatured();
                      });
                    },
                    child: const Text('تعذّر تحميل المنتجات · حاول مرة أخرى'),
                  );
                }
                final products = snapshot.requireData;
                if (products.isEmpty) {
                  return const Panel(
                    child: Text('لا توجد منتجات منشورة بعد.', style: bodyMuted),
                  );
                }
                return CardRail(
                  children: [
                    for (final product in products)
                      _ProductCard(
                        item: product,
                        onTap: () => widget.onProduct(product),
                      ),
                  ],
                );
              },
            ),
          ] else if (widget.demoContent case final content?) ...[
            const SizedBox(height: 18),
            content,
          ],
        ],
      ),
    ),
  );
}

class _NearbyCard extends StatelessWidget {
  const _NearbyCard({required this.pharmacy, required this.onTap});

  final PublicPharmacy pharmacy;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => SizedBox(
    width: 232,
    child: Panel(
      padding: EdgeInsets.zero,
      child: InkWell(
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AspectRatio(
              aspectRatio: 2,
              child: PharmacyPhoto(url: pharmacy.imageUrl),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 9, 12, 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    pharmacy.name,
                    style: subheading,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  Text(
                    pharmacy.address,
                    style: bodyMuted,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 5),
                  Wrap(
                    spacing: 10,
                    runSpacing: 3,
                    children: [
                      if (pharmacy.distanceKm case final distance?)
                        Text(
                          '${distance.toStringAsFixed(1)} كم',
                          style: bodyMuted,
                        ),
                      if (pharmacy.activeOffers case final offers?)
                        Text(
                          'العروض النشطة · $offers',
                          style: bodyMuted.copyWith(color: blue),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

class _ProductCard extends StatelessWidget {
  const _ProductCard({required this.item, required this.onTap});

  final CatalogItem item;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => SizedBox(
    width: 206,
    child: Panel(
      padding: EdgeInsets.zero,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const CircleAvatar(
                backgroundColor: pale,
                foregroundColor: blue,
                child: Icon(Icons.medication_outlined),
              ),
              const SizedBox(height: 8),
              Text(
                item.name,
                style: subheading,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              if (item.subtitle.isNotEmpty)
                Text(
                  item.subtitle,
                  style: bodyMuted,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
            ],
          ),
        ),
      ),
    ),
  );
}
