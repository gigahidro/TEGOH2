class DisputeItem {
  final String id;
  final String bookingId;
  final String bookingCode;
  final String raiserName;
  final String raiserRole;
  final String studentName;
  final String tutorName;
  final String subjectName;
  final double amount;
  final String reason;
  final String status; // 'OPEN', 'RESOLVED_REFUND', 'RESOLVED_RELEASE', 'REJECTED'
  final String? resolutionNote;
  final DateTime createdAt;
  final DateTime? resolvedAt;

  DisputeItem({
    required this.id,
    required this.bookingId,
    required this.bookingCode,
    required this.raiserName,
    required this.raiserRole,
    required this.studentName,
    required this.tutorName,
    required this.subjectName,
    required this.amount,
    required this.reason,
    required this.status,
    this.resolutionNote,
    required this.createdAt,
    this.resolvedAt,
  });

  factory DisputeItem.fromJson(Map<String, dynamic> json) {
    // Backend payload: Dispute { booking: { booking_code, subject_name,
    // student, tutor: { user }, total_amount }, raiser, admin, reason,
    // status, resolution_note, resolved_at, created_at }
    final booking = json['booking'] as Map? ?? {};
    final raiser = json['raiser'] as Map? ?? {};

    return DisputeItem(
      id: json['id']?.toString() ?? '',
      bookingId: (booking['id'] ?? json['booking_id'])?.toString() ?? '',
      bookingCode: booking['booking_code']?.toString() ??
          json['booking_code']?.toString() ??
          '',
      raiserName: raiser['name']?.toString() ??
          json['raiser_name']?.toString() ??
          '',
      raiserRole: raiser['role']?.toString() ??
          json['raiser_role']?.toString() ??
          '',
      studentName: (booking['student'] as Map?)?['name']?.toString() ??
          json['student_name']?.toString() ??
          '',
      tutorName: ((booking['tutor'] as Map?)?['user'] as Map?)?['name']
              ?.toString() ??
          json['tutor_name']?.toString() ??
          '',
      subjectName: booking['subject_name']?.toString() ??
          json['subject_name']?.toString() ??
          '',
      amount: (booking['total_amount'] as num?)?.toDouble() ??
          (json['amount'] as num?)?.toDouble() ??
          0.0,
      reason: json['reason']?.toString() ?? '',
      status: json['status']?.toString() ?? 'OPEN',
      resolutionNote: json['resolution_note']?.toString() ?? json['resolutionNote']?.toString(),
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'].toString()) ?? DateTime.now()
          : (json['createdAt'] != null
              ? DateTime.tryParse(json['createdAt'].toString()) ?? DateTime.now()
              : DateTime.now()),
      resolvedAt: json['resolved_at'] != null
          ? DateTime.tryParse(json['resolved_at'].toString())
          : (json['resolvedAt'] != null
              ? DateTime.tryParse(json['resolvedAt'].toString())
              : null),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'booking_id': bookingId,
      'booking_code': bookingCode,
      'raiser_name': raiserName,
      'raiser_role': raiserRole,
      'student_name': studentName,
      'tutor_name': tutorName,
      'subject_name': subjectName,
      'amount': amount,
      'reason': reason,
      'status': status,
      'resolution_note': resolutionNote,
      'created_at': createdAt.toIso8601String(),
      'resolved_at': resolvedAt?.toIso8601String(),
    };
  }

  DisputeItem copyWith({
    String? id,
    String? bookingId,
    String? bookingCode,
    String? raiserName,
    String? raiserRole,
    String? studentName,
    String? tutorName,
    String? subjectName,
    double? amount,
    String? reason,
    String? status,
    String? resolutionNote,
    DateTime? createdAt,
    DateTime? resolvedAt,
  }) {
    return DisputeItem(
      id: id ?? this.id,
      bookingId: bookingId ?? this.bookingId,
      bookingCode: bookingCode ?? this.bookingCode,
      raiserName: raiserName ?? this.raiserName,
      raiserRole: raiserRole ?? this.raiserRole,
      studentName: studentName ?? this.studentName,
      tutorName: tutorName ?? this.tutorName,
      subjectName: subjectName ?? this.subjectName,
      amount: amount ?? this.amount,
      reason: reason ?? this.reason,
      status: status ?? this.status,
      resolutionNote: resolutionNote ?? this.resolutionNote,
      createdAt: createdAt ?? this.createdAt,
      resolvedAt: resolvedAt ?? this.resolvedAt,
    );
  }
}
