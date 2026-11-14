import '../core/network/api_parser.dart';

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
      semester: parseInt(json['semester']),
      subjects: subjects,
      cvUrl: _resolveUrl(json['cv_url'] ?? json['cv_full_url']),
      studentCardUrl: _resolveUrl(json['student_card_url']),
      submittedAt: json['created_at'] != null
          ? (DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now())
          : DateTime.now(),
    );
  }

  static String _resolveUrl(dynamic url) {
    if (url == null || url.toString().trim().isEmpty) return '';
    final str = url.toString().trim();
    if (str.startsWith('http://') || str.startsWith('https://')) {
      return str;
    }
    return 'https://tegoh.id/storage/${str.replaceFirst(RegExp(r"^/+"), "")}';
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
