import '../core/network/api_parser.dart';

class BookingSession {
  final String id;
  final String bookingCode;
  final String subjectName;
  final String tutorName;
  final String studentName;
  final String scheduledDate;
  final String startTime;
  final String endTime;
  final double hourlyRate;
  final String status; // 'scheduled', 'completed', 'cancelled'
  final String escrowStatus; // 'held', 'released', 'refunded'
  final double? latitude;
  final double? longitude;

  BookingSession({
    required this.id,
    required this.bookingCode,
    required this.subjectName,
    required this.tutorName,
    required this.studentName,
    required this.scheduledDate,
    required this.startTime,
    required this.endTime,
    required this.hourlyRate,
    required this.status,
    required this.escrowStatus,
    this.latitude,
    this.longitude,
  });

  factory BookingSession.fromJson(Map<String, dynamic> json) {
    return BookingSession(
      id: json['id']?.toString() ?? '',
      bookingCode: json['booking_code'] ?? '',
      subjectName: json['subject_name'] ?? '',
      tutorName: json['tutor_name'] ?? '',
      studentName: json['student_name'] ?? '',
      scheduledDate: json['scheduled_date'] ?? '',
      startTime: json['start_time'] ?? '',
      endTime: json['end_time'] ?? '',
      hourlyRate: parseDouble(json['hourly_rate']),
      status: json['status'] ?? 'scheduled',
      escrowStatus: json['escrow_status'] ?? 'held',
      latitude: json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null,
      longitude: json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'booking_code': bookingCode,
      'subject_name': subjectName,
      'tutor_name': tutorName,
      'student_name': studentName,
      'scheduled_date': scheduledDate,
      'start_time': startTime,
      'end_time': endTime,
      'hourly_rate': hourlyRate,
      'status': status,
      'escrow_status': escrowStatus,
      'latitude': latitude,
      'longitude': longitude,
    };
  }
}
