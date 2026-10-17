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
  final double totalAmount;
  final String status; // 'PAID', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS', 'COMPLETED', 'DISPUTE', 'CANCELLED'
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
    required this.totalAmount,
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
    // Backend payload: Booking { booking_code, subject_name, student: {...},
    // tutor: { user: {...} }, scheduled_date, start_time, end_time,
    // hourly_rate, total_amount, status, transaction: { escrow_status },
    // checked_in_at, latitude, longitude }
    final student = json['student'] as Map? ?? {};
    final tutor = json['tutor'] as Map? ?? {};
    final tutorUser = tutor['user'] as Map? ?? {};
    final transaction = json['transaction'] as Map?;

    String date = json['scheduled_date']?.toString() ?? '';
    if (date.length > 10) date = date.substring(0, 10);

    String pinValue(dynamic v) {
      if (v == null) return '';
      return v.toString();
    }

    final checkinPin = pinValue(json['checkin_pin'] ?? json['pin']);
    final checkedIn = json['checked_in_at'] != null;

    return BookingItem(
      id: json['id']?.toString() ?? '',
      bookingCode: json['booking_code']?.toString() ?? json['bookingCode']?.toString() ?? '',
      subjectName: json['subject_name']?.toString() ?? json['subjectName']?.toString() ?? json['subject']?.toString() ?? '',
      tutorName: tutorUser['name']?.toString() ??
          tutor['name']?.toString() ??
          json['tutor_name']?.toString() ??
          '',
      studentName: student['name']?.toString() ??
          json['student_name']?.toString() ??
          '',
      scheduledDate: date,
      startTime: _cleanTime(json['start_time']?.toString() ?? json['startTime']?.toString() ?? ''),
      endTime: _cleanTime(json['end_time']?.toString() ?? json['endTime']?.toString() ?? ''),
      hourlyRate: (json['hourly_rate'] as num?)?.toDouble() ?? (json['hourlyRate'] as num?)?.toDouble() ?? 0.0,
      totalAmount: (json['total_amount'] as num?)?.toDouble() ?? 0.0,
      status: json['status']?.toString() ?? '',
      escrowStatus: _lowerEscrow(transaction?['escrow_status']?.toString() ??
          json['escrow_status']?.toString()),
      latitude: json['latitude'] != null ? double.tryParse(json['latitude'].toString()) : null,
      longitude: json['longitude'] != null ? double.tryParse(json['longitude'].toString()) : null,
      pinCheckedIn: checkedIn || (json['pin_checked_in'] == true || json['pinCheckedIn'] == true || json['pin_checked_in'] == '1') || checkinPin.isNotEmpty,
    );
  }

  /// API mengirim "14:00:00" -> tampilkan "14:00"
  static String _cleanTime(String raw) {
    final parts = raw.split(':');
    if (parts.length >= 2) return '${parts[0]}:${parts[1]}';
    return raw;
  }

  /// API -> 'held' | 'released' | 'refunded'
  static String _lowerEscrow(String? raw) {
    if (raw == null) return '';
    final lower = raw.toLowerCase();
    switch (lower) {
      case 'held':
        return 'held';
      case 'disbursed':
      case 'released':
        return 'released';
      case 'refunded':
        return 'refunded';
      default:
        return lower;
    }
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
      'total_amount': totalAmount,
      'status': status,
      'escrow_status': escrowStatus,
      'latitude': latitude,
      'longitude': longitude,
      'pin_checked_in': pinCheckedIn,
    };
  }
}
