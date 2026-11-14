import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../providers/auth_provider.dart';
import '../providers/tutor_provider.dart';
import '../providers/payout_provider.dart';
import '../providers/booking_provider.dart';
import '../providers/dispute_provider.dart';
import '../providers/material_provider.dart';
import 'dashboard/dashboard_screen.dart';
import 'users/user_management_screen.dart';
import 'tutors/tutor_verification_screen.dart';
import 'payouts/payout_approval_screen.dart';
import 'bookings/booking_monitor_screen.dart';
import 'materials/material_management_screen.dart';

class MainNavigationScreen extends StatefulWidget {
  const MainNavigationScreen({Key? key}) : super(key: key);

  @override
  State<MainNavigationScreen> createState() => _MainNavigationScreenState();
}

class _MainNavigationScreenState extends State<MainNavigationScreen> {
  int _currentIndex = 0;
  final List<int> _navigationHistory = [0];

  final List<String> _titles = [
    'Dashboard',
    'Daftar Pengguna',
    'Verifikasi Tentor',
    'Pencairan Dana',
    'Monitor Sesi',
    'Bank Soal & Modul',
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
    // Muat data badge & monitor segera setelah login berhasil.
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<TutorProvider>(context, listen: false).fetchPendingTutors();
      Provider.of<PayoutProvider>(context, listen: false).fetchPayouts();
      Provider.of<BookingProvider>(context, listen: false).fetchBookings();
      Provider.of<DisputeProvider>(context, listen: false).fetchDisputes();
      Provider.of<MaterialProvider>(context, listen: false).fetchMaterials();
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

    final pendingTutorCount = tutorProvider.pendingTutors.length;
    final pendingPayoutCount = payoutProvider.payouts.length;

    final List<Widget> screens = [
      DashboardScreen(onNavigateTab: _onTabTapped),
      const UserManagementScreen(),
      const TutorVerificationScreen(),
      const PayoutApprovalScreen(),
      const BookingMonitorScreen(),
      const MaterialManagementScreen(),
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
            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18),
          ),
          actions: [
            // Profile Avatar & Logout button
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
        bottomNavigationBar: BottomNavigationBar(
          currentIndex: _currentIndex,
          onTap: _onTabTapped,
          type: BottomNavigationBarType.fixed,
          selectedItemColor: const Color(0xFF1E3A8A),
          unselectedItemColor: const Color(0xFF94A3B8),
          selectedFontSize: 11,
          unselectedFontSize: 10,
          items: [
            const BottomNavigationBarItem(
              icon: Icon(Icons.dashboard_outlined),
              activeIcon: Icon(Icons.dashboard),
              label: 'Dashboard',
            ),
            const BottomNavigationBarItem(
              icon: Icon(Icons.people_alt_outlined),
              activeIcon: Icon(Icons.people_alt),
              label: 'Pengguna',
            ),
            BottomNavigationBarItem(
              icon: pendingTutorCount > 0
                  ? Badge(
                      label: Text('$pendingTutorCount'),
                      child: const Icon(Icons.person_add_outlined),
                    )
                  : const Icon(Icons.person_add_outlined),
              activeIcon: pendingTutorCount > 0
                  ? Badge(
                      label: Text('$pendingTutorCount'),
                      child: const Icon(Icons.person_add),
                    )
                  : const Icon(Icons.person_add),
              label: 'Tentor',
            ),
            BottomNavigationBarItem(
              icon: pendingPayoutCount > 0
                  ? Badge(
                      label: Text('$pendingPayoutCount'),
                      child: const Icon(Icons.payments_outlined),
                    )
                  : const Icon(Icons.payments_outlined),
              activeIcon: pendingPayoutCount > 0
                  ? Badge(
                      label: Text('$pendingPayoutCount'),
                      child: const Icon(Icons.payments),
                    )
                  : const Icon(Icons.payments),
              label: 'Pencairan',
            ),
            const BottomNavigationBarItem(
              icon: Icon(Icons.event_note_outlined),
              activeIcon: Icon(Icons.event_note),
              label: 'Monitor',
            ),
            const BottomNavigationBarItem(
              icon: Icon(Icons.folder_shared_outlined),
              activeIcon: Icon(Icons.folder_shared),
              label: 'Bank Soal',
            ),
          ],
        ),
      ),
    );
  }
}
