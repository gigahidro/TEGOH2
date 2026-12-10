class AdminNotificationItem {
  final String id;
  final String eventType;
  final String title;
  final String message;
  final String? bookingId;
  final bool isRead;
  final DateTime createdAt;

  AdminNotificationItem({
    required this.id,
    required this.eventType,
    required this.title,
    required this.message,
    this.bookingId,
    required this.isRead,
    required this.createdAt,
  });

  factory AdminNotificationItem.fromJson(Map<String, dynamic> json) {
    final rawData = json['data'];
    final data = rawData is Map
        ? Map<String, dynamic>.from(rawData)
        : <String, dynamic>{};

    return AdminNotificationItem(
      id: json['id']?.toString() ?? '',
      eventType: data['type']?.toString() ?? json['type']?.toString() ?? 'INFO',
      title: data['title']?.toString() ?? 'Notifikasi Sistem',
      message: data['message']?.toString() ?? '',
      bookingId: data['booking_id']?.toString(),
      isRead: json['read_at'] != null,
      createdAt:
          DateTime.tryParse(json['created_at']?.toString() ?? '') ??
          DateTime.now(),
    );
  }

  AdminNotificationItem copyWith({bool? isRead}) {
    return AdminNotificationItem(
      id: id,
      eventType: eventType,
      title: title,
      message: message,
      bookingId: bookingId,
      isRead: isRead ?? this.isRead,
      createdAt: createdAt,
    );
  }
}
