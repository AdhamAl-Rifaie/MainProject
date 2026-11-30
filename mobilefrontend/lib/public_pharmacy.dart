import 'package:flutter/material.dart';

import 'app_theme.dart';

class PublicPharmacy {
  const PublicPharmacy({
    required this.id,
    required this.name,
    required this.address,
    this.city,
    this.imageUrl,
    this.distanceKm,
    this.activeOffers,
  });

  factory PublicPharmacy.fromJson(Map<String, dynamic> pharmacy) =>
      PublicPharmacy(
        id: pharmacy['id'] as int,
        name: pharmacy['name'] as String,
        address: pharmacy['address'] as String,
        city: pharmacy['city'] as String?,
        imageUrl: pharmacy['image_url'] as String?,
        distanceKm: pharmacy['distance_km'] as num?,
        activeOffers: pharmacy['active_offers_count'] as int?,
      );

  final int id;
  final String name;
  final String address;
  final String? city;
  final String? imageUrl;
  final num? distanceKm;
  final int? activeOffers;

  String get location =>
      [address, ?city].where((part) => part.isNotEmpty).join(' · ');
}

class PharmacyPhoto extends StatelessWidget {
  const PharmacyPhoto({super.key, this.url});

  final String? url;

  @override
  Widget build(BuildContext context) {
    const fallback = ColoredBox(
      color: pale,
      child: Center(child: Icon(Icons.local_pharmacy_outlined, color: blue)),
    );
    final image = url;
    return image == null
        ? fallback
        : Image.network(
            image,
            fit: BoxFit.cover,
            excludeFromSemantics: true,
            errorBuilder: (_, _, _) => fallback,
          );
  }
}
