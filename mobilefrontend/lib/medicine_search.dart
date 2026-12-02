import 'dart:async';

import 'package:flutter/material.dart';

import 'app_theme.dart';
import 'auth_api.dart';
import 'catalog_item.dart';
import 'demo_catalog.dart';

class MedicineSearchScreen extends StatefulWidget {
  const MedicineSearchScreen({
    super.key,
    required this.api,
    required this.includeImported,
    required this.onProduct,
  });

  final AuthApi? api;
  final bool includeImported;
  final ValueChanged<CatalogItem> onProduct;

  @override
  State<MedicineSearchScreen> createState() => _MedicineSearchScreenState();
}

class _MedicineSearchScreenState extends State<MedicineSearchScreen> {
  static const _categories = [
    ('أدوية', 'medicine'),
    ('فيتامينات', 'supplement'),
    ('عناية', 'cosmetic'),
    ('أطفال', 'children'),
  ];
  final _search = TextEditingController();
  final _results = <CatalogItem>[];
  final _drugEyeResults = <CatalogItem>[];
  Timer? _debounce;
  Timer? _spinnerDelay;
  int _requestVersion = 0;
  int _page = 0;
  bool _hasMore = false;
  bool _loading = false;
  bool _showSpinner = false;
  bool _failed = false;
  bool _browseStaged = false;
  bool _drugEyeLoading = false;
  bool _drugEyeFailed = false;
  String? _category;

  @override
  void initState() {
    super.initState();
    if (widget.api != null) _loadPage();
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _spinnerDelay?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _loadPage({bool delaySpinner = false}) async {
    final api = widget.api;
    if (api == null || _loading) return;

    final version = _requestVersion;
    final page = _page + 1;
    final query = _search.text.trim();
    final searchImported = widget.includeImported && query.isNotEmpty;
    var staged = _browseStaged && query.isEmpty && _category == null;
    setState(() {
      _loading = true;
      _showSpinner = !delaySpinner;
      _failed = false;
    });
    if (delaySpinner) {
      _spinnerDelay = Timer(const Duration(seconds: 1), () {
        if (mounted && version == _requestVersion && _loading) {
          setState(() => _showSpinner = true);
        }
      });
    }
    if (delaySpinner && query.runes.length >= 2) {
      unawaited(_loadDrugEye(api, query, version));
    }

    try {
      var response = await (searchImported
          ? api.localCatalogSearchPage(page, query)
          : staged
          ? api.stagedCatalogPage(page)
          : api.catalogPage(page, query: query, productType: _category));
      if (!mounted || version != _requestVersion) return;
      if (widget.includeImported &&
          !staged &&
          query.isEmpty &&
          _category == null &&
          page == 1 &&
          (response['data'] as List).isEmpty) {
        response = await api.stagedCatalogPage(page);
        staged = true;
      }
      final items = (response['data'] as List)
          .cast<Map<String, dynamic>>()
          .map(
            searchImported
                ? CatalogItem.fromLocalSearch
                : staged
                ? CatalogItem.fromStaged
                : CatalogItem.fromJson,
          )
          .toList();
      final links = response['links'] as Map<String, dynamic>;
      if (!mounted || version != _requestVersion) return;
      setState(() {
        if (query.isEmpty && _category == null) _browseStaged = staged;
        if (page == 1) _results.clear();
        _results.addAll(items);
        _page = page;
        _hasMore = links['next'] != null;
      });
    } catch (_) {
      if (mounted && version == _requestVersion) setState(() => _failed = true);
    } finally {
      if (mounted && version == _requestVersion) {
        _spinnerDelay?.cancel();
        setState(() {
          _loading = false;
          _showSpinner = false;
        });
      }
    }
  }

  Future<void> _loadDrugEye(AuthApi api, String query, int version) async {
    setState(() {
      _drugEyeLoading = true;
      _drugEyeFailed = false;
    });
    try {
      final response = await api.drugEyeSearch(query);
      final results = (response['data'] as List)
          .cast<Map<String, dynamic>>()
          .map(CatalogItem.fromDrugEye)
          .toList();
      if (!mounted || version != _requestVersion) return;
      setState(
        () => _drugEyeResults
          ..clear()
          ..addAll(results),
      );
    } catch (_) {
      if (mounted && version == _requestVersion) {
        setState(() => _drugEyeFailed = true);
      }
    } finally {
      if (mounted && version == _requestVersion) {
        setState(() => _drugEyeLoading = false);
      }
    }
  }

  void _restart({required bool debounce}) {
    _debounce?.cancel();
    _spinnerDelay?.cancel();
    _requestVersion++;
    setState(() {
      _page = 0;
      _hasMore = false;
      _loading = debounce && widget.api != null;
      _failed = false;
      _showSpinner = false;
      _drugEyeResults.clear();
      _drugEyeLoading = false;
      _drugEyeFailed = false;
    });
    if (widget.api == null) return;
    if (debounce) {
      _debounce = Timer(const Duration(milliseconds: 500), () {
        _loading = false;
        unawaited(_loadPage(delaySpinner: true));
      });
    } else {
      unawaited(_loadPage());
    }
  }

  Widget _resultTile(CatalogItem item) {
    void openProduct() => widget.onProduct(item);
    final price = item.drugEyePrice;
    final subtitle = price != null && price.isNotEmpty
        ? 'السعر المعروض: $price'
        : item.subtitle;
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Panel(
        padding: EdgeInsets.zero,
        child: ListTile(
          leading: _ProductThumbnail(url: item.imageUrl),
          title: Text(item.name, style: subheading),
          subtitle: subtitle.isEmpty ? null : Text(subtitle, style: bodyMuted),
          trailing: price == null
              ? const Icon(Icons.chevron_right)
              : TextButton(
                  onPressed: openProduct,
                  child: const Text('عرض السعر'),
                ),
          onTap: openProduct,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final query = _search.text.trim().toLowerCase();
    final api = widget.api;
    final items = widget.api == null
        ? demoItems.where(
            (item) =>
                (_category == null || item.type == _category) &&
                '${item.name} ${item.subtitle}'.toLowerCase().contains(query),
          )
        : _results;
    return Scaffold(
      appBar: AppBar(title: const Text('البحث')),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 760),
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 0),
                child: TextField(
                  controller: _search,
                  autofocus: true,
                  maxLength: 100,
                  onChanged: (_) {
                    _category = null;
                    _restart(debounce: true);
                  },
                  decoration: const InputDecoration(
                    prefixIcon: Icon(Icons.search_rounded),
                    hintText: 'ابحث عن دواء أو منتج صحي',
                    counterText: '',
                  ),
                ),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    if (query.isEmpty && !_browseStaged)
                      Wrap(
                        spacing: 8,
                        children: [
                          for (final (label, type) in _categories)
                            if (widget.api == null || type != 'children')
                              ChoiceChip(
                                label: Text(label),
                                showCheckmark: false,
                                selected: type == _category,
                                onSelected: (selected) {
                                  _category = selected ? type : null;
                                  _restart(debounce: false);
                                },
                              ),
                        ],
                      ),
                    if (_showSpinner)
                      const Center(
                        child: Padding(
                          padding: EdgeInsets.all(10),
                          child: SizedBox.square(
                            dimension: 22,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              semanticsLabel: 'جارٍ تحميل النتائج',
                            ),
                          ),
                        ),
                      ),
                    for (final item in items) _resultTile(item),
                    if (items.isEmpty &&
                        !_loading &&
                        !_failed &&
                        !_drugEyeLoading &&
                        !_drugEyeFailed &&
                        _drugEyeResults.isEmpty)
                      const Panel(
                        child: Text('لم نجد نتيجة للبحث.', style: bodyMuted),
                      ),
                    if (_failed)
                      TextButton(
                        onPressed: _loadPage,
                        child: const Text(
                          'تعذّر تحميل المنتجات. حاول مرة أخرى',
                        ),
                      ),
                    if (_hasMore && !_loading && !_failed)
                      OutlinedButton(
                        onPressed: _loadPage,
                        child: const Text('عرض المزيد'),
                      ),
                    if (api != null && query.runes.length >= 2) ...[
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 12),
                        child: Text('نتائج Drug Eye', style: subheading),
                      ),
                      if (_drugEyeLoading)
                        const Text('جارٍ البحث في Drug Eye…', style: bodyMuted)
                      else if (_drugEyeFailed)
                        TextButton(
                          onPressed: () => _loadDrugEye(
                            api,
                            _search.text.trim(),
                            _requestVersion,
                          ),
                          child: const Text(
                            'تعذّر البحث في Drug Eye. حاول مرة أخرى',
                          ),
                        )
                      else if (_drugEyeResults.isEmpty &&
                          !_loading &&
                          items.isNotEmpty)
                        const Text(
                          'لم نجد نتائج في Drug Eye.',
                          style: bodyMuted,
                        ),
                      for (final item in _drugEyeResults) _resultTile(item),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ProductThumbnail extends StatelessWidget {
  const _ProductThumbnail({this.url});

  final String? url;

  @override
  Widget build(BuildContext context) {
    const fallback = Icon(Icons.medication_outlined, color: blue);
    final image = url;
    if (image == null) return fallback;
    return ClipRRect(
      borderRadius: BorderRadius.circular(8),
      child: Image.network(
        image,
        width: 44,
        height: 44,
        fit: BoxFit.cover,
        webHtmlElementStrategy: WebHtmlElementStrategy.fallback,
        errorBuilder: (_, _, _) => fallback,
      ),
    );
  }
}
