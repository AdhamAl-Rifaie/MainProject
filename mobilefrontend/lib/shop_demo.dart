import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';

class ProductScreen extends StatefulWidget {
  const ProductScreen({
    super.key,
    required this.item,
    required this.onCompare,
    this.lowestDemoPrice,
  });
  final CatalogItem item;
  final ValueChanged<int> onCompare;
  final int? lowestDemoPrice;

  @override
  State<ProductScreen> createState() => _ProductScreenState();
}

class _ProductScreenState extends State<ProductScreen> {
  int _count = 1;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('تفاصيل المنتج')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(18),
          child: AspectRatio(
            aspectRatio: 1.7,
            child: widget.lowestDemoPrice == null
                ? const ColoredBox(
                    color: Color(0xffc8d8e8),
                    child: Icon(
                      Icons.medication_outlined,
                      size: 62,
                      color: blue,
                    ),
                  )
                : Stack(
                    fit: StackFit.expand,
                    children: [
                      Image.asset(
                        'assets/images/catalog-placeholder.jpg',
                        fit: BoxFit.cover,
                        excludeFromSemantics: true,
                      ),
                      const Align(
                        alignment: AlignmentDirectional.bottomStart,
                        child: Padding(
                          padding: EdgeInsets.all(8),
                          child: Panel(
                            padding: EdgeInsets.symmetric(
                              horizontal: 9,
                              vertical: 4,
                            ),
                            child: Text('صورة توضيحية', style: bodyMuted),
                          ),
                        ),
                      ),
                    ],
                  ),
          ),
        ),
        const SizedBox(height: 14),
        Text(widget.item.name, style: heading),
        if (widget.item.subtitle.isNotEmpty)
          Text(widget.item.subtitle, style: bodyMuted),
        if (widget.lowestDemoPrice case final lowestDemoPrice?) ...[
          const SizedBox(height: 12),
          Panel(
            child: Row(
              children: [
                const Expanded(
                  child: Text('أقل سعر تجريبي للعبوة', style: bodyMuted),
                ),
                Text(
                  egp(lowestDemoPrice),
                  style: const TextStyle(
                    color: blue,
                    fontWeight: FontWeight.w800,
                    fontSize: 18,
                  ),
                ),
              ],
            ),
          ),
        ],
        if (widget.item.description case final description?
            when description.isNotEmpty) ...[
          const SizedBox(height: 12),
          Panel(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('الوصف', style: subheading),
                Text(description, style: bodyMuted),
              ],
            ),
          ),
        ],
        const SizedBox(height: 12),
        const Panel(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('تنبيه', style: subheading),
              Text('استشر الصيدلي أو الطبيب قبل الاستخدام.', style: bodyMuted),
            ],
          ),
        ),
      ],
    ),
    bottomNavigationBar: SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Row(
          children: [
            if (widget.lowestDemoPrice != null) ...[
              CountControl(
                count: _count,
                onChange: (value) => setState(() => _count = value),
              ),
              const SizedBox(width: 12),
            ],
            Expanded(
              child: FilledButton(
                onPressed: () => widget.onCompare(_count),
                child: const Text('قارن الأسعار'),
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

String egp(int amount) => '$amount ج.م';

class CompareScreen extends StatefulWidget {
  const CompareScreen({
    super.key,
    required this.item,
    required this.offers,
    required this.quantity,
    this.onAdd,
    this.onCart,
  });
  final CatalogItem item;
  final List<DemoListing> offers;
  final int quantity;
  final bool Function(DemoListing)? onAdd;
  final VoidCallback? onCart;

  @override
  State<CompareScreen> createState() => _CompareScreenState();
}

class _CompareScreenState extends State<CompareScreen> {
  bool _nearestFirst = false;
  int _added = 0;

  @override
  Widget build(BuildContext context) {
    final offers = widget.offers.toList()
      ..sort(
        (first, second) => _nearestFirst
            ? first.pharmacy.distanceKm.compareTo(second.pharmacy.distanceKm)
            : first.price.compareTo(second.price),
      );
    final onAdd = widget.onAdd;
    final onCart = widget.onCart;
    return Scaffold(
      appBar: AppBar(title: const Text('قارن الأسعار')),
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
                if (offers.isNotEmpty)
                  const Text('السعر لكل عبوة', style: bodyMuted),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (offers.isEmpty)
            const Panel(child: Text('لا توجد عروض متاحة لهذا المنتج حاليًا.'))
          else ...[
            const Text(
              'عروض تجريبية · الصيدليات والأسعار افتراضية',
              style: subheading,
            ),
            const Text(
              'المسافة بخط مستقيم من وسط المحلة الكبرى',
              style: bodyMuted,
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 7,
              children: [
                for (final (nearest, label) in [
                  (false, 'الأقل سعرًا'),
                  (true, 'الأقرب'),
                ])
                  ChoiceChip(
                    label: Text(label),
                    selected: _nearestFirst == nearest,
                    showCheckmark: false,
                    selectedColor: pale,
                    onSelected: (_) => setState(() => _nearestFirst = nearest),
                  ),
              ],
            ),
          ],
          for (final offer in offers)
            Padding(
              padding: const EdgeInsets.only(top: 10),
              child: Panel(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(offer.pharmacy.label, style: subheading),
                        ),
                        Text(
                          egp(offer.price),
                          style: const TextStyle(
                            color: blue,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                    Text(offer.pharmacy.locationLabel, style: bodyMuted),
                    if (onAdd != null) ...[
                      const SizedBox(height: 8),
                      OutlinedButton(
                        onPressed: () {
                          if (onAdd(offer)) {
                            setState(() => _added += widget.quantity);
                          }
                        },
                        child: const Text('أضف للسلة'),
                      ),
                    ],
                  ],
                ),
              ),
            ),
        ],
      ),
      bottomNavigationBar: onCart == null
          ? null
          : PageAction(
              label: _added > 0 ? 'عرض السلة ($_added)' : 'عرض السلة',
              onPressed: onCart,
            ),
    );
  }
}

class CountControl extends StatelessWidget {
  const CountControl({super.key, required this.count, required this.onChange});
  final int count;
  final ValueChanged<int> onChange;

  @override
  Widget build(BuildContext context) => Row(
    mainAxisSize: MainAxisSize.min,
    children: [
      IconButton.outlined(
        tooltip: 'زيادة الكمية',
        color: blue,
        onPressed: count < 99 ? () => onChange(count + 1) : null,
        icon: const Icon(Icons.add, size: 19),
      ),
      Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8),
        child: Text('$count', style: subheading),
      ),
      IconButton.outlined(
        tooltip: 'تقليل الكمية',
        color: blue,
        onPressed: count > 1 ? () => onChange(count - 1) : null,
        icon: const Icon(Icons.remove, size: 19),
      ),
    ],
  );
}

class CartView extends StatefulWidget {
  const CartView({
    super.key,
    required this.cart,
    required this.isDemo,
    required this.onShop,
    required this.onPrescription,
    required this.onChange,
    required this.onCheckout,
  });
  final Map<DemoListing, int> cart;
  final bool isDemo;
  final VoidCallback onShop;
  final VoidCallback onPrescription;
  final void Function(DemoListing, int) onChange;
  final VoidCallback onCheckout;

  @override
  State<CartView> createState() => _CartViewState();
}

class _CartViewState extends State<CartView> {
  bool _delivery = true;

  @override
  Widget build(BuildContext context) {
    if (widget.cart.isEmpty) {
      return Column(
        children: [
          const Padding(
            padding: EdgeInsets.all(16),
            child: Text('السلة', style: heading),
          ),
          const Expanded(
            child: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.shopping_cart_outlined, color: blue, size: 56),
                  SizedBox(height: 14),
                  Text('السلة فاضية', style: subheading),
                  Text('تصفّح المنتجات للبدء.', style: bodyMuted),
                ],
              ),
            ),
          ),
          PageAction(
            label: 'ابدأ التسوق',
            onPressed: widget.onShop,
            secondary: widget.isDemo
                ? OutlinedButton(
                    onPressed: widget.onPrescription,
                    child: const Text('ارفع روشتة'),
                  )
                : null,
          ),
        ],
      );
    }
    final pharmacy = widget.cart.keys.first.pharmacy;
    final subtotal = widget.cart.entries.fold(
      0,
      (sum, entry) => sum + entry.key.price * entry.value,
    );
    final fee = _delivery ? 15 : 0;
    return Column(
      children: [
        const Padding(
          padding: EdgeInsets.all(12),
          child: Text('السلة', style: heading),
        ),
        Expanded(
          child: ListView(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            children: [
              Text('سلة تجريبية من ${pharmacy.label}', style: bodyMuted),
              for (final entry in widget.cart.entries)
                Padding(
                  padding: const EdgeInsets.only(top: 8),
                  child: Panel(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                entry.key.item.name,
                                style: subheading,
                              ),
                            ),
                            Text(
                              egp(entry.value * entry.key.price),
                              style: subheading,
                            ),
                          ],
                        ),
                        Text(
                          '${egp(entry.key.price)} للعبوة',
                          style: bodyMuted,
                        ),
                        Wrap(
                          spacing: 10,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            CountControl(
                              count: entry.value,
                              onChange: (count) =>
                                  widget.onChange(entry.key, count),
                            ),
                            TextButton(
                              onPressed: () => widget.onChange(entry.key, 0),
                              child: const Text('حذف'),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              const SizedBox(height: 12),
              SegmentedButton<bool>(
                showSelectedIcon: false,
                segments: const [
                  ButtonSegment(value: true, label: Text('توصيل')),
                  ButtonSegment(
                    value: false,
                    label: Text('استلام من الصيدلية'),
                  ),
                ],
                selected: {_delivery},
                onSelectionChanged: (values) =>
                    setState(() => _delivery = values.first),
              ),
              const SizedBox(height: 12),
              Panel(
                child: Column(
                  children: [
                    _line('المنتجات', subtotal),
                    _line('التوصيل', fee),
                    const Divider(),
                    _line('الإجمالي', subtotal + fee),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'دفع عند الاستلام · طلب تجريبي',
                style: bodyMuted,
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
        PageAction(
          label: 'تأكيد الطلب التجريبي · ${egp(subtotal + fee)}',
          onPressed: widget.onCheckout,
        ),
      ],
    );
  }

  Widget _line(String label, int amount) => Row(
    children: [
      Expanded(child: Text(label)),
      Text(egp(amount), style: subheading),
    ],
  );
}

class PrescriptionPreview extends StatefulWidget {
  const PrescriptionPreview({super.key});

  @override
  State<PrescriptionPreview> createState() => _PrescriptionPreviewState();
}

class _PrescriptionPreviewState extends State<PrescriptionPreview> {
  bool _selected = false;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('رفع الروشتة')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Text('تجربة شاشة رفع الروشتة بصورة نموذجية.', style: bodyMuted),
        const SizedBox(height: 12),
        OutlinedButton(
          onPressed: () => setState(() => _selected = !_selected),
          style: OutlinedButton.styleFrom(
            minimumSize: const Size(0, 210),
            backgroundColor: Colors.white,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(
                _selected
                    ? Icons.check_circle_outline
                    : Icons.add_a_photo_outlined,
                size: 38,
              ),
              const SizedBox(height: 10),
              Text(
                _selected ? 'تم اختيار الصورة النموذجية' : 'اختَر صورة نموذجية',
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        const Panel(
          child: Text(
            'هذه الشاشة لا ترسل صورًا. استخدم النموذج لتجربة خطوات الواجهة.',
            style: bodyMuted,
          ),
        ),
      ],
    ),
    bottomNavigationBar: PageAction(
      label: 'متابعة التجربة',
      onPressed: !_selected
          ? null
          : () {
              ScaffoldMessenger.of(context).showSnackBar(
                const SnackBar(content: Text('تمت تجربة الخطوة محليًا.')),
              );
              Navigator.of(context).pop();
            },
    ),
  );
}

class OrderConfirmation extends StatelessWidget {
  const OrderConfirmation({
    super.key,
    required this.number,
    required this.onHome,
  });
  final int number;
  final VoidCallback onHome;

  @override
  Widget build(BuildContext context) => Scaffold(
    body: SafeArea(
      child: Center(
        child: Padding(
          padding: const EdgeInsets.all(22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const CircleAvatar(
                radius: 38,
                backgroundColor: pale,
                foregroundColor: blue,
                child: Icon(Icons.check, size: 40),
              ),
              const SizedBox(height: 18),
              const Text(
                'تم تأكيد طلبك التجريبي',
                style: heading,
                textAlign: TextAlign.center,
              ),
              Text('رقم الطلب $number', style: bodyMuted),
            ],
          ),
        ),
      ),
    ),
    bottomNavigationBar: PageAction(
      label: 'تتبّع الطلب',
      onPressed: () => Navigator.of(context).push(
        MaterialPageRoute<void>(builder: (_) => TrackingScreen(number: number)),
      ),
      secondary: OutlinedButton(
        onPressed: onHome,
        child: const Text('العودة للرئيسية'),
      ),
    ),
  );
}

class TrackingScreen extends StatelessWidget {
  const TrackingScreen({super.key, required this.number});
  final int number;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('تتبّع الطلب')),
    body: ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Text('طلب تجريبي رقم $number', style: subheading),
        const SizedBox(height: 10),
        const Panel(
          color: Color(0xffc8d8e8),
          child: SizedBox(
            height: 160,
            child: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.map_outlined, color: blue, size: 42),
                  Text('معاينة خريطة التوصيل', style: bodyMuted),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(height: 12),
        const Panel(
          child: Column(
            children: [
              ListTile(
                title: Text('تم استلام الطلب'),
                leading: Icon(Icons.check_circle, color: blue),
              ),
              ListTile(
                title: Text('الصيدلية جهّزت الطلب'),
                leading: Icon(Icons.circle_outlined),
              ),
              ListTile(
                title: Text('في الطريق إليك'),
                leading: Icon(Icons.circle_outlined),
              ),
              ListTile(
                title: Text('تم التسليم'),
                leading: Icon(Icons.circle_outlined),
              ),
            ],
          ),
        ),
      ],
    ),
  );
}
