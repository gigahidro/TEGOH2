class AdminDistrictItem {
  final int id;
  final String province;
  final String city;
  final String districtName;
  final bool isActive;

  AdminDistrictItem({
    required this.id,
    required this.province,
    required this.city,
    required this.districtName,
    required this.isActive,
  });

  factory AdminDistrictItem.fromJson(Map<String, dynamic> json) {
    return AdminDistrictItem(
      id: json['id'] is int ? json['id'] : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      province: json['province']?.toString() ?? 'Jawa Timur',
      city: json['city']?.toString() ?? '',
      districtName: json['district_name']?.toString() ?? '',
      isActive: json['is_active'] == true || json['is_active'] == 1 || json['is_active'] == '1',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'province': province,
      'city': city,
      'district_name': districtName,
      'is_active': isActive,
    };
  }
}
