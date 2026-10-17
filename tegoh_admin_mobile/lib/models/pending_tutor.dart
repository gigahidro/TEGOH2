class PendingTutor {
  final String id;
  final String name;
  final String email;
  final String phone;
  final String university;
  final String major;
  final int semester;
  final List<String> subjects;
  final String cvUrl;
  final String studentCardUrl;
  final DateTime submittedAt;

  PendingTutor({
    required this.id,
    required this.name,
    required this.email,
    required this.phone,
    required this.university,
    required this.major,
    required this.semester,
    required this.subjects,
    required this.cvUrl,
    required this.studentCardUrl,
    required this.submittedAt,
  });

  factory PendingTutor.fromJson(Map<String, dynamic> json) {
    // Backend payload: TutorProfile { user: {name,email,phone}, university, major,
    // semester, cv_url, student_card_url, subjects (json string/array), created_at }
    final user = json['user'] as Map? ?? {};
    dynamic subjectsRaw = json['subjects'];
    List<String> subjects = [];
    if (subjectsRaw is String && subjectsRaw.isNotEmpty) {
      subjects = subjectsRaw
          .replaceAll('[', '')
          .replaceAll(']', '')
          .replaceAll('"', '')
          .split(',')
          .map((s) => s.trim())
          .where((s) => s.isNotEmpty)
          .toList();
    } else if (subjectsRaw is List) {
      subjects = List<String>.from(subjectsRaw.map((e) => e.toString()));
    }

    return PendingTutor(
      id: json['id']?.toString() ?? '',
      name: user['name']?.toString() ?? json['name']?.toString() ?? '',
      email: user['email']?.toString() ?? json['email']?.toString() ?? '',
      phone: user['phone']?.toString() ?? json['phone']?.toString() ?? '',
      university: json['university']?.toString() ?? '',
      major: json['major']?.toString() ?? '',
      semester: (json['semester'] as num?)?.toInt() ?? 0,
      subjects: subjects,
      cvUrl: json['cv_url']?.toString() ?? '',
      studentCardUrl: json['student_card_url']?.toString() ?? '',
      submittedAt: json['created_at'] != null
          ? (DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now())
          : DateTime.now(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'user': {'name': name, 'email': email, 'phone': phone},
      'university': university,
      'major': major,
      'semester': semester,
      'subjects': subjects,
      'cv_url': cvUrl,
      'student_card_url': studentCardUrl,
      'created_at': submittedAt.toIso8601String(),
    };
  }
}
