import 'package:flutter/material.dart';
import '../core/network/api_client.dart';
import '../core/storage/local_database.dart';
import '../models/dashboard_stats.dart';

class DashboardProvider with ChangeNotifier {
  final ApiClient _apiClient = ApiClient();

  DashboardStats? _stats;
  bool _isLoading = false;
  bool _isFromCache = false;
  DateTime? _lastSyncedAt;
  String? _error;

  DashboardStats? get stats => _stats;
  bool get isLoading => _isLoading;
  bool get isFromCache => _isFromCache;
  DateTime? get lastSyncedAt => _lastSyncedAt;
  String? get error => _error;

  Future<void> fetchStats() async {
    _isLoading = true;
    _error = null;

    if (_stats == null) {
      final cached = await LocalDatabase.instance.getCachedDashboardStats();
      if (cached.data != null) {
        _stats = cached.data;
        _isFromCache = true;
        _lastSyncedAt = cached.syncedAt;
      }
    }
    notifyListeners();

    try {
      final response = await _apiClient.dio.get('/dashboard/stats');
      if (response.statusCode == 200 && response.data?['success'] == true) {
        _stats = DashboardStats.fromJson(
          Map<String, dynamic>.from(response.data['data'] as Map),
        );
        _isFromCache = false;
        _lastSyncedAt = DateTime.now();
        await LocalDatabase.instance.saveDashboardStats(_stats!);
      } else {
        await _fallbackToCache('Gagal memuat statistik dashboard');
      }
    } catch (e) {
      await _fallbackToCache('Gagal memuat statistik: $e');
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> _fallbackToCache(String errorMessage) async {
    final cached = await LocalDatabase.instance.getCachedDashboardStats();
    if (cached.data != null) {
      _stats = cached.data;
      _isFromCache = true;
      _lastSyncedAt = cached.syncedAt;
      _error = null;
    } else {
      _error = errorMessage;
    }
  }
}
