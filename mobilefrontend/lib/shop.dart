import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';
import 'marketplace_home.dart';
import 'medicine_search.dart';
import 'offer_comparison.dart';
import 'pharmacy_directory.dart';
import 'pharmacy_preview.dart';
import 'pickup_orders.dart';
import 'prescription_requests.dart';
import 'public_pharmacy.dart';
import 'shop_demo.dart';
import 'support.dart';

class ShopScreen extends StatefulWidget {
  const ShopScreen({
    super.key,
    required this.userName,
    required this.onExit,
    this.onAccountSecurity,
    this.isGuest = false,
    this.api,
    this.token,
    this.includeImportedSearch = false,
    this.enablePrescriptions = false,
  });
  final String userName;
  final VoidCallback onExit;
  final VoidCallback? onAccountSecurity;
  final AuthApi? api;
  final String? token;
  final bool isGuest;
  final bool includeImportedSearch;
  final bool enablePrescriptions;

  @override
  State<ShopScreen> createState() => _ShopScreenState();
}

class _ShopScreenState extends State<ShopScreen> {
  final _cart = <DemoListing, int>{};
  final _pickupCart = PickupCart();
  final _orders = <int>[];
  int _tab = 0;
  bool _submittingPickup = false;

  bool get _demo => widget.api == null;
  bool get _canSendPrescription =>
      widget.enablePrescriptions && widget.api != null && widget.token != null;
  int get _quantity =>
      _cart.values.fold(0, (sum, quantity) => sum + quantity) +
      _pickupCart.quantity;
  void _open(Widget page) =>
      Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));

  void _message(String text) =>
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));

  void _openProduct(CatalogItem item) {
    if (item.drugEyePrice != null) {
      _open(ProductScreen(item: item));
      return;
    }

    final demoOffers = demoOffersFor(item);
    _open(
      ProductScreen(
        item: item,
        lowestDemoPrice: demoOffers.firstOrNull?.price,
        onCompare: (quantity) => _compare(item, quantity, demoOffers),
      ),
    );
  }

  void _openPharmacy(DemoPharmacy pharmacy) =>
      _open(PharmacyPreviewScreen(pharmacy: pharmacy, onProduct: _openProduct));

  void _search([String? productType]) => _open(
    MedicineSearchScreen(
      api: widget.api,
      includeImported: widget.includeImportedSearch,
      onProduct: _openProduct,
      initialProductType: productType,
    ),
  );

  void _openDirectory() {
    final api = widget.api;
    if (api != null) {
      _open(PharmacyDirectoryScreen(api: api, onProduct: _openProduct));
      return;
    }
    final pharmacies = DemoPharmacy.values.toList()
      ..sort((a, b) => a.distanceKm.compareTo(b.distanceKm));
    _open(
      Scaffold(
        appBar: AppBar(title: const Text('صيدليات قريبة')),
        body: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            for (final pharmacy in pharmacies)
              ListTile(
                title: Text(pharmacy.label),
                subtitle: Text(pharmacy.locationLabel, style: bodyMuted),
                onTap: () => _openPharmacy(pharmacy),
              ),
          ],
        ),
      ),
    );
  }

  Future<void> _trackHomeOrder(int orderId) => Navigator.of(context).push<void>(
    MaterialPageRoute(
      builder: (_) {
        if ((widget.api, widget.token) case (final api?, final token?)) {
          return PickupTrackingScreen(api: api, token: token, orderId: orderId);
        }
        return TrackingScreen(number: orderId);
      },
    ),
  );

  void _prescriptions() =>
      _open(PrescriptionRequestsScreen(api: widget.api!, token: widget.token!));

  void _choosePrescriptionPharmacy() => _open(
    PharmacyDirectoryScreen(
      api: widget.api!,
      onProduct: _openProduct,
      onSelect: _sendPrescription,
    ),
  );

  Future<void> _sendPrescription(PublicPharmacy pharmacy) async {
    final navigator = Navigator.of(context);
    final sent = await navigator.push<bool>(
      MaterialPageRoute(
        builder: (_) => SubmitPrescriptionScreen(
          api: widget.api!,
          token: widget.token!,
          pharmacy: pharmacy,
        ),
      ),
    );
    if (!mounted || sent != true) return;
    navigator.popUntil((route) => route.isFirst);
    setState(() => _tab = 1);
    _prescriptions();
  }

  void _compare(CatalogItem item, int quantity, List<DemoListing> demoOffers) {
    final api = widget.api;
    final productId = item.canonicalId;
    if (api != null && productId != null) {
      final canOrder = widget.token != null;
      _open(
        LiveCompareScreen(
          item: item,
          productId: productId,
          api: api,
          onAdd: canOrder ? _addPickupOffer : null,
          onCart: canOrder ? _goToCart : null,
        ),
      );
      return;
    }

    final canOrder = demoOffers.isNotEmpty;
    _open(
      CompareScreen(
        item: item,
        offers: demoOffers.isEmpty && kDebugMode
            ? simulatedOffersFor(item)
            : demoOffers,
        quantity: quantity,
        onAdd: canOrder ? (offer) => _addToDemoCart(offer, quantity) : null,
        onCart: canOrder ? _goToCart : null,
      ),
    );
  }

  void _goToCart() {
    ScaffoldMessenger.of(context).removeCurrentSnackBar();
    Navigator.of(context).popUntil((route) => route.isFirst);
    setState(() => _tab = 2);
  }

  void _addPickupOffer(PickupOffer offer) {
    if (_submittingPickup) return;
    if (!_pickupCart.isEmpty &&
        _pickupCart.pharmacyOffer.pharmacyId != offer.pharmacyId) {
      _message('اختَر نفس صيدلية السلة أو أفرغ السلة أولًا.');
      return;
    }
    final count = _pickupCart.count(offer.listingId);
    if (count >= 99 || (count == 0 && _pickupCart.lines.length >= 30)) {
      _message('وصلت السلة إلى الحد الأقصى للكمية.');
      return;
    }
    setState(() => _pickupCart.update(offer, count + 1));
    _message('تمت الإضافة للسلة');
  }

  Future<void> _checkoutPickup() async {
    final api = widget.api;
    final token = widget.token;
    if (_submittingPickup ||
        _pickupCart.isEmpty ||
        api == null ||
        token == null) {
      return;
    }

    setState(() => _submittingPickup = true);
    try {
      final result = await api.placePickupOrder(
        token,
        pharmacyId: _pickupCart.pharmacyOffer.pharmacyId,
        checkoutKey: _pickupCart.checkoutKey,
        items: _pickupCart.items,
      );
      if (!mounted) return;
      final id = result['data']['id'] as int;
      setState(() {
        _pickupCart.clear();
        _tab = 1;
      });
      _open(PickupTrackingScreen(api: api, token: token, orderId: id));
    } on AuthFailure catch (error) {
      if (!mounted) return;
      _message(
        error.statusCode == 409
            ? 'تغيّر السعر أو التوفر. راجع عروض الصيدلية ثم حاول مرة أخرى.'
            : 'تعذّر إرسال الطلب. حاول مرة أخرى.',
      );
    } catch (_) {
      if (mounted) _message('تعذّر إرسال الطلب. حاول مرة أخرى.');
    } finally {
      if (mounted) setState(() => _submittingPickup = false);
    }
  }

  bool _addToDemoCart(DemoListing offer, int quantity) {
    if (_cart.isNotEmpty && _cart.keys.first.pharmacy != offer.pharmacy) {
      _message('اختَر نفس صيدلية السلة أو أفرغ السلة أولًا.');
      return false;
    }
    final newCount = (_cart[offer] ?? 0) + quantity;
    if (newCount > 99) {
      _message('الحد الأقصى ٩٩ عبوة للمنتج الواحد.');
      return false;
    }
    setState(() => _cart[offer] = newCount);
    return true;
  }

  void _checkout() {
    final number = 1001 + _orders.length;
    setState(() {
      _orders.add(number);
      _cart.clear();
      _tab = 1;
    });
    _open(
      OrderConfirmation(
        number: number,
        onHome: () {
          Navigator.of(context).pop();
          setState(() => _tab = 0);
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: _tab == 2
        ? AppBar(leading: BackButton(onPressed: () => setState(() => _tab = 0)))
        : null,
    body: SafeArea(
      bottom: false,
      child: switch (_tab) {
        1 => _orderList(),
        2 => _cartView(),
        3 => _account(),
        _ => _home(),
      },
    ),
    bottomNavigationBar: _tab == 2
        ? null
        : SafeArea(
            top: false,
            child: Container(
              margin: const EdgeInsets.fromLTRB(14, 4, 14, 10),
              clipBehavior: Clip.antiAlias,
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: border),
              ),
              child: NavigationBar(
                height: 64,
                backgroundColor: Colors.white,
                indicatorColor: pale,
                selectedIndex: _tab == 1 ? 2 : _tab,
                onDestinationSelected: (index) {
                  if (index == 1) {
                    _search();
                  } else {
                    setState(() => _tab = index == 2 ? 1 : index);
                  }
                },
                destinations: const [
                  NavigationDestination(
                    icon: Icon(Icons.home_outlined),
                    selectedIcon: Icon(Icons.home, color: blue),
                    label: 'الرئيسية',
                  ),
                  NavigationDestination(
                    icon: Icon(Icons.search_rounded),
                    label: 'البحث',
                  ),
                  NavigationDestination(
                    icon: Icon(Icons.receipt_long_outlined),
                    label: 'طلباتي',
                  ),
                  NavigationDestination(
                    icon: Icon(Icons.person_outline_rounded),
                    label: 'حسابي',
                  ),
                ],
              ),
            ),
          ),
  );

  Widget _home() => MarketplaceHome(
    api: widget.api,
    token: widget.token,
    demoOrderId: _orders.lastOrNull,
    cartQuantity: _quantity,
    onPrescription: _demo
        ? () => _open(const PrescriptionPreview())
        : _canSendPrescription
        ? _choosePrescriptionPharmacy
        : null,
    onSearch: _search,
    onDirectory: _openDirectory,
    onPharmacy: (pharmacy) => _open(
      PharmacyProductsScreen(
        api: widget.api!,
        pharmacy: pharmacy,
        onProduct: _openProduct,
      ),
    ),
    onDemoPharmacy: _openPharmacy,
    onProduct: _openProduct,
    onCart: _goToCart,
    onOrders: () => setState(() => _tab = 1),
    onTrack: _trackHomeOrder,
  );
  Widget _cartView() {
    if (!_pickupCart.isEmpty) {
      return PickupCartView(
        cart: _pickupCart,
        submitting: _submittingPickup,
        onChange: (offer, quantity) =>
            setState(() => _pickupCart.update(offer, quantity)),
        onSubmit: _checkoutPickup,
      );
    }
    return CartView(
      cart: _cart,
      isDemo: _demo,
      onShop: () => setState(() => _tab = 0),
      onPrescription: () => _open(const PrescriptionPreview()),
      onChange: (listing, quantity) => setState(() {
        if (quantity <= 0) {
          _cart.remove(listing);
        } else {
          _cart[listing] = quantity;
        }
      }),
      onCheckout: _checkout,
    );
  }

  Widget _orderList() {
    if ((widget.api, widget.token) case (final api?, final token?)) {
      return PickupOrdersTab(
        api: api,
        token: token,
        onPrescriptions: _canSendPrescription ? _prescriptions : null,
      );
    }
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Text('الطلبات', style: heading),
        const SizedBox(height: 12),
        if (_orders.isEmpty)
          const Panel(child: Text('لا توجد طلبات بعد.', style: bodyMuted)),
        for (final number in _orders.reversed)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Panel(
              padding: EdgeInsets.zero,
              child: Column(
                children: [
                  ListTile(
                    title: Text('طلب تجريبي رقم $number'),
                    subtitle: const Text('تم استلام الطلب'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () => _open(TrackingScreen(number: number)),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(12, 0, 12, 10),
                    child: Align(
                      alignment: AlignmentDirectional.centerEnd,
                      child: OrderSupportButton(orderId: number),
                    ),
                  ),
                ],
              ),
            ),
          ),
      ],
    );
  }

  Widget _account() => ListView(
    padding: const EdgeInsets.all(16),
    children: [
      const Text('حسابي', style: heading),
      const SizedBox(height: 14),
      Panel(
        child: Row(
          children: [
            const CircleAvatar(
              backgroundColor: pale,
              foregroundColor: blue,
              child: Icon(Icons.person_outline),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Text(
                widget.userName,
                style: subheading,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
      const SizedBox(height: 8),
      Panel(
        padding: EdgeInsets.zero,
        child: ListTile(
          title: const Text('طلباتي السابقة'),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => setState(() => _tab = 1),
        ),
      ),
      const SizedBox(height: 8),
      if (widget.onAccountSecurity != null) ...[
        Panel(
          padding: EdgeInsets.zero,
          child: ListTile(
            title: const Text('أمان الحساب'),
            trailing: const Icon(Icons.chevron_right),
            onTap: widget.onAccountSecurity,
          ),
        ),
        const SizedBox(height: 8),
      ],
      const Panel(
        padding: EdgeInsets.zero,
        child: ListTile(
          title: Text('اللغة'),
          trailing: Text('العربية', style: bodyMuted),
        ),
      ),
      const SizedBox(height: 8),
      Panel(
        padding: EdgeInsets.zero,
        child: ListTile(
          title: const Text('المساعدة والدعم'),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => _open(const SupportScreen()),
        ),
      ),
      const SizedBox(height: 8),
      Panel(
        padding: EdgeInsets.zero,
        child: ListTile(
          title: Text(
            _demo
                ? 'الخروج من التجربة'
                : widget.isGuest
                ? 'العودة للترحيب'
                : 'تسجيل الخروج',
            style: const TextStyle(
              color: Color(0xffb8382e),
              fontWeight: FontWeight.w700,
            ),
          ),
          onTap: widget.onExit,
        ),
      ),
    ],
  );
}
