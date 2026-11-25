import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';
import 'pharmacy_preview.dart';
import 'shop_demo.dart';

class ShopScreen extends StatefulWidget {
  const ShopScreen({
    super.key,
    required this.userName,
    required this.onExit,
    this.isGuest = false,
    this.api,
  });
  final String userName;
  final VoidCallback onExit;
  final AuthApi? api;
  final bool isGuest;

  @override
  State<ShopScreen> createState() => _ShopScreenState();
}

class _ShopScreenState extends State<ShopScreen> {
  static const _categories = [
    ('أدوية', 'medicine', Icons.medication_outlined),
    ('فيتامينات', 'supplement', Icons.spa_outlined),
    ('عناية', 'cosmetic', Icons.water_drop_outlined),
    ('أطفال', 'children', Icons.child_care_outlined),
  ];
  final _search = TextEditingController();
  final _searchFocus = FocusNode();
  final _homeScroll = ScrollController();
  final _items = <CatalogItem>[];
  final _cart = <DemoListing, int>{};
  final _orders = <int>[];
  int _tab = 0;
  int _page = 0;
  bool _hasMore = false;
  bool _loading = false;
  bool _showSpinner = false;
  bool _loadFailed = false;
  bool _staged = false;
  bool _searchActive = false;
  bool _searchEdited = false;
  Timer? _searchDelay;
  Timer? _spinnerDelay;
  int _queryVersion = 0;
  String? _category;
  bool get _demo => widget.api == null;
  int get _quantity => _cart.values.fold(0, (sum, quantity) => sum + quantity);

  @override
  void initState() {
    super.initState();
    _searchFocus.addListener(() {
      if (_searchFocus.hasFocus && !_searchActive) {
        setState(() => _searchActive = true);
      }
    });
    if (!_demo) _loadCatalog();
  }

  @override
  void dispose() {
    _searchDelay?.cancel();
    _spinnerDelay?.cancel();
    _searchFocus.dispose();
    _homeScroll.dispose();
    _search.dispose();
    super.dispose();
  }

  Future<void> _loadCatalog({bool delaySpinner = false}) async {
    if (_loading) return;
    setState(() {
      _loading = true;
      _showSpinner = !delaySpinner;
      _loadFailed = false;
    });
    final version = _queryVersion;
    final page = _page + 1;
    final query = _search.text.trim();
    if (delaySpinner) {
      _spinnerDelay = Timer(const Duration(seconds: 1), () {
        if (mounted && version == _queryVersion && _loading) {
          setState(() => _showSpinner = true);
        }
      });
    }
    try {
      final api = widget.api!;
      var staged = _staged;
      var result = staged
          ? await api.stagedCatalogPage(page, query: query)
          : await api.catalogPage(page, query: query);
      if (!mounted || version != _queryVersion) return;
      if (page == 1 &&
          !staged &&
          query.isEmpty &&
          (result['data'] as List).isEmpty &&
          const bool.fromEnvironment('ENABLE_STAGED_CATALOG_PREVIEW')) {
        result = await api.stagedCatalogPage(1);
        staged = true;
      }
      final products = (result['data'] as List<dynamic>)
          .cast<Map<String, dynamic>>()
          .map(staged ? CatalogItem.fromStaged : CatalogItem.fromJson)
          .toList();
      if (!mounted || version != _queryVersion) return;
      setState(() {
        _staged = staged;
        if (page == 1) _items.clear();
        _items.addAll(products);
        _page = page;
        _hasMore = (result['links'] as Map<String, dynamic>)['next'] != null;
      });
    } catch (_) {
      if (mounted && version == _queryVersion) {
        setState(() => _loadFailed = true);
      }
    } finally {
      if (mounted && version == _queryVersion) {
        _spinnerDelay?.cancel();
        setState(() {
          _loading = false;
          _showSpinner = false;
        });
      }
    }
  }

  void _searchChanged(String _) {
    _searchEdited = true;
    if (_demo) {
      setState(() {});
      return;
    }
    _searchDelay?.cancel();
    _spinnerDelay?.cancel();
    _queryVersion++;
    setState(() {
      _page = 0;
      _hasMore = false;
      _loadFailed = false;
      _loading = true;
      _showSpinner = false;
    });
    _searchDelay = Timer(const Duration(milliseconds: 500), () {
      _loading = false;
      unawaited(_loadCatalog(delaySpinner: true));
    });
  }

  void _closeSearch() {
    _searchFocus.unfocus();
    _search.clear();
    if (_homeScroll.hasClients) _homeScroll.jumpTo(0);
    final reload = !_demo && _searchEdited;
    if (reload) {
      _searchDelay?.cancel();
      _spinnerDelay?.cancel();
      _queryVersion++;
    }

    setState(() {
      _tab = 0;
      _searchActive = false;
      _searchEdited = false;
      if (reload) {
        _items.clear();
        _page = 0;
        _hasMore = false;
        _loading = false;
        _showSpinner = false;
      }
    });

    if (reload) unawaited(_loadCatalog());
  }

  void _open(Widget page) =>
      Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));

  void _message(String text) =>
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));

  void _openProduct(CatalogItem item) {
    final demoOffers = demoOffersFor(item);
    final offers = demoOffers.isEmpty && kDebugMode
        ? simulatedOffersFor(item)
        : demoOffers;
    _open(
      ProductScreen(
        item: item,
        lowestDemoPrice: demoOffers.firstOrNull?.price,
        onCompare: (quantity) =>
            _compare(item, quantity, offers, canOrder: demoOffers.isNotEmpty),
      ),
    );
  }

  void _openPharmacy(DemoPharmacy pharmacy) =>
      _open(PharmacyPreviewScreen(pharmacy: pharmacy, onProduct: _openProduct));

  void _compare(
    CatalogItem item,
    int quantity,
    List<DemoListing> offers, {
    required bool canOrder,
  }) {
    _open(
      CompareScreen(
        item: item,
        offers: offers,
        quantity: quantity,
        onAdd: canOrder ? (offer) => _addToDemoCart(offer, quantity) : null,
        onCart: canOrder
            ? () {
                Navigator.of(context).popUntil((route) => route.isFirst);
                setState(() => _tab = 2);
              }
            : null,
      ),
    );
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
    body: SafeArea(
      bottom: false,
      child: switch (_tab) {
        1 => _orderList(),
        2 => _cartView(),
        3 => _account(),
        _ => _home(),
      },
    ),
    bottomNavigationBar: SafeArea(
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
          selectedIndex: _tab,
          onDestinationSelected: (index) {
            if (index == 0 && _searchActive) {
              _closeSearch();
            } else {
              setState(() => _tab = index);
            }
          },
          destinations: [
            const NavigationDestination(
              icon: Icon(Icons.home_outlined),
              selectedIcon: Icon(Icons.home, color: blue),
              label: 'الرئيسية',
            ),
            const NavigationDestination(
              icon: Icon(Icons.receipt_long_outlined),
              label: 'الطلبات',
            ),
            NavigationDestination(
              icon: Badge(
                isLabelVisible: _quantity > 0,
                label: Text('$_quantity'),
                child: const Icon(Icons.shopping_cart_outlined),
              ),
              label: 'السلة',
            ),
            const NavigationDestination(
              icon: Icon(Icons.person_outline_rounded),
              label: 'حسابي',
            ),
          ],
        ),
      ),
    ),
  );

  Widget _home() {
    final search = _search.text.trim().toLowerCase();
    final showPreview =
        (_demo || kDebugMode) && !_searchActive && _category == null;
    final items = (_demo ? demoItems : _items)
        .where(
          (item) =>
              (_category == null || item.type == _category) &&
              !(showPreview && featuredDemoItems.contains(item)) &&
              (!_demo ||
                  '${item.name} ${item.subtitle}'.toLowerCase().contains(
                    search,
                  )),
        )
        .toList();
    return ListView(
      controller: _homeScroll,
      padding: const EdgeInsets.all(16),
      children: [
        if (_demo)
          const Row(
            children: [
              Icon(Icons.location_on_outlined, size: 20, color: blue),
              SizedBox(width: 6),
              Expanded(
                child: Text('التوصيل إلى عنوان تجريبي', style: bodyMuted),
              ),
              Text('نسخة تجريبية', style: bodyMuted),
            ],
          ),
        const SizedBox(height: 6),
        if (_searchActive)
          Row(
            children: [
              BackButton(onPressed: _closeSearch),
              const Expanded(child: Text('البحث', style: heading)),
            ],
          )
        else
          const Text('محتاج إيه النهاردة؟', style: heading),
        if (_staged)
          const Text(
            'معاينة محلية · بيانات مستوردة قيد المراجعة',
            style: bodyMuted,
          ),
        const SizedBox(height: 12),
        TextField(
          controller: _search,
          focusNode: _searchFocus,
          maxLength: 100,
          onChanged: _searchChanged,
          decoration: const InputDecoration(
            prefixIcon: Icon(Icons.search_rounded),
            hintText: 'ابحث عن دواء أو منتج صحي',
            counterText: '',
          ),
        ),
        if (showPreview) ...[
          const SizedBox(height: 16),
          PharmacyPreview(onPharmacy: _openPharmacy, onProduct: _openProduct),
        ],
        if (_demo) ...[
          const SizedBox(height: 14),
          Panel(
            color: blue,
            child: Row(
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'ارفع الروشتة',
                        style: TextStyle(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                          fontSize: 16,
                        ),
                      ),
                      Text(
                        'جرّب الخطوات بصورة نموذجية.',
                        style: TextStyle(color: Colors.white),
                      ),
                    ],
                  ),
                ),
                FilledButton(
                  style: FilledButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: blue,
                  ),
                  onPressed: () => _open(const PrescriptionPreview()),
                  child: const Text('رفع'),
                ),
              ],
            ),
          ),
          if (_orders.isNotEmpty) ...[
            const SizedBox(height: 10),
            Panel(
              child: ListTile(
                contentPadding: EdgeInsets.zero,
                title: const Text('تتبّع طلبك التجريبي', style: subheading),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => _open(TrackingScreen(number: _orders.last)),
              ),
            ),
          ],
        ],
        const SizedBox(height: 18),
        if (!_staged)
          Row(
            children: [
              const Expanded(child: Text('الأقسام', style: subheading)),
              TextButton(
                onPressed: _category == null
                    ? null
                    : () => setState(() => _category = null),
                child: const Text('عرض الكل'),
              ),
            ],
          ),
        if (!_staged)
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final (label, type, icon) in _categories)
                if (_demo || type != 'children')
                  ChoiceChip(
                    showCheckmark: false,
                    avatar: Icon(icon, size: 17, color: blue),
                    label: Text(label),
                    selected: _category == type,
                    selectedColor: pale,
                    backgroundColor: Colors.white,
                    side: const BorderSide(color: border),
                    onSelected: (selected) =>
                        setState(() => _category = selected ? type : null),
                  ),
            ],
          ),
        const SizedBox(height: 16),
        Row(
          children: [
            const Expanded(child: Text('المنتجات', style: subheading)),
            if (_showSpinner && _page == 0)
              const SizedBox.square(
                dimension: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2,
                  semanticsLabel: 'جارٍ تحميل النتائج',
                ),
              ),
          ],
        ),
        const SizedBox(height: 8),
        for (final item in items)
          Padding(
            padding: const EdgeInsets.only(bottom: 8),
            child: Panel(
              padding: EdgeInsets.zero,
              child: ListTile(
                leading: item.imageUrl == null
                    ? const Icon(Icons.medication_outlined, color: blue)
                    : ClipRRect(
                        borderRadius: BorderRadius.circular(8),
                        child: Image.network(
                          item.imageUrl!,
                          width: 44,
                          height: 44,
                          fit: BoxFit.cover,
                          webHtmlElementStrategy:
                              WebHtmlElementStrategy.fallback,
                          errorBuilder: (_, _, _) => const Icon(
                            Icons.medication_outlined,
                            color: blue,
                          ),
                        ),
                      ),
                title: Text(item.name, style: subheading),
                subtitle: item.subtitle.isEmpty
                    ? null
                    : Text(item.subtitle, style: bodyMuted),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => _openProduct(item),
              ),
            ),
          ),
        if (items.isEmpty && !_loading && !_loadFailed)
          Panel(
            child: Text(
              search.isEmpty
                  ? 'لا توجد منتجات منشورة هنا بعد.'
                  : 'لم نجد نتيجة للبحث.',
              style: bodyMuted,
            ),
          ),
        if (_showSpinner && _page > 0)
          const Center(child: CircularProgressIndicator()),
        if (_loadFailed)
          TextButton(
            onPressed: _loadCatalog,
            child: const Text('تعذّر تحميل المنتجات. حاول مرة أخرى'),
          ),
        if (_hasMore && !_loading && !_loadFailed)
          OutlinedButton(
            onPressed: _loadCatalog,
            child: const Text('عرض المزيد'),
          ),
      ],
    );
  }

  Widget _cartView() => CartView(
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

  Widget _orderList() => ListView(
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
            child: ListTile(
              title: Text('طلب تجريبي رقم $number'),
              subtitle: const Text('تم استلام الطلب'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => _open(TrackingScreen(number: number)),
            ),
          ),
        ),
    ],
  );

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
          title: const Text('المساعدة'),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => _message(
            _demo
                ? 'هذه نسخة تجربة للواجهات.'
                : 'يمكنك تصفح المنتجات المنشورة في الكتالوج.',
          ),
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
