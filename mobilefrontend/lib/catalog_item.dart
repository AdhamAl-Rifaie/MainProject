class CatalogItem {
  const CatalogItem(
    this.name,
    this.subtitle,
    this.type, {
    this.description,
    this.imageUrl,
  });

  final String name;
  final String subtitle;
  final String type;
  final String? description;
  final String? imageUrl;

  factory CatalogItem.fromStaged(Map<String, dynamic> record) {
    final arabicName = record['arabic_name'] as String;
    return CatalogItem(
      arabicName.isEmpty ? record['name'] as String : arabicName,
      [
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
    );
  }
}
