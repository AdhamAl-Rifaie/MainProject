import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'pickup_orders.dart';
import 'pilot_location.dart';
import 'public_pharmacy.dart';

enum OfferSort { price, distance }

class OfferSortPicker extends StatelessWidget {
  const OfferSortPicker({
    super.key,
    required this.sort,
    required this.onChange,
  });

  final OfferSort sort;
  final ValueChanged<OfferSort> onChange;

  @override
  Widget build(BuildContext context) => Wrap(
    spacing: 7,
    children: [
      for (final (value, label) in [
        (OfferSort.price, 'الأقل سعرًا'),
        (OfferSort.distance, 'الأقرب'),
      ])
        ChoiceChip(
          label: Text(label),
          selected: sort == value,
          showCheckmark: false,
          selectedColor: pale,
          onSelected: sort == value ? null : (_) => onChange(value),
        ),
    ],
  );
}

class ComparisonOfferCard extends StatelessWidget {
  const ComparisonOfferCard({
    super.key,
    required this.pharmacyName,
    required this.price,
    required this.location,
    this.imageUrl,
    this.action,
  });

  final String pharmacyName;
  final String price;
  final String location;
  final String? imageUrl;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 10),
    child: Panel(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              if (imageUrl != null) ...[
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: SizedBox(
                    width: 52,
                    height: 40,
                    child: PharmacyPhoto(url: imageUrl),
                  ),
                ),
                const SizedBox(width: 8),
              ],
              Expanded(child: Text(pharmacyName, style: subheading)),
              const SizedBox(width: 8),
              Text(
                price,
                style: const TextStyle(
                  color: blue,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          Text(location, style: bodyMuted),
          if (action case final action?) ...[const SizedBox(height: 8), action],
        ],
      ),
    ),
  );
}

class _PharmacyOffer {
  const _PharmacyOffer(
    this.listingId,
    this.pharmacy,
    this.price,
    this.distanceKm,
  );

  final int listingId;
  final PublicPharmacy pharmacy;
  final String price;
  final num? distanceKm;

  factory _PharmacyOffer.fromJson(Map<String, dynamic> offer) {
    return _PharmacyOffer(
      offer['id'] as int,
      PublicPharmacy.fromJson(offer['pharmacy'] as Map<String, dynamic>),
      offer['price'] as String,
      offer['distance_km'] as num?,
    );
  }

  String get location => [
    pharmacy.location,
    if (distanceKm case final distance?)
      '${distance.toStringAsFixed(1)} كم'
    else
      'المسافة غير متاحة',
  ].where((part) => part.isNotEmpty).join(' · ');
}

class LiveCompareScreen extends StatefulWidget {
  const LiveCompareScreen({
    super.key,
    required this.item,
    required this.productId,
    required this.api,
    this.onAdd,
    this.onCart,
  });

  final CatalogItem item;
  final int productId;
  final AuthApi api;
  final ValueChanged<PickupOffer>? onAdd;
  final VoidCallback? onCart;

  @override
  State<LiveCompareScreen> createState() => _LiveCompareScreenState();
}

class _LiveCompareScreenState extends State<LiveCompareScreen> {
  final _offers = <_PharmacyOffer>[];
  OfferSort _sort = OfferSort.price;
  int _page = 0;
  int _requestVersion = 0;
  bool _hasMore = false;
  bool _loading = false;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _loadOffers();
  }

  void _changeSort(OfferSort sort) {
    _sort = sort;
    _offers.clear();
    _page = 0;
    _hasMore = false;
    _loadOffers();
  }

  Future<void> _loadOffers() async {
    final version = ++_requestVersion;
    final nextPage = _page + 1;
    setState(() {
      _loading = true;
      _failed = false;
    });
    try {
      final result = await widget.api.productOffers(
        widget.productId,
        page: nextPage,
        sort: _sort.name,
        latitude: mahallaCenterLatitude,
        longitude: mahallaCenterLongitude,
      );
      if (!mounted || version != _requestVersion) return;
      final offers = (result['data'] as List)
          .cast<Map<String, dynamic>>()
          .map(_PharmacyOffer.fromJson)
          .toList();
      final links = result['links'] as Map<String, dynamic>;
      setState(() {
        _offers.addAll(offers);
        _page = nextPage;
        _hasMore = links['next'] != null;
        _loading = false;
      });
    } catch (_) {
      if (!mounted || version != _requestVersion) return;
      setState(() {
        _failed = true;
        _loading = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: const Text('قارن الأسعار'),
      actions: [
        if (widget.onCart case final onCart?)
          IconButton(
            tooltip: 'عرض السلة',
            onPressed: onCart,
            icon: const Icon(Icons.shopping_cart_outlined),
          ),
      ],
    ),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Panel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(widget.item.name, style: subheading),
              if (widget.item.subtitle.isNotEmpty)
                Text(widget.item.subtitle, style: bodyMuted),
              const Text(
                'السعر للعبوة · التوفر يتطلب تأكيد الصيدلية',
                style: bodyMuted,
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        const Text('المسافة بخط مستقيم من وسط المحلة الكبرى', style: bodyMuted),
        OfferSortPicker(sort: _sort, onChange: _changeSort),
        for (final offer in _offers)
          ComparisonOfferCard(
            pharmacyName: offer.pharmacy.name,
            imageUrl: offer.pharmacy.imageUrl,
            price: '${offer.price} ج.م',
            location: offer.location,
            action: widget.onAdd == null
                ? null
                : OutlinedButton(
                    onPressed: () => widget.onAdd!(
                      PickupOffer(
                        listingId: offer.listingId,
                        pharmacyId: offer.pharmacy.id,
                        pharmacyName: offer.pharmacy.name,
                        unitPrice: listingPriceMinor(offer.price),
                        item: widget.item,
                      ),
                    ),
                    child: const Text('أضف للسلة'),
                  ),
          ),
        const SizedBox(height: 12),
        if (_loading)
          const LinearProgressIndicator(semanticsLabel: 'جارٍ تحميل العروض')
        else if (_failed)
          OutlinedButton(
            onPressed: _loadOffers,
            child: const Text('تعذّر تحميل العروض. حاول مرة أخرى'),
          )
        else if (_offers.isEmpty)
          const Panel(child: Text('لا توجد عروض متاحة لهذا المنتج حاليًا.'))
        else if (_hasMore)
          OutlinedButton(
            onPressed: _loadOffers,
            child: const Text('عرض المزيد'),
          ),
      ],
    ),
  );
}
