class AdminUserItem {
  final String id;
  final String name;
  final String email;
  final String? phone;
  final String role; // STUDENT, TUTOR, ADMIN
  final String status; // ACTIVE, BANNED, SUSPENDED, PENDING
  final double walletBalance;
  final String? schoolName;
  final String? grade;
  final String? address;
  final String? university;
  final String? major;
  final double? hourlyRate;
  final String? createdAt;

  AdminUserItem({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    required this.role,
    required this.status,
    required this.walletBalance,
    this.schoolName,
    this.grade,
    this.address,
    this.university,
    this.major,
    this.hourlyRate,
    this.createdAt,
  });

  factory AdminUserItem.fromJson(Map<String, dynamic> json) {
    final tutor = json['tutor_profile'] as Map<String, dynamic>?;

    return AdminUserItem(
      id: json['id']?.toString() ?? '',
      name: json['name']?.toString() ?? '-',
      email: json['email']?.toString() ?? '-',
      phone: json['phone']?.toString(),
      role: (json['role']?.toString() ?? 'STUDENT').toUpperCase(),
      status: (json['status']?.toString() ?? 'ACTIVE').toUpperCase(),
      walletBalance: double.tryParse(json['wallet_balance']?.toString() ?? '0') ?? 0.0,
      schoolName: json['school_name']?.toString(),
      grade: json['grade']?.toString(),
      address: json['address']?.toString(),
      university: tutor?['university']?.toString(),
      major: tutor?['major']?.toString(),
      hourlyRate: double.tryParse(tutor?['hourly_rate']?.toString() ?? ''),
      createdAt: json['created_at']?.toString(),
    );
  }

  bool get isStudent => role == 'STUDENT';
  bool get isTutor => role == 'TUTOR';
  bool get isAdmin => role == 'ADMIN';
  bool get isActive => status == 'ACTIVE';
}
