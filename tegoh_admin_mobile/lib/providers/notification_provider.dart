import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/network/api_error.dart';
import '../models/admin_notification_item.dart';

class NotificationProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  List<AdminNotificationItem> _notifications = [];
  final Set<String> _knownIds = <String>{};
  final Map<String, DateTime> _recentPushedFingerprints = <String, DateTime>{};
  bool _baselineLoaded = false;
  int _unreadCount = 0;
  bool _isLoading = false;
  String? _error;

  List<AdminNotificationItem> get notifications => _notifications;
  int get unreadCount => _unreadCount;
  bool get isLoading => _isLoading;
  String? get error => _error;

  Future<List<AdminNotificationItem>> fetchNotifications({
    bool notifyNew = false,
  }) async {
    final isBackgroundPoll = notifyNew && _baselineLoaded;
    if (!isBackgroundPoll) {
      _isLoading = true;
      _error = null;
      notifyListeners();
    }

    var newlyArrived = <AdminNotificationItem>[];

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

        if (_baselineLoaded && notifyNew) {
          _pruneExpiredFingerprints();
          newlyArrived = _notifications.where((n) {
            if (n.isRead || _knownIds.contains(n.id)) return false;
            final fp = _fingerprint(n.title, n.message);
            return !_recentPushedFingerprints.containsKey(fp);
          }).toList();
        }
        _knownIds.addAll(_notifications.map((n) => n.id));
        _baselineLoaded = true;
      } else if (!isBackgroundPoll) {
        _error = 'Gagal memuat notifikasi.';
      }
    } catch (e) {
      if (!isBackgroundPoll && _notifications.isEmpty) {
        _error = formatProviderError(e, 'Gagal memuat notifikasi.');
      }
    } finally {
      _isLoading = false;
      notifyListeners();
    }

    return newlyArrived;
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

  String _fingerprint(String title, String body) =>
      '${title.trim()}|${body.trim()}';

  void _pruneExpiredFingerprints() {
    final cutoff = DateTime.now().subtract(const Duration(minutes: 3));
    _recentPushedFingerprints.removeWhere((_, ts) => ts.isBefore(cutoff));
  }

  void addForegroundPushNotification({
    required String title,
    required String body,
    String eventType = 'FCM_PUSH',
    String? notificationId,
  }) {
    final resolvedId = (notificationId != null && notificationId.isNotEmpty)
        ? notificationId
        : 'fcm-${DateTime.now().millisecondsSinceEpoch}';
    _recentPushedFingerprints[_fingerprint(title, body)] = DateTime.now();

    if (_knownIds.contains(resolvedId) ||
        _notifications.any((n) => n.id == resolvedId)) {
      return;
    }

    final item = AdminNotificationItem(
      id: resolvedId,
      eventType: eventType,
      title: title.isNotEmpty ? title : 'Notifikasi Baru TEGOH',
      message: body,
      isRead: false,
      createdAt: DateTime.now(),
    );
    _knownIds.add(item.id);
    _notifications = [item, ..._notifications];
    _unreadCount++;
    notifyListeners();
  }
}
