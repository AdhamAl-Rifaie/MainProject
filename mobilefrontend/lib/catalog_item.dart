const catalogCategories = [
  ('أدوية', 'medicine'),
  ('فيتامينات', 'supplement'),
  ('عناية', 'cosmetic'),
  ('أم وطفل', 'children'),
];

class CatalogItem {
  const CatalogItem(
    this.name,
    this.subtitle,
    this.type, {
    this.description,
    this.imageUrl,
    this.canonicalId,
    this.drugEyePrice,
  });

  final String name;
  final String subtitle;
  final String type;
  final String? description;
  final String? imageUrl;
  final int? canonicalId;
  final String? drugEyePrice;

  factory CatalogItem.fromDrugEye(Map<String, dynamic> result) => CatalogItem(
    result['name'] as String,
    '',
    'medicine',
    drugEyePrice: result['price_as_listed'] as String,
  );

  factory CatalogItem.fromLocalSearch(Map<String, dynamic> result) {
    final product = result['product'] as Map<String, dynamic>;
    return switch (result['source']) {
      'published' => CatalogItem.fromJson(product),
      'imported' => CatalogItem.fromStaged(product),
      _ => throw const FormatException('Unknown catalog result source'),
    };
  }

  factory CatalogItem.fromStaged(Map<String, dynamic> record) {
    final arabicName = record['arabic_name'] as String;
    return CatalogItem(
      arabicName.isEmpty ? record['name'] as String : arabicName,
      [
        'مستورد · قيد المراجعة',
        if (arabicName.isNotEmpty) record['name'],
        record['company'],
      ].whereType<String>().where((value) => value.isNotEmpty).join(' · '),
      '',
      imageUrl: record['image_url'] as String,
    );
  }

  factory CatalogItem.fromJson(Map<String, dynamic> product) {
    final package = product['package_quantity']?.toString();
    final quantity = package != null && package.contains('.')
        ? package.replaceFirst(RegExp(r'\.?0+$'), '')
        : package;
    final unit = product['package_unit']?.toString();
    final manufacturer = product['manufacturer']?.toString();
    return CatalogItem(
      product['name'] as String,
      [
        if (quantity != null && unit != null) '$quantity $unit',
        if (manufacturer != null && manufacturer.isNotEmpty) manufacturer,
      ].join(' · '),
      product['product_type'] as String,
      description: product['description'] as String?,
      canonicalId: product['id'] as int?,
    );
  }
}
