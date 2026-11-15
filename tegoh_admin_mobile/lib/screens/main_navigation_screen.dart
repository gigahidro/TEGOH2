import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/auth_provider.dart';
import '../providers/tutor_provider.dart';
import '../providers/payout_provider.dart';
import '../providers/booking_provider.dart';
import '../providers/dispute_provider.dart';
import '../providers/material_provider.dart';
import '../providers/dashboard_provider.dart';
import '../providers/subject_provider.dart';
import '../providers/district_provider.dart';
import 'dashboard/dashboard_screen.dart';
import 'bookings/booking_monitor_screen.dart';
import 'master/master_hub_screen.dart';

class MainNavigationScreen extends StatefulWidget {
  const MainNavigationScreen({Key? key}) : super(key: key);

  @override
  State<MainNavigationScreen> createState() => _MainNavigationScreenState();
}

class _MainNavigationScreenState extends State<MainNavigationScreen> {
  int _currentIndex = 0;
  final List<int> _navigationHistory = [0];

  final List<String> _titles = [
    'Pusat Tindakan & Metrik',
    'Monitoring Sesi Belajar',
    'Pusat Data & Katalog',
  ];

  void _onTabTapped(int index) {
    if (_currentIndex != index) {
      setState(() {
        _navigationHistory.add(index);
        _currentIndex = index;
      });
    }
  }

  void _handleBack() {
    if (_navigationHistory.length > 1) {
      setState(() {
        _navigationHistory.removeLast();
        _currentIndex = _navigationHistory.last;
      });
    } else if (_currentIndex != 0) {
      setState(() {
        _currentIndex = 0;
        _navigationHistory.clear();
        _navigationHistory.add(0);
      });
    }
  }

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<TutorProvider>(context, listen: false).fetchPendingTutors();
      Provider.of<PayoutProvider>(context, listen: false).fetchPayouts();
      Provider.of<BookingProvider>(context, listen: false).fetchBookings();
      Provider.of<DisputeProvider>(context, listen: false).fetchDisputes();
      Provider.of<MaterialProvider>(context, listen: false).fetchMaterials();
      Provider.of<SubjectProvider>(context, listen: false).fetchSubjects();
      Provider.of<DistrictProvider>(context, listen: false).fetchDistricts();
    });
  }

  String get _avatarInitials {
    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    final name = authProvider.currentUser?.name.trim() ?? '';
    if (name.isEmpty) return 'AD';
    final parts = name.split(RegExp(r'\s+'));
    if (parts.length == 1) {
      return parts[0].substring(0, 2).toUpperCase();
    }
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  @override
  Widget build(BuildContext context) {
    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    final tutorProvider = Provider.of<TutorProvider>(context);
    final payoutProvider = Provider.of<PayoutProvider>(context);
    final disputeProvider = Provider.of<DisputeProvider>(context);
    final dashboardProvider = Provider.of<DashboardProvider>(context);

    final pendingTutorCount = tutorProvider.pendingTutors.length;
    final pendingPayoutCount = payoutProvider.payouts.length;
    final pendingDisputesCount = disputeProvider.openDisputeCount;
    final pendingTopupsCount = dashboardProvider.stats?.pendingTopupsCount ?? 0;

    final totalInboxCount = pendingTutorCount + pendingPayoutCount + pendingDisputesCount + pendingTopupsCount;

    final List<Widget> screens = [
      DashboardScreen(onNavigateTab: _onTabTapped),
      const BookingMonitorScreen(),
      const MasterHubScreen(),
    ];

    final bool canGoBack = _currentIndex != 0 || _navigationHistory.length > 1;

    return PopScope(
      canPop: !canGoBack,
      onPopInvokedWithResult: (didPop, result) {
        if (didPop) return;
        _handleBack();
      },
      child: Scaffold(
        backgroundColor: const Color(0xFFF8FAFC),
        appBar: AppBar(
          leading: canGoBack
              ? IconButton(
                  icon: const Icon(Icons.arrow_back),
                  tooltip: 'Kembali',
                  onPressed: _handleBack,
                )
              : null,
          title: Text(
            _titles[_currentIndex],
            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 17),
          ),
          actions: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 8.0),
              child: Center(
                child: CircleAvatar(
                  radius: 16,
                  backgroundColor: Colors.white,
                  child: Text(
                    _avatarInitials,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.primary,
                      fontWeight: FontWeight.bold,
                      fontSize: 12,
                    ),
                  ),
                ),
              ),
            ),
            IconButton(
              icon: const Icon(Icons.logout),
              tooltip: 'Keluar (Logout)',
              onPressed: () {
                showDialog(
                  context: context,
                  builder: (context) => AlertDialog(
                    title: const Text('Keluar dari Konsol'),
                    content: const Text('Apakah Anda yakin ingin keluar dari TEGOH Admin Console?'),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.pop(context),
                        child: const Text('Batal'),
                      ),
                      ElevatedButton(
                        style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
                        onPressed: () {
                          Navigator.pop(context);
                          authProvider.logout();
                        },
                        child: const Text('Keluar'),
                      ),
                    ],
                  ),
                );
              },
            ),
          ],
        ),
        body: SafeArea(
          child: screens[_currentIndex],
        ),
        bottomNavigationBar: Container(
          decoration: const BoxDecoration(
            border: Border(top: BorderSide(color: Color(0xFFE2E8F0))),
          ),
          child: BottomNavigationBar(
            currentIndex: _currentIndex,
            onTap: _onTabTapped,
            type: BottomNavigationBarType.fixed,
            selectedItemColor: const Color(0xFF355982),
            unselectedItemColor: const Color(0xFF94A3B8),
            selectedFontSize: 12,
            unselectedFontSize: 11,
            selectedLabelStyle: const TextStyle(fontWeight: FontWeight.bold),
            items: [
              BottomNavigationBarItem(
                icon: totalInboxCount > 0
                    ? Badge(
                        label: Text('$totalInboxCount'),
                        backgroundColor: Colors.red.shade700,
                        child: const Icon(Icons.inbox_outlined),
                      )
                    : const Icon(Icons.inbox_outlined),
                activeIcon: totalInboxCount > 0
                    ? Badge(
                        label: Text('$totalInboxCount'),
                        backgroundColor: Colors.red.shade700,
                        child: const Icon(Icons.inbox),
                      )
                    : const Icon(Icons.inbox),
                label: 'Kotak Tindakan',
              ),
              const BottomNavigationBarItem(
                icon: Icon(Icons.event_note_outlined),
                activeIcon: Icon(Icons.event_note),
                label: 'Monitor Sesi',
              ),
              const BottomNavigationBarItem(
                icon: Icon(Icons.layers_outlined),
                activeIcon: Icon(Icons.layers),
                label: 'Data & Katalog',
              ),
            ],
          ),
        ),
      ),
    );
  }
}

