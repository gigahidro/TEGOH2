import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../../core/services/firebase_service.dart';
import '../../models/admin_notification_item.dart';
import '../../providers/notification_provider.dart';
import '../../widgets/top_notification_banner.dart';

class NotificationScreen extends StatefulWidget {
  const NotificationScreen({super.key});

  @override
  State<NotificationScreen> createState() => _NotificationScreenState();
}

class _NotificationScreenState extends State<NotificationScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<NotificationProvider>(context, listen: false)
          .fetchNotifications();
    });
  }

  Future<void> _triggerPreviewNotification() async {
    const title = 'Booking Baru Masuk';
    const body = '1 permintaan bimbingan menunggu tinjauan.';
    Provider.of<NotificationProvider>(context, listen: false)
        .addForegroundPushNotification(
      title: title,
      body: body,
      eventType: 'BOOKING',
    );
    final shownByOs = await FirebaseService.instance.showHeadsUpNotification(
      title: title,
      body: body,
    );
    if (!shownByOs && mounted) {
      TopNotificationBanner.show(context, title: title, body: body);
    }
  }

  IconData _eventIcon(String eventType) {
    final upper = eventType.toUpperCase();
    if (upper.contains('DISPUTE')) return Icons.gavel_outlined;
    if (upper.contains('PAYOUT')) return Icons.payments_outlined;
    if (upper.contains('WALLET')) return Icons.account_balance_wallet_outlined;
    if (upper.contains('BOOKING')) return Icons.event_available_outlined;
    if (upper.contains('FCM')) return Icons.notifications_active_outlined;
    return Icons.notifications_outlined;
  }

  Color _eventColor(String eventType) {
    final upper = eventType.toUpperCase();
    if (upper.contains('DISPUTE')) return Colors.red.shade700;
    if (upper.contains('PAYOUT')) return Colors.orange.shade800;
    if (upper.contains('WALLET')) return Colors.teal.shade700;
    if (upper.contains('BOOKING')) return const Color(0xFF355982);
    return const Color(0xFF2563EB);
  }

  @override
  Widget build(BuildContext context) {
    final provider = Provider.of<NotificationProvider>(context);
    final items = provider.notifications;

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text(
          'Notifikasi Admin',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 17),
        ),
        actions: [
          IconButton(
            tooltip: 'Pratinjau Notifikasi',
            onPressed: _triggerPreviewNotification,
            icon: const Icon(Icons.notification_add_outlined),
          ),
          if (provider.unreadCount > 0)
            TextButton(
              onPressed: () => provider.markAllAsRead(),
              child: const Text(
                'Tandai Dibaca',
                style: TextStyle(
                  color: Color(0xFF355982),
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 840),
          child: Column(
            children: [
              if (provider.error != null)
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.fromLTRB(16, 16, 16, 0),
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.red.shade50,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Colors.red.shade200),
                  ),
                  child: Text(
                    provider.error!,
                    style: TextStyle(fontSize: 12, color: Colors.red.shade800),
                  ),
                ),
              Expanded(
                child: provider.isLoading && items.isEmpty
                    ? const Center(child: CircularProgressIndicator())
                    : items.isEmpty
                        ? const Center(
                            child: Padding(
                              padding: EdgeInsets.all(24),
                              child: Text(
                                'Belum ada notifikasi operasional untuk saat ini.',
                                textAlign: TextAlign.center,
                                style: TextStyle(
                                  fontSize: 13,
                                  color: Color(0xFF64748B),
                                ),
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: () => provider.fetchNotifications(),
                            child: ListView.builder(
                              padding: const EdgeInsets.all(16),
                              itemCount: items.length,
                              itemBuilder: (context, index) =>
                                  _buildNotificationCard(provider, items[index]),
                            ),
                          ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildNotificationCard(
    NotificationProvider provider,
    AdminNotificationItem item,
  ) {
    final accent = _eventColor(item.eventType);
    final formattedDate = DateFormat('dd MMM yyyy, HH:mm').format(item.createdAt);

    return InkWell(
      onTap: () {
        if (!item.isRead) {
          provider.markAsRead(item.id);
        }
      },
      borderRadius: BorderRadius.circular(12),
      child: Container(
        margin: const EdgeInsets.only(bottom: 10),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: item.isRead ? Colors.white : const Color(0xFFF0F7FF),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: item.isRead
                ? const Color(0xFFE2E8F0)
                : const Color(0xFFBFDBFE),
          ),
        ),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            CircleAvatar(
              radius: 18,
              backgroundColor: accent.withValues(alpha: 0.12),
              child: Icon(_eventIcon(item.eventType), color: accent, size: 18),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          item.title,
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF0F172A),
                          ),
                        ),
                      ),
                      if (!item.isRead)
                        Container(
                          width: 8,
                          height: 8,
                          decoration: const BoxDecoration(
                            color: Color(0xFF2563EB),
                            shape: BoxShape.circle,
                          ),
                        ),
                    ],
                  ),
                  if (item.message.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      item.message,
                      style: const TextStyle(
                        fontSize: 12,
                        color: Color(0xFF475569),
                      ),
                    ),
                  ],
                  const SizedBox(height: 6),
                  Text(
                    formattedDate,
                    style: const TextStyle(
                      fontSize: 11,
                      color: Color(0xFF94A3B8),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
