import 'package:flutter/material.dart';
import '../core/storage/local_database.dart';
import '../models/admin_audit_log.dart';

class AuditLogProvider with ChangeNotifier {
  List<AdminAuditLog> _logs = [];
  String _selectedTarget = 'ALL';
  bool _isLoading = false;

  List<AdminAuditLog> get logs => _logs;
  String get selectedTarget => _selectedTarget;
  bool get isLoading => _isLoading;

  Future<void> loadLogs({String? targetType}) async {
    _isLoading = true;
    if (targetType != null) {
      _selectedTarget = targetType;
    }
    notifyListeners();

    try {
      _logs = await LocalDatabase.instance.getAuditLogs(
        targetType: _selectedTarget,
      );
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> clearLogs() async {
    await LocalDatabase.instance.clearAuditLogs();
    _logs = [];
    notifyListeners();
  }

  Future<void> clearOfflineCaches() async {
    await LocalDatabase.instance.clearAllCaches();
  }
}
