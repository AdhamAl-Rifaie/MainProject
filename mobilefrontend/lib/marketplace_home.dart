import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';
import 'pharmacy_preview.dart' show CardRail;
import 'pickup_orders.dart' show pickupStatusLabel;
import 'pilot_location.dart';
import 'public_pharmacy.dart';

typedef _FeaturedProduct = ({
  CatalogItem item,
  String? price,
  String? pharmacy,
});
typedef _ActiveOrder = ({int id, String status});

class MarketplaceHome extends StatefulWidget {
  const MarketplaceHome({
    super.key,
    required this.api,
    required this.onSearch,
    required this.onDirectory,
    required this.onPharmacy,
    required this.onDemoPharmacy,
    required this.onProduct,
    required this.onCart,
    required this.onOrders,
    required this.onTrack,
    this.token,
    this.demoOrderId,
    this.cartQuantity = 0,
    this.onPrescription,
  });

  final AuthApi? api;
  final String? token;
  final int? demoOrderId;
  final int cartQuantity;
  final ValueChanged<String?> onSearch;
  final VoidCallback onDirectory;
  final ValueChanged<PublicPharmacy> onPharmacy;
  final ValueChanged<DemoPharmacy> onDemoPharmacy;
  final ValueChanged<CatalogItem> onProduct;
  final VoidCallback onCart;
  final VoidCallback onOrders;
  final Future<void> Function(int) onTrack;
  final VoidCallback? onPrescription;

  @override
  State<MarketplaceHome> createState() => _MarketplaceHomeState();
}

class _MarketplaceHomeState extends State<MarketplaceHome> {
  late Future<List<PublicPharmacy>> _nearby;
  late Future<List<_FeaturedProduct>> _featured;
  Future<_ActiveOrder?>? _activeOrder;

  @override
  void initState() {
    super.initState();
    _loadDiscovery();
    _loadActiveOrder();
  }

  @override
  void didUpdateWidget(MarketplaceHome oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.api != widget.api) _loadDiscovery();
    if (oldWidget.token != widget.token || oldWidget.api != widget.api) {
      _loadActiveOrder();
    }
  }

  void _loadDiscovery() {
    final api = widget.api;
    if (api == null) return;
    _nearby = api
        .nearbyPharmacies(mahallaCenterLatitude, mahallaCenterLongitude)
        .then(
          (response) => (response['data'] as List)
              .cast<Map<String, dynamic>>()
              .map(PublicPharmacy.fromJson)
              .toList(),
        );
    _featured = _loadFeatured(api, _nearby);
  }

  Future<List<_FeaturedProduct>> _loadFeatured(
    AuthApi api,
    Future<List<PublicPharmacy>> nearby,
  ) async {
    // A single nearby pharmacy gives the rail real listing prices.
    final offers = await _nearbyOffers(api, nearby);
    if (offers.isNotEmpty) return offers;

    final response = await api.catalogPage(1);
    return [
      for (final row
          in (response['data'] as List).cast<Map<String, dynamic>>().take(6))
        (item: CatalogItem.fromJson(row), price: null, pharmacy: null),
    ];
  }

  Future<List<_FeaturedProduct>> _nearbyOffers(
    AuthApi api,
    Future<List<PublicPharmacy>> nearby,
  ) async {
    try {
      final pharmacy = (await nearby).firstOrNull;
      if (pharmacy == null) return const [];
      final response = await api.pharmacyProducts(pharmacy.id, 1);
      return [
        for (final row
            in (response['data'] as List).cast<Map<String, dynamic>>().take(6))
          (
            item: CatalogItem.fromJson(row['product'] as Map<String, dynamic>),
            price: row['price'].toString(),
            pharmacy: pharmacy.name,
          ),
      ];
    } catch (_) {
      return const [];
    }
  }

  void _loadActiveOrder() {
    final api = widget.api;
    final token = widget.token;
    _activeOrder = api == null || token == null
        ? null
        : _recentOrder(api, token);
  }

  Future<_ActiveOrder?> _recentOrder(AuthApi api, String token) async {
    final response = await api.pickupOrders(token, 1);
    const activeStatuses = {
      'pending_confirmation',
      'accepted',
      'preparing',
      'ready_for_pickup',
      'out_for_delivery',
    };
    for (final order in response['data'] as List) {
      if (order case {'id': final int id, 'status': final String status}
          when activeStatuses.contains(status)) {
        return (id: id, status: status);
      }
    }
    return null;
  }

  Widget _orderBanner(_ActiveOrder order) => Padding(
    padding: const EdgeInsets.only(top: 10),
    child: Panel(
      color: const Color(0xffe0f3e9),
      padding: EdgeInsets.zero,
      child: ListTile(
        leading: const Icon(
          Icons.receipt_long_outlined,
          color: Color(0xff14633f),
        ),
        title: Text(
          'طلب #${order.id} · ${pickupStatusLabel(order.status)}',
          style: const TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w800,
            color: Color(0xff14633f),
          ),
        ),
        trailing: const Text(
          'تتبّع',
          style: TextStyle(color: blue, fontWeight: FontWeight.w800),
        ),
        onTap: () async {
          await widget.onTrack(order.id);
          if (mounted) setState(_loadActiveOrder);
        },
      ),
    ),
  );

  @override
  Widget build(BuildContext context) {
    final isDemo = widget.api == null;
    final demoPharmacies = isDemo
        ? (DemoPharmacy.values.toList()
            ..sort((a, b) => a.distanceKm.compareTo(b.distanceKm)))
        : const <DemoPharmacy>[];
    return Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 620),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
          children: [
            Row(
              children: [
                const Icon(Icons.location_on_outlined, color: blue, size: 21),
                const SizedBox(width: 6),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('منطقة البحث', style: bodyMuted),
                      Text('المحلة الكبرى', style: subheading),
                    ],
                  ),
                ),
                if (isDemo) const Text('نسخة تجريبية', style: bodyMuted),
                const SizedBox(width: 8),
                Panel(
                  padding: EdgeInsets.zero,
                  child: IconButton(
                    tooltip: 'عرض السلة',
                    onPressed: widget.onCart,
                    icon: Badge(
                      isLabelVisible: widget.cartQuantity > 0,
                      label: Text('${widget.cartQuantity}'),
                      child: const Icon(
                        Icons.shopping_cart_outlined,
                        color: ink,
                      ),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            const Text('أهلًا بيك', style: heading),
            const SizedBox(height: 8),
            Panel(
              padding: EdgeInsets.zero,
              child: ListTile(
                dense: true,
                trailing: const Icon(Icons.search_rounded, color: blue),
                title: const Text('ابحث عن دواء أو منتج صحي', style: bodyMuted),
                onTap: () => widget.onSearch(null),
              ),
            ),
            if (_activeOrder case final order?)
              FutureBuilder(
                future: order,
                builder: (context, snapshot) => snapshot.data == null
                    ? const SizedBox.shrink()
                    : _orderBanner(snapshot.data!),
              )
            else if (widget.demoOrderId case final id?)
              _orderBanner((id: id, status: 'pending_confirmation')),
            const SizedBox(height: 12),
            _HomeShortcuts(
              onDirectory: widget.onDirectory,
              onOrders: widget.onOrders,
              onPrescription: widget.onPrescription,
            ),
            const SizedBox(height: 12),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                spacing: 7,
                children: [
                  ActionChip(
                    label: const Text('الكل'),
                    backgroundColor: ink,
                    labelPadding: const EdgeInsets.symmetric(horizontal: 5),
                    labelStyle: const TextStyle(color: Colors.white),
                    side: BorderSide.none,
                    onPressed: () => widget.onSearch(null),
                  ),
                  for (final (label, type) in catalogCategories)
                    if (isDemo || type != 'children')
                      ActionChip(
                        label: Text(label),
                        labelPadding: const EdgeInsets.symmetric(horizontal: 5),
                        backgroundColor: Colors.white,
                        side: const BorderSide(color: border),
                        onPressed: () => widget.onSearch(type),
                      ),
                ],
              ),
            ),
            if (isDemo)
              _productRail([
                for (final offer in featuredDemoItems.map(
                  (item) => demoOffersFor(item).first,
                ))
                  (
                    item: offer.item,
                    price: '${offer.price}',
                    pharmacy: offer.pharmacy.label,
                  ),
              ], isDemo: true)
            else
              FutureBuilder(
                future: _featured,
                builder: (context, snapshot) => _productRail(
                  snapshot.data ?? const [],
                  loading: snapshot.connectionState != ConnectionState.done,
                  failed: snapshot.hasError,
                ),
              ),
            const SizedBox(height: 14),
            Text(
              isDemo ? 'صيدليات قريبة منك' : 'أقرب الصيدليات بعروض نشطة',
              style: subheading,
            ),
            const Text('المسافة من وسط المحلة الكبرى', style: bodyMuted),
            const SizedBox(height: 8),
            if (isDemo)
              for (final pharmacy in demoPharmacies)
                _NearbyCard(
                  name: pharmacy.label,
                  address: pharmacy.area,
                  photo: Image.asset(
                    pharmacy.photo,
                    fit: BoxFit.cover,
                    excludeFromSemantics: true,
                  ),
                  distanceKm: pharmacy.distanceKm,
                  onTap: () => widget.onDemoPharmacy(pharmacy),
                )
            else
              FutureBuilder(
                future: _nearby,
                builder: (context, snapshot) {
                  if (snapshot.connectionState != ConnectionState.done) {
                    return const LinearProgressIndicator();
                  }
                  if (snapshot.hasError) {
                    return OutlinedButton(
                      onPressed: () => setState(_loadDiscovery),
                      child: const Text(
                        'تعذّر تحميل الصيدليات · حاول مرة أخرى',
                      ),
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
                  return Column(
                    children: [
                      for (final pharmacy in pharmacies)
                        _NearbyCard(
                          name: pharmacy.name,
                          address: pharmacy.address,
                          photo: PharmacyPhoto(url: pharmacy.imageUrl),
                          distanceKm: pharmacy.distanceKm,
                          offers: pharmacy.activeOffers,
                          onTap: () => widget.onPharmacy(pharmacy),
                        ),
                    ],
                  );
                },
              ),
          ],
        ),
      ),
    );
  }

  Widget _productRail(
    List<_FeaturedProduct> products, {
    bool loading = false,
    bool failed = false,
    bool isDemo = false,
  }) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Row(
        children: [
          Expanded(
            child: Text(
              isDemo
                  ? 'عروض تجريبية'
                  : products.any((product) => product.price != null)
                  ? 'عروض الصيدليات'
                  : 'منتجات من الكتالوج',
              style: subheading,
            ),
          ),
          TextButton(
            onPressed: () => widget.onSearch(null),
            child: const Text('عرض الكل'),
          ),
        ],
      ),
      if (loading)
        const LinearProgressIndicator()
      else if (failed)
        OutlinedButton(
          onPressed: () => setState(_loadDiscovery),
          child: const Text('تعذّر تحميل المنتجات · حاول مرة أخرى'),
        )
      else if (products.isEmpty)
        const Panel(child: Text('لا توجد منتجات منشورة بعد.', style: bodyMuted))
      else
        CardRail(
          children: [
            for (final product in products)
              _ProductCard(
                product: product,
                onTap: () => widget.onProduct(product.item),
              ),
          ],
        ),
    ],
  );
}

class _HomeShortcuts extends StatelessWidget {
  const _HomeShortcuts({
    required this.onDirectory,
    required this.onOrders,
    this.onPrescription,
  });

  final VoidCallback onDirectory;
  final VoidCallback onOrders;
  final VoidCallback? onPrescription;

  @override
  Widget build(BuildContext context) {
    final pharmacies = _Shortcut(
      title: 'صيدليات قريبة',
      subtitle: 'ابحث عن صيدلية',
      icon: Icons.local_pharmacy_outlined,
      onTap: onDirectory,
    );
    final orders = _Shortcut(
      title: 'طلباتي',
      subtitle: 'الطلبات الحالية والسابقة',
      icon: Icons.receipt_long_outlined,
      onTap: onOrders,
    );
    final prescription = onPrescription;
    if (prescription == null) {
      return Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(child: pharmacies),
          const SizedBox(width: 8),
          Expanded(child: orders),
        ],
      );
    }
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Expanded(
            flex: 6,
            child: Panel(
              color: ink,
              padding: const EdgeInsets.all(12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'عندك روشتة؟',
                    style: TextStyle(
                      color: Colors.white,
                      fontWeight: FontWeight.w800,
                      fontSize: 16,
                    ),
                  ),
                  const SizedBox(height: 3),
                  const Text(
                    'أرسلها للصيدلية للمراجعة.',
                    style: TextStyle(color: pale, fontSize: 12),
                  ),
                  const Spacer(),
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: prescription,
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: ink,
                      minimumSize: const Size(0, 38),
                      padding: const EdgeInsets.symmetric(horizontal: 4),
                    ),
                    child: const Text('ارفع الروشتة'),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(width: 8),
          Expanded(
            flex: 5,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [pharmacies, const SizedBox(height: 8), orders],
            ),
          ),
        ],
      ),
    );
  }
}

class _Shortcut extends StatelessWidget {
  const _Shortcut({
    required this.title,
    required this.subtitle,
    required this.icon,
    required this.onTap,
  });

  final String title;
  final String subtitle;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Panel(
    padding: EdgeInsets.zero,
    child: InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(icon, size: 17, color: blue),
                const SizedBox(width: 5),
                Expanded(
                  child: Text(title, style: subheading.copyWith(fontSize: 13)),
                ),
              ],
            ),
            Text(subtitle, style: bodyMuted.copyWith(fontSize: 11)),
          ],
        ),
      ),
    ),
  );
}

class _NearbyCard extends StatelessWidget {
  const _NearbyCard({
    required this.name,
    required this.address,
    required this.photo,
    required this.onTap,
    this.distanceKm,
    this.offers,
  });

  final String name;
  final String address;
  final Widget photo;
  final num? distanceKm;
  final int? offers;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 8),
    child: Panel(
      padding: EdgeInsets.zero,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(10),
          child: Row(
            children: [
              SizedBox.square(
                dimension: 62,
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: photo,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      name,
                      style: subheading,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                    ),
                    Text(
                      address,
                      style: bodyMuted,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    Wrap(
                      spacing: 8,
                      runSpacing: 2,
                      children: [
                        if (distanceKm case final distance?)
                          Text(
                            '${distance.toStringAsFixed(1)} كم',
                            style: bodyMuted,
                          ),
                        if (offers case final count?)
                          Text(
                            'العروض النشطة · $count',
                            style: bodyMuted.copyWith(color: blue),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
              const Icon(Icons.chevron_right, size: 18, color: muted),
            ],
          ),
        ),
      ),
    ),
  );
}

class _ProductCard extends StatelessWidget {
  const _ProductCard({required this.product, required this.onTap});

  final _FeaturedProduct product;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final item = product.item;
    return SizedBox(
      width: 232,
      child: Panel(
        color: pale,
        padding: EdgeInsets.zero,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(10),
            child: Row(
              children: [
                const SizedBox.square(
                  dimension: 52,
                  child: Panel(
                    padding: EdgeInsets.zero,
                    child: Icon(Icons.medication_outlined, color: blue),
                  ),
                ),
                const SizedBox(width: 9),
                Expanded(
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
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
                      if (product.pharmacy case final pharmacy?)
                        Text(
                          pharmacy,
                          style: bodyMuted,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      if (product.price case final price?)
                        Text(
                          '$price ج.م',
                          style: subheading.copyWith(color: blue),
                        ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
