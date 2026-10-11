class BookingItem {
  final String id;
  final String bookingCode;
  final String subjectName;
  final String tutorName;
  final String studentName;
  final String scheduledDate;
  final String startTime;
  final String endTime;
  final double hourlyRate;
  final String status; // 'PAID', 'IN_PROGRESS', 'COMPLETED', 'DISPUTE', 'scheduled', 'cancelled'
  final String escrowStatus; // 'held', 'released', 'refunded'
  final double? latitude;
  final double? longitude;
  final bool pinCheckedIn;

  BookingItem({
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
    this.pinCheckedIn = false,
  });

  String get subject => subjectName;
  String get dateTime => scheduledDate.isNotEmpty && startTime.isNotEmpty
      ? '$scheduledDate, $startTime${endTime.isNotEmpty ? ' - $endTime' : ''}'
      : (startTime.isNotEmpty ? startTime : scheduledDate);

  factory BookingItem.fromJson(Map<String, dynamic> json) {
    return BookingItem(
      id: json['id']?.toString() ?? '',
      bookingCode: json['booking_code']?.toString() ?? json['bookingCode']?.toString() ?? '',
      subjectName: json['subject_name']?.toString() ?? json['subjectName']?.toString() ?? json['subject']?.toString() ?? '',
      tutorName: json['tutor_name']?.toString() ?? json['tutorName']?.toString() ?? '',
      studentName: json['student_name']?.toString() ?? json['studentName']?.toString() ?? '',
      scheduledDate: json['scheduled_date']?.toString() ?? json['scheduledDate']?.toString() ?? json['date_time']?.toString() ?? json['dateTime']?.toString() ?? '',
      startTime: json['start_time']?.toString() ?? json['startTime']?.toString() ?? '',
      endTime: json['end_time']?.toString() ?? json['endTime']?.toString() ?? '',
      hourlyRate: (json['hourly_rate'] as num?)?.toDouble() ?? (json['hourlyRate'] as num?)?.toDouble() ?? 0.0,
      status: json['status']?.toString() ?? 'scheduled',
      escrowStatus: json['escrow_status']?.toString() ?? json['escrowStatus']?.toString() ?? 'held',
      latitude: json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null,
      longitude: json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null,
      pinCheckedIn: json['pin_checked_in'] == true || json['pinCheckedIn'] == true || json['pin_checked_in'] == '1',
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
      'pin_checked_in': pinCheckedIn,
    };
  }
}
