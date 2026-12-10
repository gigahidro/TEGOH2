import 'package:flutter/material.dart';
import 'package:fl_chart/fl_chart.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../../providers/dispute_provider.dart';
import '../../providers/dashboard_provider.dart';
import '../../providers/auth_provider.dart';
import '../../providers/tutor_provider.dart';
import '../../providers/payout_provider.dart';
import '../../models/dashboard_stats.dart';
import '../disputes/dispute_management_screen.dart';
import '../wallet/wallet_approval_screen.dart';
import '../payouts/payout_approval_screen.dart';
import '../tutors/tutor_verification_screen.dart';

class DashboardScreen extends StatefulWidget {
  final void Function(int index, {int masterSubTab}) onNavigateTab;
  const DashboardScreen({super.key, required this.onNavigateTab});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _refreshData();
    });
  }

  Future<void> _refreshData() async {
    await Future.wait([
      Provider.of<DashboardProvider>(context, listen: false).fetchStats(),
      Provider.of<DisputeProvider>(context, listen: false).fetchDisputes(),
      Provider.of<TutorProvider>(context, listen: false).fetchPendingTutors(),
      Provider.of<PayoutProvider>(context, listen: false).fetchPayouts(),
    ]);
  }

  String _formatCompactCurrency(double value) {
    if (value >= 1000000000) {
      return 'Rp ${(value / 1000000000).toStringAsFixed(value % 1000000000 == 0 ? 0 : 1)} M';
    }
    if (value >= 1000000) {
      return 'Rp ${(value / 1000000).toStringAsFixed(value % 1000000 == 0 ? 0 : 1)} jt';
    }
    if (value >= 1000) {
      return 'Rp ${(value / 1000).toStringAsFixed(0)} rb';
    }
    return 'Rp ${value.toStringAsFixed(0)}';
  }

  @override
  Widget build(BuildContext context) {
    final currencyFormat = NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);
    final disputeProvider = Provider.of<DisputeProvider>(context);
    final dashboardProvider = Provider.of<DashboardProvider>(context);
    final tutorProvider = Provider.of<TutorProvider>(context);
    final payoutProvider = Provider.of<PayoutProvider>(context);

    final openDisputesCount = disputeProvider.openDisputeCount;
    final stats = dashboardProvider.stats;

    final pendingTutorsCount = tutorProvider.pendingTutors.length;
    final pendingPayoutsCount = payoutProvider.payouts.length;
    final pendingTopupsCount = stats?.pendingTopupsCount ?? 0;

    final int totalActionItems = pendingTopupsCount + pendingPayoutsCount + pendingTutorsCount + openDisputesCount;

    return RefreshIndicator(
      onRefresh: _refreshData,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16.0),
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 1040),
            child: LayoutBuilder(
              builder: (context, constraints) {
                final bool isWide = constraints.maxWidth >= 720;
                final int gridColumns = isWide ? 4 : 2;
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
            // Calm Editorial Header
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      color: const Color(0xFFEFF6FF),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFBFDBFE)),
                    ),
                    child: const Icon(Icons.shield_outlined, color: Color(0xFF355982), size: 22),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Pusat Operasional TEGOH',
                          style: TextStyle(
                            color: Color(0xFF64748B),
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            letterSpacing: 0.3,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          Provider.of<AuthProvider>(context, listen: false).currentUser?.name ?? 'Administrator',
                          style: const TextStyle(
                            color: Color(0xFF0F172A),
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(
                      color: totalActionItems > 0 ? const Color(0xFFFFFBEB) : const Color(0xFFECFDF5),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: totalActionItems > 0 ? const Color(0xFFFDE68A) : const Color(0xFFA7F3D0),
                      ),
                    ),
                    child: Text(
                      totalActionItems > 0 ? '$totalActionItems Perlu Aksi' : 'Antrean Bersih',
                      style: TextStyle(
                        color: totalActionItems > 0 ? const Color(0xFFB45309) : const Color(0xFF047857),
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            if (dashboardProvider.isFromCache && stats != null) ...[
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                margin: const EdgeInsets.only(bottom: 12),
                decoration: BoxDecoration(
                  color: Colors.amber.shade50,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: Colors.amber.shade300),
                ),
                child: Row(
                  children: [
                    Icon(Icons.offline_pin_outlined, size: 16, color: Colors.amber.shade900),
                    const SizedBox(width: 8),
                    Expanded(
                      child: Text(
                        dashboardProvider.lastSyncedAt != null
                            ? 'Mode Offline: menampilkan cache SQLite (${DateFormat('dd/MM HH:mm').format(dashboardProvider.lastSyncedAt!)})'
                            : 'Mode Offline: menampilkan data cache lokal SQLite.',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w600,
                          color: Colors.amber.shade900,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],

            // Stat Cards Grid (2-col mobile / 3-col desktop -> 6 balanced cards)
            GridView.count(
              crossAxisCount: isWide ? 3 : 2,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              childAspectRatio: isWide ? 1.8 : 1.45,
              children: [
                _buildStatCard(
                  title: 'Pendapatan Bersih',
                  value: stats == null ? '-' : currencyFormat.format(stats.totalRevenue),
                  subtitle: 'Fee platform bersih',
                  icon: Icons.trending_up_outlined,
                  color: const Color(0xFF047857),
                ),
                _buildStatCard(
                  title: 'Omzet Sesi',
                  value: stats == null ? '-' : currencyFormat.format(stats.grossRevenue),
                  subtitle: stats == null ? '-' : '${stats.completedBookings} sesi selesai',
                  icon: Icons.receipt_long_outlined,
                  color: const Color(0xFF2563EB),
                ),
                _buildStatCard(
                  title: 'Saldo Tentor',
                  value: stats == null ? '-' : currencyFormat.format(stats.tutorWalletBalance),
                  subtitle: 'Belum ditarik tentor',
                  icon: Icons.payments_outlined,
                  color: const Color(0xFFC2410C),
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const PayoutApprovalScreen()),
                  ).then((_) => _refreshData()),
                ),
                _buildStatCard(
                  title: 'Saldo Murid',
                  value: stats == null ? '-' : currencyFormat.format(stats.studentWalletBalance),
                  subtitle: 'Deposit & refund aktif',
                  icon: Icons.account_balance_wallet_outlined,
                  color: const Color(0xFF0F766E),
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const WalletApprovalScreen()),
                  ).then((_) => _refreshData()),
                ),
                _buildStatCard(
                  title: 'Sesi Belum Selesai',
                  value: stats == null ? '-' : '${stats.unfinishedSessionsCount} Sesi',
                  subtitle: stats == null ? '-' : 'Escrow ${currencyFormat.format(stats.escrowHeldAmount)}',
                  icon: Icons.schedule_outlined,
                  color: const Color(0xFFB45309),
                  onTap: () => widget.onNavigateTab(1),
                ),
                _buildStatCard(
                  title: 'Tentor Aktif',
                  value: stats == null ? '-' : '${stats.totalTutors} Tentor',
                  subtitle: stats == null ? '-' : '${stats.pendingTutors} menunggu review',
                  icon: Icons.school_outlined,
                  color: const Color(0xFF355982),
                  onTap: () => widget.onNavigateTab(2, masterSubTab: 0),
                ),
              ],
            ),
            const SizedBox(height: 12),

            // Cash Reconciliation Bar
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(Icons.account_balance_outlined, size: 18, color: Color(0xFF355982)),
                  ),
                  const SizedBox(width: 12),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Total Kas di Rekening TEGOH',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF0F172A)),
                        ),
                        SizedBox(height: 2),
                        Text(
                          'Bersih + Saldo Tentor + Saldo Murid + Escrow',
                          style: TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                        ),
                      ],
                    ),
                  ),
                  Text(
                    stats == null ? '-' : currencyFormat.format(stats.totalPlatformCash),
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF355982),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),

            // ACTION INBOX HEADER
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Row(
                  children: [
                    const Text(
                      'Kotak Tindakan',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                        color: Color(0xFF0F172A),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                      decoration: BoxDecoration(
                        color: totalActionItems > 0 ? const Color(0xFFFEF2F2) : const Color(0xFFF0FDF4),
                        borderRadius: BorderRadius.circular(8),
                        border: Border.all(
                          color: totalActionItems > 0 ? Colors.red.shade300 : Colors.green.shade300,
                        ),
                      ),
                      child: Text(
                        totalActionItems > 0 ? '$totalActionItems Pending' : 'Semua Beres',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: totalActionItems > 0 ? Colors.red.shade700 : Colors.green.shade700,
                        ),
                      ),
                    ),
                  ],
                ),
                IconButton(
                  icon: const Icon(Icons.refresh, size: 20, color: Color(0xFF64748B)),
                  tooltip: 'Segarkan Antrean',
                  onPressed: _refreshData,
                ),
              ],
            ),
            const SizedBox(height: 8),

            // ACTION INBOX LIST / ZERO-STATE
            if (totalActionItems == 0) ...[
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(vertical: 24, horizontal: 20),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFE2E8F0)),
                ),
                child: Column(
                  children: [
                    Icon(Icons.check_circle_outline, size: 44, color: Colors.green.shade600),
                    const SizedBox(height: 10),
                    const Text(
                      'Semua Antrean Operasional Selesai',
                      style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Color(0xFF0F172A)),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Tidak ada deposit murid, payout tentor, atau pendaftar baru yang menunggu konfirmasi saat ini.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                    ),
                  ],
                ),
              ),
            ] else ...[
              // Action Item 1: Deposit Murid
              if (pendingTopupsCount > 0)
                _buildActionInboxTile(
                  icon: Icons.account_balance_wallet,
                  iconColor: const Color(0xFF0D9488),
                  iconBg: const Color(0xFFCCFBF1),
                  title: 'Verifikasi Deposit Murid',
                  subtitle: '$pendingTopupsCount permintaan transfer deposit butuh konfirmasi mutasi bank.',
                  actionLabel: 'Periksa Deposit',
                  onAction: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const WalletApprovalScreen()),
                    ).then((_) => _refreshData());
                  },
                ),

              // Action Item 2: Pencairan Dana (Payout) Tentor
              if (pendingPayoutsCount > 0)
                _buildActionInboxTile(
                  icon: Icons.payments_outlined,
                  iconColor: Colors.orange.shade800,
                  iconBg: const Color(0xFFFEF3C7),
                  title: 'Pencairan Dana (Payout) Tentor',
                  subtitle: '$pendingPayoutsCount pengajuan penarikan dana menunggu transfer & foto bukti.',
                  actionLabel: 'Proses Transfer',
                  onAction: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const PayoutApprovalScreen()),
                    ).then((_) => _refreshData());
                  },
                ),

              // Action Item 3: Verifikasi Tentor Baru
              if (pendingTutorsCount > 0)
                _buildActionInboxTile(
                  icon: Icons.person_add_alt_1,
                  iconColor: const Color(0xFF355982),
                  iconBg: const Color(0xFFDBEAFE),
                  title: 'Verifikasi Calon Tentor',
                  subtitle: '$pendingTutorsCount pendaftar tentor menunggu review dokumen KTP/CV/Ijazah.',
                  actionLabel: 'Review Berkas',
                  onAction: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const TutorVerificationScreen()),
                    ).then((_) => _refreshData());
                  },
                ),

              // Action Item 4: Mediasi Sengketa
              if (openDisputesCount > 0)
                _buildActionInboxTile(
                  icon: Icons.gavel,
                  iconColor: Colors.red.shade700,
                  iconBg: const Color(0xFFFEE2E2),
                  title: 'Mediasi Sengketa Escrow',
                  subtitle: '$openDisputesCount laporan komplain sesi les membutuhkan mediasi admin.',
                  actionLabel: 'Buka Mediasi',
                  onAction: () {
                    Navigator.push(
                      context,
                      MaterialPageRoute(builder: (_) => const DisputeManagementScreen()),
                    ).then((_) => _refreshData());
                  },
                ),
            ],
            const SizedBox(height: 10),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                _buildQueueShortcut(
                  label: 'Deposit Murid',
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const WalletApprovalScreen()),
                  ).then((_) => _refreshData()),
                ),
                _buildQueueShortcut(
                  label: 'Payout Tentor',
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const PayoutApprovalScreen()),
                  ).then((_) => _refreshData()),
                ),
                _buildQueueShortcut(
                  label: 'Verifikasi Tentor',
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const TutorVerificationScreen()),
                  ).then((_) => _refreshData()),
                ),
                _buildQueueShortcut(
                  label: 'Mediasi Sengketa',
                  onTap: () => Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const DisputeManagementScreen()),
                  ).then((_) => _refreshData()),
                ),
              ],
            ),
            const SizedBox(height: 24),

            // REVENUE CHART SECTION
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Pendapatan Bersih (7 Hari)',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A),
                  ),
                ),
                Text(
                  'Bersih: ${stats == null ? "-" : currencyFormat.format(stats.totalRevenue)}',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF047857)),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Container(
              height: 220,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: _buildRevenueChart(stats?.weeklyRevenue ?? const []),
            ),
            const SizedBox(height: 24),

            // MASTER DATA & KATALOG SHORTCUT (2x2)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Pusat Data & Katalog',
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.bold,
                    color: Color(0xFF0F172A),
                  ),
                ),
                TextButton(
                  onPressed: () => widget.onNavigateTab(2), // Master Hub
                  child: const Text('Buka Semua →', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF355982))),
                ),
              ],
            ),
            const SizedBox(height: 8),

            GridView.count(
              crossAxisCount: gridColumns,
              crossAxisSpacing: 10,
              mainAxisSpacing: 10,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              childAspectRatio: isWide ? 2.6 : 2.2,
              children: [
                _buildMasterTile(
                  icon: Icons.people_outline,
                  label: 'Pengguna & Tentor',
                  onTap: () => widget.onNavigateTab(2, masterSubTab: 0),
                ),
                _buildMasterTile(
                  icon: Icons.school_outlined,
                  label: 'Mata Pelajaran',
                  onTap: () => widget.onNavigateTab(2, masterSubTab: 1),
                ),
                _buildMasterTile(
                  icon: Icons.map_outlined,
                  label: 'Zona & Wilayah',
                  onTap: () => widget.onNavigateTab(2, masterSubTab: 2),
                ),
                _buildMasterTile(
                  icon: Icons.folder_shared_outlined,
                  label: 'Bank Soal / Modul',
                  onTap: () => widget.onNavigateTab(2, masterSubTab: 3),
                ),
              ],
            ),
            const SizedBox(height: 16),
          ],
        );
              },
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildQueueShortcut({
    required String label,
    required VoidCallback onTap,
  }) {
    return OutlinedButton(
      onPressed: onTap,
      style: OutlinedButton.styleFrom(
        foregroundColor: const Color(0xFF355982),
        backgroundColor: Colors.white,
        side: const BorderSide(color: Color(0xFFE2E8F0)),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      ),
      child: Text(label, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
    );
  }

  Widget _buildActionInboxTile({
    required IconData icon,
    required Color iconColor,
    required Color iconBg,
    required String title,
    required String subtitle,
    required String actionLabel,
    required VoidCallback onAction,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          CircleAvatar(
            radius: 20,
            backgroundColor: iconBg,
            child: Icon(icon, color: iconColor, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13, color: Color(0xFF0F172A)),
                ),
                const SizedBox(height: 2),
                Text(
                  subtitle,
                  style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF355982),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
              visualDensity: VisualDensity.compact,
            ),
            onPressed: onAction,
            child: Text(actionLabel, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
          ),
        ],
      ),
    );
  }

  Widget _buildMasterTile({
    required IconData icon,
    required String label,
    required VoidCallback onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(10),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            Icon(icon, color: const Color(0xFF355982), size: 20),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                label,
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold, color: Color(0xFF334155)),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildRevenueChart(List<WeeklyRevenue> weeklyRevenue) {
    final items = weeklyRevenue;
    if (items.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada pendapatan sesi selesai minggu ini.',
          style: TextStyle(color: Color(0xFF64748B), fontSize: 12),
        ),
      );
    }

    final maxAmount = items
        .map((e) => e.amount)
        .reduce((a, b) => a > b ? a : b);
    final maxY = maxAmount <= 0 ? 10.0 : maxAmount * 1.25;
    final step = (maxY / 4).ceilToDouble();

    return BarChart(
      BarChartData(
        alignment: BarChartAlignment.spaceAround,
        maxY: maxY,
        barTouchData: BarTouchData(enabled: true),
        titlesData: FlTitlesData(
          show: true,
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              getTitlesWidget: (double value, TitleMeta meta) {
                const style = TextStyle(
                  color: Color(0xFF64748B),
                  fontWeight: FontWeight.bold,
                  fontSize: 11,
                );
                final index = value.toInt();
                final day = index >= 0 && index < items.length
                    ? items[index].day
                    : '';
                if (day.isEmpty) {
                  return const SizedBox.shrink();
                }
                return SideTitleWidget(
                  axisSide: meta.axisSide,
                  space: 4,
                  child: Text(day, style: style),
                );
              },
              reservedSize: 24,
            ),
          ),
          leftTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 44,
              interval: step,
              getTitlesWidget: (value, meta) {
                return Text(
                  _formatCompactCurrency(value),
                  style: const TextStyle(
                    color: Color(0xFF64748B),
                    fontSize: 8,
                  ),
                  overflow: TextOverflow.ellipsis,
                );
              },
            ),
          ),
          topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
          rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
        ),
        gridData: FlGridData(
          show: true,
          drawVerticalLine: false,
          horizontalInterval: step,
        ),
        borderData: FlBorderData(show: false),
        barGroups: List.generate(items.length, (i) {
          final amount = items[i].amount;
          return BarChartGroupData(
            x: i,
            barRods: [
              BarChartRodData(
                toY: amount,
                color: const Color(0xFF2563EB),
                width: 14,
                borderRadius: BorderRadius.circular(4),
              ),
            ],
          );
        }),
      ),
    );
  }

  Widget _buildStatCard({
    required String title,
    required String value,
    String? subtitle,
    required IconData icon,
    required Color color,
    VoidCallback? onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Row(
              children: [
                Icon(icon, color: color, size: 17),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    title,
                    style: const TextStyle(
                      color: Color(0xFF64748B),
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 4),
            Text(
              value,
              style: TextStyle(
                color: color,
                fontSize: 15,
                fontWeight: FontWeight.bold,
              ),
              overflow: TextOverflow.ellipsis,
            ),
            if (subtitle != null) ...[
              const SizedBox(height: 2),
              Text(
                subtitle,
                style: const TextStyle(
                  color: Color(0xFF94A3B8),
                  fontSize: 10,
                  fontWeight: FontWeight.w500,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ],
        ),
      ),
    );
  }
}

