import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../../providers/wallet_provider.dart';
import '../../models/wallet_transaction_item.dart';

class WalletApprovalScreen extends StatefulWidget {
  const WalletApprovalScreen({Key? key}) : super(key: key);

  @override
  State<WalletApprovalScreen> createState() => _WalletApprovalScreenState();
}

class _WalletApprovalScreenState extends State<WalletApprovalScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  final currencyFormat =
      NumberFormat.currency(locale: 'id_ID', symbol: 'Rp ', decimalDigits: 0);

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 3, vsync: this);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadData();
    });
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    final walletProvider = Provider.of<WalletProvider>(context, listen: false);
    await walletProvider.fetchTransactions();
  }

  void _showProofImage(String imageUrl) {
    showDialog(
      context: context,
      builder: (context) => Dialog(
        backgroundColor: Colors.transparent,
        insetPadding: const EdgeInsets.all(16),
        child: Stack(
          alignment: Alignment.topRight,
          children: [
            Container(
              decoration: BoxDecoration(
                color: Colors.black,
                borderRadius: BorderRadius.circular(16),
              ),
              clipBehavior: Clip.antiAlias,
              child: InteractiveViewer(
                minScale: 0.8,
                maxScale: 4.0,
                child: Image.network(
                  imageUrl,
                  fit: BoxFit.contain,
                  loadingBuilder: (context, child, progress) {
                    if (progress == null) return child;
                    return const SizedBox(
                      height: 300,
                      child: Center(child: CircularProgressIndicator(color: Colors.white)),
                    );
                  },
                  errorBuilder: (context, error, stackTrace) => const SizedBox(
                    height: 200,
                    child: Center(
                      child: Text(
                        'Gagal memuat gambar bukti transfer.',
                        style: TextStyle(color: Colors.white),
                      ),
                    ),
                  ),
                ),
              ),
            ),
            IconButton(
              icon: const CircleAvatar(
                backgroundColor: Colors.black54,
                child: Icon(Icons.close, color: Colors.white, size: 20),
              ),
              onPressed: () => Navigator.pop(context),
            ),
          ],
        ),
      ),
    );
  }

  void _confirmApprove(WalletTransactionItem item) {
    final isDeposit = item.isTopUp;

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(isDeposit ? 'Setujui Deposit Saldo' : 'Selesaikan Pencairan'),
        content: Text(
          isDeposit
              ? 'Pastikan dana transfer sebesar ${currencyFormat.format(item.amount)} telah masuk ke rekening resmi TEGOH.\n\nSaldo akun ${item.userName} akan otomatis bertambah.'
              : 'Pastikan dana sebesar ${currencyFormat.format(item.amount)} telah berhasil ditransfer ke rekening ${item.bankName} ${item.bankAccountNumber} a.n ${item.bankAccountName}.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.green.shade700,
              foregroundColor: Colors.white,
            ),
            onPressed: () async {
              Navigator.pop(context);
              final provider = Provider.of<WalletProvider>(context, listen: false);
              final success = await provider.processTransaction(item.id, 'APPROVE');
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(success
                        ? (isDeposit
                            ? 'Deposit ${currencyFormat.format(item.amount)} untuk ${item.userName} berhasil disetujui!'
                            : 'Pencairan saldo berhasil diselesaikan!')
                        : (provider.error ?? 'Gagal memproses transaksi.')),
                    backgroundColor: success ? Colors.green : Colors.red,
                  ),
                );
              }
            },
            child: const Text('Setujui Sekarang'),
          ),
        ],
      ),
    );
  }

  void _confirmReject(WalletTransactionItem item) {
    final TextEditingController reasonController = TextEditingController();
    final isDeposit = item.isTopUp;

    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(isDeposit ? 'Tolak Permohonan Deposit' : 'Tolak Penarikan Dana'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              isDeposit
                  ? 'Masukkan alasan penolakan bukti transfer untuk ${item.userName}:'
                  : 'Masukkan alasan penolakan pencairan dana (saldo akan otomatis dikembalikan ke akun pengguna):',
            ),
            const SizedBox(height: 12),
            TextField(
              controller: reasonController,
              maxLines: 2,
              decoration: const InputDecoration(
                labelText: 'Alasan Penolakan',
                hintText: 'Contoh: Struk tidak terbaca / dana belum masuk',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red.shade700,
              foregroundColor: Colors.white,
            ),
            onPressed: () async {
              final reason = reasonController.text.trim();
              if (reason.isEmpty) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Alasan penolakan wajib diisi.')),
                );
                return;
              }
              Navigator.pop(context);
              final provider = Provider.of<WalletProvider>(context, listen: false);
              final success = await provider.processTransaction(item.id, 'REJECT', rejectionNote: reason);
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(success
                        ? 'Transaksi telah ditolak.'
                        : (provider.error ?? 'Gagal memproses penolakan.')),
                    backgroundColor: success ? Colors.orange : Colors.red,
                  ),
                );
              }
            },
            child: const Text('Tolak Transaksi'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final walletProvider = Provider.of<WalletProvider>(context);
    final pendingTopUps = walletProvider.pendingTopUps;
    final pendingWithdrawals = walletProvider.pendingWithdrawals;
    final allTransactions = walletProvider.transactions;

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text(
          'Verifikasi Deposit & Dompet',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
        ),
        bottom: TabBar(
          controller: _tabController,
          labelColor: const Color(0xFF355982),
          unselectedLabelColor: const Color(0xFF64748B),
          indicatorColor: const Color(0xFF355982),
          indicatorWeight: 2.5,
          tabs: [
            Tab(text: 'Deposit (${pendingTopUps.length})'),
            Tab(text: 'Tarik Dana (${pendingWithdrawals.length})'),
            const Tab(text: 'Semua Mutasi'),
          ],
        ),
      ),
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 880),
          child: TabBarView(
            controller: _tabController,
            children: [
              _buildTransactionList(pendingTopUps, isTopUpTab: true),
              _buildTransactionList(pendingWithdrawals, isWithdrawTab: true),
              _buildTransactionList(allTransactions),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildTransactionList(List<WalletTransactionItem> items,
      {bool isTopUpTab = false, bool isWithdrawTab = false}) {
    final walletProvider = Provider.of<WalletProvider>(context);

    if (walletProvider.isLoading && items.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    if (items.isEmpty) {
      return RefreshIndicator(
        onRefresh: _loadData,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(32),
          children: [
            const SizedBox(height: 60),
            Icon(Icons.account_balance_wallet_outlined, size: 64, color: Colors.grey.shade400),
            const SizedBox(height: 16),
            Center(
              child: Text(
                isTopUpTab
                    ? 'Tidak ada permohonan deposit pending'
                    : isWithdrawTab
                        ? 'Tidak ada permohonan penarikan dana pending'
                        : 'Belum ada riwayat transaksi dompet',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold, color: Colors.grey.shade700),
              ),
            ),
            const SizedBox(height: 8),
            Center(
              child: Text(
                'Tarik ke bawah untuk menyegarkan data terbaru.',
                style: TextStyle(fontSize: 12, color: Colors.grey.shade500),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _loadData,
      child: ListView.separated(
        padding: const EdgeInsets.all(16),
        itemCount: items.length,
        separatorBuilder: (_, __) => const SizedBox(height: 12),
        itemBuilder: (context, index) {
          final item = items[index];
          return _buildTransactionCard(item);
        },
      ),
    );
  }

  Widget _buildTransactionCard(WalletTransactionItem item) {
    final dateFormat = DateFormat('dd MMM yyyy, HH:mm', 'id_ID');

    Color statusColor;
    String statusLabel;
    switch (item.status) {
      case 'PENDING':
        statusColor = Colors.orange.shade700;
        statusLabel = 'Menunggu Verifikasi';
        break;
      case 'COMPLETED':
        statusColor = Colors.green.shade700;
        statusLabel = 'Berhasil / Selesai';
        break;
      case 'REJECTED':
        statusColor = Colors.red.shade700;
        statusLabel = 'Ditolak';
        break;
      default:
        statusColor = Colors.grey.shade700;
        statusLabel = item.status;
    }

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(12),
        side: BorderSide(color: Colors.grey.shade200),
      ),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Header: User & Status Badge
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Expanded(
                  child: Row(
                    children: [
                      CircleAvatar(
                        radius: 18,
                        backgroundColor: item.isTopUp ? Colors.blue.shade50 : Colors.orange.shade50,
                        child: Icon(
                          item.isTopUp ? Icons.arrow_downward : Icons.arrow_upward,
                          size: 18,
                          color: item.isTopUp ? const Color(0xFF355982) : Colors.orange.shade800,
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item.userName,
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                              overflow: TextOverflow.ellipsis,
                            ),
                            Text(
                              '${item.userRole == 'TUTOR' ? 'Tentor' : 'Siswa'} • ${item.createdAt != null ? dateFormat.format(item.createdAt!) : '-'}',
                              style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  decoration: BoxDecoration(
                    color: statusColor.withOpacity(0.1),
                    borderRadius: BorderRadius.circular(6),
                    border: Border.all(color: statusColor.withOpacity(0.3)),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      color: statusColor,
                      fontSize: 11,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ),
              ],
            ),
            const Divider(height: 20),

            // Nominal Besar
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  item.isTopUp ? 'Nominal Deposit:' : 'Nominal Penarikan:',
                  style: TextStyle(color: Colors.grey.shade600, fontSize: 12),
                ),
                Text(
                  currencyFormat.format(item.amount),
                  style: TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: item.isTopUp ? Colors.green.shade800 : const Color(0xFF355982),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),

            // Info Bank / Pengirim
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.grey.shade50,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.grey.shade200),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.description ?? (item.isTopUp ? 'Deposit Saldo' : 'Penarikan Saldo'),
                    style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 12),
                  ),
                  if (item.bankName != null || item.bankAccountNumber != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      'Rekening: ${item.bankName ?? ''} ${item.bankAccountNumber ?? ''} ${item.bankAccountName != null ? 'a.n ${item.bankAccountName}' : ''}',
                      style: TextStyle(color: Colors.grey.shade700, fontSize: 11),
                    ),
                  ],
                  if (item.adminNotes != null) ...[
                    const SizedBox(height: 4),
                    Text(
                      'Catatan: ${item.adminNotes}',
                      style: TextStyle(color: Colors.red.shade700, fontSize: 11, fontStyle: FontStyle.italic),
                    ),
                  ],
                ],
              ),
            ),

            // Bukti Transfer Gambar (Jika ada)
            if (item.proofFullUrl != null) ...[
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: () => _showProofImage(item.proofFullUrl!),
                icon: const Icon(Icons.image, size: 16),
                label: const Text('Lihat Bukti Struk Transfer', style: TextStyle(fontSize: 12)),
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFF355982),
                  side: const BorderSide(color: Color(0xFF355982)),
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                ),
              ),
            ],

            // Tombol Aksi (Hanya jika PENDING)
            if (item.isPending) ...[
              const SizedBox(height: 16),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () => _confirmReject(item),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: Colors.red.shade700,
                        side: BorderSide(color: Colors.red.shade300),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                      child: const Text('Tolak'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: ElevatedButton(
                      onPressed: () => _confirmApprove(item),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.green.shade700,
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                      child: const Text('Setujui'),
                    ),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }
}

