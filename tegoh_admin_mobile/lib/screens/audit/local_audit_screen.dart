import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';
import '../../models/admin_audit_log.dart';
import '../../providers/audit_log_provider.dart';

class LocalAuditScreen extends StatefulWidget {
  const LocalAuditScreen({super.key});

  @override
  State<LocalAuditScreen> createState() => _LocalAuditScreenState();
}

class _LocalAuditScreenState extends State<LocalAuditScreen> {
  final List<Map<String, String>> _filters = const [
    {'key': 'ALL', 'label': 'Semua'},
    {'key': 'tutor', 'label': 'Tentor'},
    {'key': 'payout', 'label': 'Payout'},
    {'key': 'dispute', 'label': 'Sengketa'},
    {'key': 'wallet', 'label': 'Dompet'},
  ];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<AuditLogProvider>(context, listen: false).loadLogs();
    });
  }

  Color _actionColor(String actionType) {
    final upper = actionType.toUpperCase();
    if (upper.contains('APPROVE') || upper.contains('RELEASE')) {
      return Colors.green.shade700;
    }
    if (upper.contains('REJECT') || upper.contains('REFUND')) {
      return Colors.red.shade700;
    }
    return const Color(0xFF355982);
  }

  Future<void> _confirmClearLogs(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Log Aktivitas Lokal'),
        content: const Text(
          'Semua riwayat keputusan admin yang tersimpan di SQLite lokal akan dihapus.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );

    if (confirmed == true && context.mounted) {
      await Provider.of<AuditLogProvider>(context, listen: false).clearLogs();
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Log aktivitas lokal berhasil dibersihkan.')),
        );
      }
    }
  }

  Future<void> _clearCaches(BuildContext context) async {
    await Provider.of<AuditLogProvider>(context, listen: false)
        .clearOfflineCaches();
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Cache offline SQLite berhasil dibersihkan.')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final auditProvider = Provider.of<AuditLogProvider>(context);
    final logs = auditProvider.logs;

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text(
          'Riwayat Aktivitas Admin',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
        ),
        actions: [
          PopupMenuButton<String>(
            onSelected: (value) {
              if (value == 'clear_cache') {
                _clearCaches(context);
              } else if (value == 'clear_logs') {
                _confirmClearLogs(context);
              }
            },
            itemBuilder: (context) => const [
              PopupMenuItem(
                value: 'clear_cache',
                child: Text('Bersihkan Cache Offline'),
              ),
              PopupMenuItem(
                value: 'clear_logs',
                child: Text('Hapus Riwayat'),
              ),
            ],
          ),
        ],
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 840),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 10),
                child: Text(
                  kIsWeb
                      ? 'Riwayat aktivitas offline tersimpan otomatis pada aplikasi Android.'
                      : '${logs.length} aktivitas keputusan admin tercatat.',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w500,
                    color: Color(0xFF64748B),
                  ),
                ),
              ),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: Row(
              children: _filters.map((f) {
                final key = f['key']!;
                final isSelected = auditProvider.selectedTarget == key;
                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(
                      f['label']!,
                      style: TextStyle(
                        fontSize: 12,
                        color: isSelected
                            ? Colors.white
                            : const Color(0xFF355982),
                      ),
                    ),
                    selected: isSelected,
                    selectedColor: const Color(0xFF355982),
                    backgroundColor: Colors.white,
                    onSelected: (_) => auditProvider.loadLogs(targetType: key),
                  ),
                );
              }).toList(),
            ),
          ),
          const SizedBox(height: 12),
          Expanded(
            child: auditProvider.isLoading
                ? const Center(child: CircularProgressIndicator())
                : logs.isEmpty
                    ? const Center(
                        child: Padding(
                          padding: EdgeInsets.all(24),
                          child: Text(
                            'Belum ada riwayat aktivitas admin yang tercatat.',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 13,
                              color: Color(0xFF64748B),
                            ),
                          ),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: () => auditProvider.loadLogs(),
                        child: ListView.builder(
                          padding: const EdgeInsets.fromLTRB(16, 0, 16, 16),
                          itemCount: logs.length,
                          itemBuilder: (context, index) =>
                              _buildLogTile(logs[index]),
                        ),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildLogTile(AdminAuditLog log) {
    final badgeColor = _actionColor(log.actionType);
    final formattedTime = DateFormat('dd MMM yyyy, HH:mm').format(log.createdAt);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: badgeColor.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  log.actionType,
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.bold,
                    color: badgeColor,
                  ),
                ),
              ),
              Text(
                formattedTime,
                style: const TextStyle(
                  fontSize: 11,
                  color: Color(0xFF64748B),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            log.summary,
            style: const TextStyle(
              fontSize: 13,
              fontWeight: FontWeight.bold,
              color: Color(0xFF0F172A),
            ),
          ),
          if (log.note != null && log.note!.trim().isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              'Catatan: ${log.note}',
              style: const TextStyle(
                fontSize: 12,
                color: Color(0xFF475569),
              ),
            ),
          ],
          const SizedBox(height: 4),
          Text(
            'ID Target: ${log.targetId}',
            style: const TextStyle(
              fontSize: 11,
              color: Color(0xFF94A3B8),
            ),
          ),
        ],
      ),
    );
  }
}
