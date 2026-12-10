import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/services.dart';
import 'package:path/path.dart' as p;
import 'package:sqflite/sqflite.dart';
import '../../models/admin_audit_log.dart';
import '../../models/admin_subject_item.dart';
import '../../models/booking_item.dart';
import '../../models/dashboard_stats.dart';
import '../services/firebase_service.dart';

class CachedResult<T> {
  final T data;
  final DateTime? syncedAt;

  const CachedResult({required this.data, this.syncedAt});
}

/// Penyimpanan database relasional lokal (SQLite) untuk cache offline & audit log admin.
class LocalDatabase {
  LocalDatabase._();

  static final LocalDatabase instance = LocalDatabase._();

  static const String _dbName = 'tegoh_admin_local.db';
  static const int _dbVersion = 1;

  Database? _database;

  Future<Database?> get database async {
    if (kIsWeb) return null;
    if (_database != null) return _database;
    try {
      final dbPath = await getDatabasesPath();
      final fullPath = p.join(dbPath, _dbName);
      _database = await openDatabase(
        fullPath,
        version: _dbVersion,
        onCreate: _onCreate,
      );
      return _database;
    } on MissingPluginException {
      // Aman saat dijalankan di environment test tanpa native platform channel.
      return null;
    } catch (_) {
      return null;
    }
  }

  Future<void> _onCreate(Database db, int version) async {
    await db.execute('''
      CREATE TABLE cached_bookings (
        id TEXT PRIMARY KEY,
        booking_code TEXT NOT NULL,
        subject_name TEXT NOT NULL,
        tutor_name TEXT NOT NULL,
        student_name TEXT NOT NULL,
        scheduled_date TEXT NOT NULL,
        start_time TEXT NOT NULL,
        end_time TEXT NOT NULL,
        hourly_rate REAL NOT NULL,
        total_amount REAL NOT NULL,
        status TEXT NOT NULL,
        escrow_status TEXT NOT NULL,
        latitude REAL,
        longitude REAL,
        pin_checked_in INTEGER NOT NULL DEFAULT 0,
        synced_at TEXT NOT NULL
      )
    ''');

    await db.execute('''
      CREATE TABLE cached_dashboard_stats (
        id INTEGER PRIMARY KEY,
        payload_json TEXT NOT NULL,
        synced_at TEXT NOT NULL
      )
    ''');

    await db.execute('''
      CREATE TABLE cached_subjects (
        id INTEGER PRIMARY KEY,
        name TEXT NOT NULL,
        slug TEXT NOT NULL,
        category TEXT,
        is_active INTEGER NOT NULL DEFAULT 1,
        synced_at TEXT NOT NULL
      )
    ''');

    await db.execute('''
      CREATE TABLE admin_audit_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        action_type TEXT NOT NULL,
        target_type TEXT NOT NULL,
        target_id TEXT NOT NULL,
        summary TEXT NOT NULL,
        note TEXT,
        created_at TEXT NOT NULL
      )
    ''');
  }

  // --- CACHE BOOKINGS ---

  Future<void> saveBookings(List<BookingItem> items) async {
    final db = await database;
    if (db == null) return;

    final nowIso = DateTime.now().toIso8601String();
    await db.transaction((txn) async {
      await txn.delete('cached_bookings');
      final batch = txn.batch();
      for (final item in items) {
        batch.insert(
          'cached_bookings',
          {
            'id': item.id,
            'booking_code': item.bookingCode,
            'subject_name': item.subjectName,
            'tutor_name': item.tutorName,
            'student_name': item.studentName,
            'scheduled_date': item.scheduledDate,
            'start_time': item.startTime,
            'end_time': item.endTime,
            'hourly_rate': item.hourlyRate,
            'total_amount': item.totalAmount,
            'status': item.status,
            'escrow_status': item.escrowStatus,
            'latitude': item.latitude,
            'longitude': item.longitude,
            'pin_checked_in': item.pinCheckedIn ? 1 : 0,
            'synced_at': nowIso,
          },
          conflictAlgorithm: ConflictAlgorithm.replace,
        );
      }
      await batch.commit(noResult: true);
    });
  }

  Future<CachedResult<List<BookingItem>>> getCachedBookings({String? status}) async {
    final db = await database;
    if (db == null) return const CachedResult(data: []);

    final rows = await db.query(
      'cached_bookings',
      where: (status != null && status.toLowerCase() != 'all')
          ? 'LOWER(status) = ?'
          : null,
      whereArgs: (status != null && status.toLowerCase() != 'all')
          ? [status.toLowerCase()]
          : null,
      orderBy: 'scheduled_date DESC, start_time DESC',
    );

    DateTime? syncedAt;
    if (rows.isNotEmpty) {
      syncedAt = DateTime.tryParse(rows.first['synced_at']?.toString() ?? '');
    }

    final items = rows.map((row) {
      return BookingItem(
        id: row['id']?.toString() ?? '',
        bookingCode: row['booking_code']?.toString() ?? '',
        subjectName: row['subject_name']?.toString() ?? '',
        tutorName: row['tutor_name']?.toString() ?? '',
        studentName: row['student_name']?.toString() ?? '',
        scheduledDate: row['scheduled_date']?.toString() ?? '',
        startTime: row['start_time']?.toString() ?? '',
        endTime: row['end_time']?.toString() ?? '',
        hourlyRate: (row['hourly_rate'] as num?)?.toDouble() ?? 0.0,
        totalAmount: (row['total_amount'] as num?)?.toDouble() ?? 0.0,
        status: row['status']?.toString() ?? '',
        escrowStatus: row['escrow_status']?.toString() ?? '',
        latitude: (row['latitude'] as num?)?.toDouble(),
        longitude: (row['longitude'] as num?)?.toDouble(),
        pinCheckedIn: (row['pin_checked_in'] as int? ?? 0) == 1,
      );
    }).toList();

    return CachedResult(data: items, syncedAt: syncedAt);
  }

  // --- CACHE DASHBOARD STATS ---

  Future<void> saveDashboardStats(DashboardStats stats) async {
    final db = await database;
    if (db == null) return;

    await db.insert(
      'cached_dashboard_stats',
      {
        'id': 1,
        'payload_json': jsonEncode(stats.toJson()),
        'synced_at': DateTime.now().toIso8601String(),
      },
      conflictAlgorithm: ConflictAlgorithm.replace,
    );
  }

  Future<CachedResult<DashboardStats?>> getCachedDashboardStats() async {
    final db = await database;
    if (db == null) return const CachedResult(data: null);

    final rows = await db.query(
      'cached_dashboard_stats',
      where: 'id = ?',
      whereArgs: [1],
      limit: 1,
    );
    if (rows.isEmpty) return const CachedResult(data: null);

    final row = rows.first;
    final syncedAt = DateTime.tryParse(row['synced_at']?.toString() ?? '');
    try {
      final decoded = jsonDecode(row['payload_json'].toString());
      if (decoded is Map<String, dynamic>) {
        return CachedResult(
          data: DashboardStats.fromJson(decoded),
          syncedAt: syncedAt,
        );
      }
    } catch (_) {}
    return const CachedResult(data: null);
  }

  // --- CACHE SUBJECTS ---

  Future<void> saveSubjects(List<AdminSubjectItem> items) async {
    final db = await database;
    if (db == null) return;

    final nowIso = DateTime.now().toIso8601String();
    await db.transaction((txn) async {
      await txn.delete('cached_subjects');
      final batch = txn.batch();
      for (final item in items) {
        batch.insert(
          'cached_subjects',
          {
            'id': item.id,
            'name': item.name,
            'slug': item.slug,
            'category': item.category,
            'is_active': item.isActive ? 1 : 0,
            'synced_at': nowIso,
          },
          conflictAlgorithm: ConflictAlgorithm.replace,
        );
      }
      await batch.commit(noResult: true);
    });
  }

  Future<CachedResult<List<AdminSubjectItem>>> getCachedSubjects() async {
    final db = await database;
    if (db == null) return const CachedResult(data: []);

    final rows = await db.query('cached_subjects', orderBy: 'name ASC');
    DateTime? syncedAt;
    if (rows.isNotEmpty) {
      syncedAt = DateTime.tryParse(rows.first['synced_at']?.toString() ?? '');
    }

    final items = rows.map((row) {
      return AdminSubjectItem(
        id: row['id'] as int? ?? 0,
        name: row['name']?.toString() ?? '',
        slug: row['slug']?.toString() ?? '',
        category: row['category']?.toString(),
        isActive: (row['is_active'] as int? ?? 1) == 1,
      );
    }).toList();

    return CachedResult(data: items, syncedAt: syncedAt);
  }

  // --- ADMIN AUDIT LOGS ---

  Future<void> insertAuditLog({
    required String actionType,
    required String targetType,
    required String targetId,
    required String summary,
    String? note,
  }) async {
    final log = AdminAuditLog(
      actionType: actionType,
      targetType: targetType,
      targetId: targetId,
      summary: summary,
      note: note,
      createdAt: DateTime.now(),
    );

    final db = await database;
    if (db != null) {
      await db.insert('admin_audit_logs', log.toMap());
    }

    // Sinkronkan juga ke Cloud Firestore secara non-blocking
    unawaited(FirebaseService.instance.syncAuditLog(log));
  }

  Future<List<AdminAuditLog>> getAuditLogs({
    String? targetType,
    int limit = 100,
  }) async {
    final db = await database;
    if (db == null) return [];

    final rows = await db.query(
      'admin_audit_logs',
      where: (targetType != null && targetType != 'ALL')
          ? 'target_type = ?'
          : null,
      whereArgs: (targetType != null && targetType != 'ALL')
          ? [targetType]
          : null,
      orderBy: 'id DESC',
      limit: limit,
    );

    return rows.map(AdminAuditLog.fromMap).toList();
  }

  Future<void> clearAuditLogs() async {
    final db = await database;
    if (db == null) return;
    await db.delete('admin_audit_logs');
  }

  Future<void> clearAllCaches() async {
    final db = await database;
    if (db == null) return;
    await db.transaction((txn) async {
      await txn.delete('cached_bookings');
      await txn.delete('cached_dashboard_stats');
      await txn.delete('cached_subjects');
    });
  }
}
