import 'package:flutter_test/flutter_test.dart';
import 'package:tegoh_admin_mobile/main.dart';
import 'package:tegoh_admin_mobile/models/admin_audit_log.dart';
import 'package:tegoh_admin_mobile/models/admin_notification_item.dart';
import 'package:tegoh_admin_mobile/models/dashboard_stats.dart';

void main() {
  testWidgets('TEGOH Admin Console Smoke Test', (WidgetTester tester) async {
    await tester.pumpWidget(const TegohAdminApp());
    expect(find.byType(TegohAdminApp), findsOneWidget);
  });

  test('AdminAuditLog serializes and deserializes SQLite row', () {
    final now = DateTime(2026, 12, 7, 19, 15);
    final log = AdminAuditLog(
      id: 1,
      actionType: 'TUTOR_APPROVE',
      targetType: 'tutor',
      targetId: 'tutor-uuid-1',
      summary: 'Menyetujui verifikasi tentor Andi',
      note: 'Berkas lengkap',
      createdAt: now,
    );

    final map = log.toMap();
    final restored = AdminAuditLog.fromMap(map);

    expect(restored.id, 1);
    expect(restored.actionType, 'TUTOR_APPROVE');
    expect(restored.targetType, 'tutor');
    expect(restored.targetId, 'tutor-uuid-1');
    expect(restored.summary, 'Menyetujui verifikasi tentor Andi');
    expect(restored.note, 'Berkas lengkap');
    expect(restored.createdAt, now);
  });

  test('AdminNotificationItem parses Laravel notification payload', () {
    final item = AdminNotificationItem.fromJson({
      'id': 'notif-1',
      'type': 'App\\Notifications\\DisputeNotification',
      'data': {
        'type': 'DISPUTE_RAISED',
        'title': 'Kendala Sesi Dilaporkan',
        'message': 'Pesanan #TGH-001 masuk sengketa.',
        'booking_id': 'booking-uuid-1',
      },
      'read_at': null,
      'created_at': '2026-12-09T02:00:00Z',
    });

    expect(item.id, 'notif-1');
    expect(item.eventType, 'DISPUTE_RAISED');
    expect(item.title, 'Kendala Sesi Dilaporkan');
    expect(item.message, 'Pesanan #TGH-001 masuk sengketa.');
    expect(item.bookingId, 'booking-uuid-1');
    expect(item.isRead, isFalse);
  });

  test('DashboardStats parses net revenue, balances, and cash reconciliation', () {
    final stats = DashboardStats.fromJson({
      'total_tutors': 10,
      'pending_tutors': 23,
      'total_students': 37,
      'total_bookings': 8,
      'completed_bookings': 5,
      'total_revenue': 60000,
      'gross_revenue': 360000,
      'tutor_wallet_balance': 650000,
      'student_wallet_balance': 340000,
      'pending_payouts_count': 0,
      'pending_payouts_amount': 0,
      'escrow_held_amount': 120000,
      'unfinished_sessions_count': 2,
      'active_sessions_count': 1,
      'weekly_revenue': [],
    });

    expect(stats.totalRevenue, 60000);
    expect(stats.grossRevenue, 360000);
    expect(stats.tutorWalletBalance, 650000);
    expect(stats.studentWalletBalance, 340000);
    expect(stats.unfinishedSessionsCount, 2);
    expect(stats.totalPlatformCash, 1170000);
  });
}
