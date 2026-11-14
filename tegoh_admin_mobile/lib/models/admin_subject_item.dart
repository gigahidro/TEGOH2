class AdminSubjectItem {
  final int id;
  final String name;
  final String slug;
  final String? category;
  final bool isActive;

  AdminSubjectItem({
    required this.id,
    required this.name,
    required this.slug,
    this.category,
    required this.isActive,
  });

  factory AdminSubjectItem.fromJson(Map<String, dynamic> json) {
    return AdminSubjectItem(
      id: json['id'] is int ? json['id'] : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      name: json['name']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      category: json['category']?.toString(),
      isActive: json['is_active'] == true || json['is_active'] == 1 || json['is_active'] == '1',
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'slug': slug,
      'category': category,
      'is_active': isActive,
    };
  }
}
