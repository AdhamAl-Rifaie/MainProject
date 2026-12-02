import 'dart:async';

import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'paged_results.dart';
import 'pickup_orders.dart';
import 'public_pharmacy.dart';

class PharmacyDirectoryScreen extends StatefulWidget {
  const PharmacyDirectoryScreen({
    super.key,
    required this.api,
    required this.onProduct,
    this.onSelect,
  });

  final AuthApi api;
  final ValueChanged<CatalogItem> onProduct;
  final ValueChanged<PublicPharmacy>? onSelect;

  @override
  State<PharmacyDirectoryScreen> createState() =>
      _PharmacyDirectoryScreenState();
}

class _PharmacyDirectoryScreenState extends State<PharmacyDirectoryScreen> {
  String _search = '';
  Timer? _delay;

  @override
  void dispose() {
    _delay?.cancel();
    super.dispose();
  }

  void _searchChanged(String value) {
    _delay?.cancel();
    _delay = Timer(const Duration(milliseconds: 400), () {
      setState(() => _search = value.trim());
    });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(
        widget.onSelect == null ? 'الصيدليات' : 'اختر صيدلية للروشتة',
      ),
    ),
    body: Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(16),
          child: TextField(
            maxLength: 100,
            onChanged: _searchChanged,
            decoration: const InputDecoration(
              prefixIcon: Icon(Icons.search),
              hintText: 'ابحث باسم الصيدلية أو المنطقة',
              counterText: '',
            ),
          ),
        ),
        Expanded(
          child: PagedResults(
            key: ValueKey(_search),
            load: (page) => widget.api.pharmacies(page, _search),
            emptyLabel: 'لم نجد صيدليات مطابقة.',
            buildRow: (row) {
              final pharmacy = PublicPharmacy.fromJson(row);
              return Panel(
                padding: EdgeInsets.zero,
                child: ListTile(
                  leading: ClipRRect(
                    borderRadius: BorderRadius.circular(8),
                    child: SizedBox(
                      width: 54,
                      height: 44,
                      child: PharmacyPhoto(url: pharmacy.imageUrl),
                    ),
                  ),
                  title: Text(pharmacy.name, style: subheading),
                  subtitle: Text(pharmacy.location, style: bodyMuted),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {
                    final select = widget.onSelect;
                    if (select != null) {
                      select(pharmacy);
                    } else {
                      Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => PharmacyProductsScreen(
                            api: widget.api,
                            pharmacy: pharmacy,
                            onProduct: widget.onProduct,
                          ),
                        ),
                      );
                    }
                  },
                ),
              );
            },
          ),
        ),
      ],
    ),
  );
}

class PharmacyProductsScreen extends StatelessWidget {
  const PharmacyProductsScreen({
    super.key,
    required this.api,
    required this.pharmacy,
    required this.onProduct,
  });

  final AuthApi api;
  final PublicPharmacy pharmacy;
  final ValueChanged<CatalogItem> onProduct;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(pharmacy.name)),
    body: Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 760),
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 8, 16, 8),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: SizedBox(
                  width: double.infinity,
                  height: 132,
                  child: PharmacyPhoto(url: pharmacy.imageUrl),
                ),
              ),
            ),
            Text(pharmacy.location, style: bodyMuted),
            const Text('المنتجات المدرجة', style: subheading),
            Expanded(
              child: PagedResults(
                load: (page) => api.pharmacyProducts(pharmacy.id, page),
                emptyLabel: 'لا توجد منتجات مدرجة في هذه الصيدلية.',
                buildRow: (listing) {
                  final product = CatalogItem.fromJson(
                    listing['product'] as Map<String, dynamic>,
                  );
                  return Panel(
                    padding: EdgeInsets.zero,
                    child: ListTile(
                      title: Text(product.name, style: subheading),
                      subtitle: Text(product.subtitle, style: bodyMuted),
                      trailing: Text(
                        pickupMoney(
                          listingPriceMinor(listing['price'] as String),
                        ),
                      ),
                      onTap: () => onProduct(product),
                    ),
                  );
                },
              ),
            ),
          ],
        ),
      ),
    ),
  );
}
