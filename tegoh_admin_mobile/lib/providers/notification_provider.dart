import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../models/admin_notification_item.dart';

class NotificationProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<AdminNotificationItem> _notifications = [];
  int _unreadCount = 0;
  bool _isLoading = false;
  String? _error;

  List<AdminNotificationItem> get notifications => _notifications;
  int get unreadCount => _unreadCount;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<void> fetchNotifications() async {
    _isLoading = true;
    _error = null;
    notifyListeners();

    try {
      final response = await _apiClient.dio.get('/notifications');
      if (response.statusCode == 200 && response.data != null) {
        final payload = (response.data['data'] as Map?) ?? response.data;
        final rawList = (payload['notifications'] as List?) ?? [];
        _notifications = rawList
            .map(
              (e) => AdminNotificationItem.fromJson(
                Map<String, dynamic>.from(e as Map),
              ),
            )
            .toList();
        _unreadCount = (payload['unread_count'] as num?)?.toInt() ??
            _notifications.where((n) => !n.isRead).length;
      } else {
        _error = 'Gagal memuat notifikasi.';
      }
    } catch (e) {
      _error = 'Gagal memuat notifikasi: $e';
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> markAsRead(String id) async {
    final idx = _notifications.indexWhere((n) => n.id == id);
    if (idx != -1 && !_notifications[idx].isRead) {
      _notifications[idx] = _notifications[idx].copyWith(isRead: true);
      if (_unreadCount > 0) _unreadCount--;
      notifyListeners();
    }

    try {
      await _apiClient.dio.post('/notifications/$id/read');
    } catch (_) {}
  }

  Future<void> markAllAsRead() async {
    _notifications =
        _notifications.map((n) => n.copyWith(isRead: true)).toList();
    _unreadCount = 0;
    notifyListeners();

    try {
      await _apiClient.dio.post('/notifications/read-all');
    } catch (_) {}
  }

  void addForegroundPushNotification({
    required String title,
    required String body,
    String eventType = 'FCM_PUSH',
  }) {
    final item = AdminNotificationItem(
      id: 'fcm-${DateTime.now().millisecondsSinceEpoch}',
      eventType: eventType,
      title: title.isNotEmpty ? title : 'Notifikasi Baru TEGOH',
      message: body,
      isRead: false,
      createdAt: DateTime.now(),
    );
    _notifications = [item, ..._notifications];
    _unreadCount++;
    notifyListeners();
  }
}
