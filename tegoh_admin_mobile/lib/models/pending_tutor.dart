class PendingTutor {
  final String id;
  final String name;
  final String email;
  final String phone;
  final String university;
  final String major;
  final double gpa;
  final List<String> subjects;
  final String cvUrl;
  final DateTime submittedAt;

  PendingTutor({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    required this.university,
    required this.major,
    required this.gpa,
    required this.subjects,
    required this.cvUrl,
    required this.submittedAt,
  });

  factory PendingTutor.fromJson(Map<String, dynamic> json) {
    return PendingTutor(
      id: json['id']?.toString() ?? '',
      name: json['name'] ?? '',
      email: json['email'] ?? '',
      phone: json['phone'] ?? '',
      university: json['university'] ?? '',
      major: json['major'] ?? '',
      gpa: (json['gpa'] as num?)?.toDouble() ?? 0.0,
      subjects: List<String>.from(json['subjects'] ?? []),
      cvUrl: json['cv_url'] ?? '',
      submittedAt: json['submitted_at'] != null
          ? DateTime.parse(json['submitted_at'])
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'name': name,
      'email': email,
      'phone': phone,
      'university': university,
      'major': major,
      'gpa': gpa,
      'subjects': subjects,
      'cv_url': cvUrl,
      'submitted_at': submittedAt.toIso8601String(),
    };
  }
}
