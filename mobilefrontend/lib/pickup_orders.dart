import 'dart:math';

import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'paged_results.dart';
import 'support.dart';

String pickupMoney(int minor) => '${(minor / 100).toStringAsFixed(2)} ج.م';

int listingPriceMinor(String price) => int.parse(price.replaceAll('.', ''));

String pickupStatusLabel(String status) => switch (status) {
  'pending_confirmation' => 'بانتظار تأكيد الصيدلية',
  'accepted' => 'قبلت الصيدلية الطلب',
  'preparing' => 'جارٍ تجهيز الطلب',
  'ready_for_pickup' => 'جاهز للاستلام',
  'out_for_delivery' => 'خرج للتوصيل',
  'delivered' => 'تم التوصيل',
  'completed' => 'تم الاستلام',
  'rejected' => 'رفضت الصيدلية الطلب',
  'expired' => 'انتهت مهلة التأكيد',
  _ => status,
};

class PickupOffer {
  const PickupOffer({
    required this.listingId,
    required this.pharmacyId,
    required this.pharmacyName,
    required this.unitPrice,
    required this.item,
  });

  final int listingId;
  final int pharmacyId;
  final String pharmacyName;
  final int unitPrice;
  final CatalogItem item;
}

typedef PickupLine = ({PickupOffer offer, int quantity});

class PickupCart {
  final _lines = <int, PickupLine>{};
  String? _checkoutKey;

  Iterable<PickupLine> get lines => _lines.values;
  bool get isEmpty => _lines.isEmpty;
  PickupOffer get pharmacyOffer => lines.first.offer;
  int get quantity => lines.fold(0, (sum, line) => sum + line.quantity);
  int get total =>
      lines.fold(0, (sum, line) => sum + line.quantity * line.offer.unitPrice);
  int count(int listingId) => _lines[listingId]?.quantity ?? 0;
  String get checkoutKey => _checkoutKey ??= _newCheckoutKey();

  List<Map<String, int>> get items => [
    for (final line in lines)
      {
        'listing_id': line.offer.listingId,
        'quantity': line.quantity,
        'unit_price_minor': line.offer.unitPrice,
      },
  ];

  void update(PickupOffer offer, int quantity) {
    if (quantity == 0) {
      _lines.remove(offer.listingId);
    } else {
      _lines[offer.listingId] = (offer: offer, quantity: quantity);
    }
    _checkoutKey = null;
  }

  void clear() {
    _lines.clear();
    _checkoutKey = null;
  }

  String _newCheckoutKey() {
    final random = Random.secure();
    final bytes = List.generate(16, (_) => random.nextInt(256));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    final hex = bytes
        .map((byte) => byte.toRadixString(16).padLeft(2, '0'))
        .join();
    return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
  }
}

class PickupCartView extends StatelessWidget {
  const PickupCartView({
    super.key,
    required this.cart,
    required this.submitting,
    required this.onChange,
    required this.onSubmit,
  });

  final PickupCart cart;
  final bool submitting;
  final void Function(PickupOffer offer, int quantity) onChange;
  final VoidCallback onSubmit;

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Expanded(
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            const Text('السلة', style: heading),
            Text(cart.pharmacyOffer.pharmacyName, style: subheading),
            const Text(
              'استلام من الصيدلية · دفع عند الاستلام',
              style: bodyMuted,
            ),
            for (final line in cart.lines)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Panel(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(line.offer.item.name, style: subheading),
                      Text(pickupMoney(line.offer.unitPrice), style: bodyMuted),
                      Row(
                        children: [
                          IconButton(
                            tooltip: 'تقليل الكمية',
                            onPressed: submitting
                                ? null
                                : () => onChange(line.offer, line.quantity - 1),
                            icon: Icon(
                              line.quantity == 1
                                  ? Icons.delete_outline
                                  : Icons.remove,
                            ),
                          ),
                          Text('${line.quantity}'),
                          IconButton(
                            tooltip: 'زيادة الكمية',
                            onPressed: submitting || line.quantity == 99
                                ? null
                                : () => onChange(line.offer, line.quantity + 1),
                            icon: const Icon(Icons.add),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
      SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: FilledButton(
            onPressed: submitting ? null : onSubmit,
            child: Text(
              submitting
                  ? 'جارٍ إرسال الطلب…'
                  : 'إرسال طلب الاستلام · ${pickupMoney(cart.total)}',
            ),
          ),
        ),
      ),
    ],
  );
}

class PickupOrdersTab extends StatefulWidget {
  const PickupOrdersTab({
    super.key,
    required this.api,
    required this.token,
    this.onPrescriptions,
  });

  final AuthApi api;
  final String token;
  final VoidCallback? onPrescriptions;

  @override
  State<PickupOrdersTab> createState() => _PickupOrdersTabState();
}

class _PickupOrdersTabState extends State<PickupOrdersTab> {
  int _revision = 0;

  void _refresh() => setState(() => _revision++);

  Future<void> _track(int id) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => PickupTrackingScreen(
          api: widget.api,
          token: widget.token,
          orderId: id,
        ),
      ),
    );
    if (mounted) _refresh();
  }

  @override
  Widget build(BuildContext context) => Column(
    children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
        child: Row(
          children: [
            const Expanded(child: Text('طلباتي', style: heading)),
            IconButton(
              tooltip: 'تحديث الطلبات',
              onPressed: _refresh,
              icon: const Icon(Icons.refresh),
            ),
          ],
        ),
      ),
      if (widget.onPrescriptions case final open?)
        TextButton(onPressed: open, child: const Text('طلبات الروشتة')),
      Expanded(
        child: PagedResults(
          key: ValueKey(_revision),
          load: (page) => widget.api.pickupOrders(widget.token, page),
          emptyLabel: 'لا توجد طلبات بعد.',
          buildRow: (order) => Panel(
            padding: EdgeInsets.zero,
            child: Column(
              children: [
                ListTile(
                  title: Text(
                    'طلب #${order['id']} · ${order['pharmacy_name']}',
                    style: subheading,
                  ),
                  subtitle: Text(
                    pickupStatusLabel(order['status'] as String),
                    style: bodyMuted,
                  ),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () => _track(order['id'] as int),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(12, 0, 12, 10),
                  child: Align(
                    alignment: AlignmentDirectional.centerEnd,
                    child: OrderSupportButton(orderId: order['id'] as int),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    ],
  );
}

class PickupTrackingScreen extends StatefulWidget {
  const PickupTrackingScreen({
    super.key,
    required this.api,
    required this.token,
    required this.orderId,
  });

  final AuthApi api;
  final String token;
  final int orderId;

  @override
  State<PickupTrackingScreen> createState() => _PickupTrackingScreenState();
}

class _PickupTrackingScreenState extends State<PickupTrackingScreen> {
  late Future<Map<String, dynamic>> _order = _load();

  Future<Map<String, dynamic>> _load() =>
      widget.api.pickupOrder(widget.token, widget.orderId);

  void _refresh() {
    final order = _load();
    setState(() {
      _order = order;
    });
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text('تتبّع طلب #${widget.orderId}'),
      actions: [
        IconButton(
          tooltip: 'تحديث الحالة',
          onPressed: _refresh,
          icon: const Icon(Icons.refresh),
        ),
      ],
    ),
    body: FutureBuilder(
      future: _order,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return Center(
            child: OutlinedButton(
              onPressed: _refresh,
              child: const Text('حاول مرة أخرى'),
            ),
          );
        }
        final order = snapshot.requireData['data'] as Map<String, dynamic>;
        return ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(order['pharmacy_name'] as String, style: heading),
            Text(
              pickupStatusLabel(order['status'] as String),
              style: subheading,
            ),
            const SizedBox(height: 12),
            for (final event in (order['history'] as List).reversed)
              ListTile(
                leading: const Icon(Icons.check_circle_outline, color: blue),
                title: Text(pickupStatusLabel(event['status'] as String)),
                subtitle: Text(
                  MaterialLocalizations.of(context).formatFullDate(
                    DateTime.parse(event['at'] as String).toLocal(),
                  ),
                ),
              ),
            const Divider(),
            for (final item in order['items'] as List)
              ListTile(
                title: Text('${item['quantity']} × ${item['product_name']}'),
                subtitle: Text(item['package_label'] as String? ?? ''),
                trailing: Text(pickupMoney(item['unit_price_minor'] as int)),
              ),
            Text(
              'الإجمالي · ${pickupMoney(order['total_minor'] as int)}',
              style: subheading,
            ),
            const SizedBox(height: 16),
            OrderSupportButton(orderId: widget.orderId),
          ],
        );
      },
    ),
  );
}
