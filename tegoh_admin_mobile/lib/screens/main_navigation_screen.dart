import 'dart:async';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../core/services/firebase_service.dart';
import '../providers/auth_provider.dart';
import '../providers/tutor_provider.dart';
import '../providers/payout_provider.dart';
import '../providers/booking_provider.dart';
import '../providers/dispute_provider.dart';
import '../providers/material_provider.dart';
import '../providers/dashboard_provider.dart';
import '../providers/subject_provider.dart';
import '../providers/district_provider.dart';
import '../providers/notification_provider.dart';
import '../widgets/top_notification_banner.dart';
import 'dashboard/dashboard_screen.dart';
import 'bookings/booking_monitor_screen.dart';
import 'master/master_hub_screen.dart';
import 'notifications/notification_screen.dart';
import 'audit/local_audit_screen.dart';

class MainNavigationScreen extends StatefulWidget {
  const MainNavigationScreen({Key? key}) : super(key: key);

  @override
  State<MainNavigationScreen> createState() => _MainNavigationScreenState();
}

class _MainNavigationScreenState extends State<MainNavigationScreen> {
  int _currentIndex = 0;
  int _masterSubTabIndex = 0;
  final List<int> _navigationHistory = [0];
  StreamSubscription<RemoteMessage>? _fcmSubscription;
  Timer? _notificationPollTimer;

  final List<String> _titles = [
    'Pusat Tindakan & Metrik',
    'Monitoring Sesi Belajar',
    'Pusat Data & Katalog',
  ];

  void _onTabTapped(int index, {int masterSubTab = 0}) {
    setState(() {
      if (index == 2) {
        _masterSubTabIndex = masterSubTab.clamp(0, 3);
      }
      if (_currentIndex != index) {
        _navigationHistory.add(index);
        _currentIndex = index;
      }
    });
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
      Provider.of<NotificationProvider>(context, listen: false)
          .fetchNotifications();

      _fcmSubscription =
          FirebaseService.instance.onForegroundMessage.listen((message) {
        if (!mounted) return;
        final title = message.notification?.title ??
            message.data['title']?.toString() ??
            'TEGOH Admin';
        final body = message.notification?.body ??
            message.data['body']?.toString() ??
            message.data['message']?.toString() ??
            '';
        final notificationId = message.data['notification_id']?.toString();
        final provider =
            Provider.of<NotificationProvider>(context, listen: false);
        provider.addForegroundPushNotification(
          title: title,
          body: body,
          eventType: message.data['type']?.toString() ?? 'FCM_PUSH',
          notificationId: notificationId,
        );
        _presentIncomingBanner(
          title: title,
          body: body,
          dedupKey: notificationId ?? '$title|$body',
        );
      });

      _notificationPollTimer = Timer.periodic(
        const Duration(seconds: 25),
        (_) => _pollServerNotifications(),
      );
    });
  }

  Future<void> _pollServerNotifications() async {
    if (!mounted) return;
    final provider = Provider.of<NotificationProvider>(context, listen: false);
    // Ketika FCM push aktif di Android, push real-time sudah ditangani FCM;
    // polling hanya menyinkronkan badge & daftar secara diam-diam agar tidak ganda.
    final shouldPollBanner = !FirebaseService.instance.isPushActive;
    final freshUnread =
        await provider.fetchNotifications(notifyNew: shouldPollBanner);
    if (!mounted || !shouldPollBanner || freshUnread.isEmpty) return;

    final latest = freshUnread.first;
    await _presentIncomingBanner(
      title: latest.title,
      body: latest.message,
      dedupKey: latest.id,
    );
  }

  Future<void> _presentIncomingBanner({
    required String title,
    required String body,
    String? dedupKey,
  }) async {
    final shownByOs = await FirebaseService.instance.showHeadsUpNotification(
      title: title,
      body: body,
      dedupKey: dedupKey,
    );
    if (!shownByOs && mounted) {
      TopNotificationBanner.show(
        context,
        title: title,
        body: body,
        onTap: () {
          if (!mounted) return;
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => const NotificationScreen(),
            ),
          );
        },
      );
    }
  }

  @override
  void dispose() {
    _notificationPollTimer?.cancel();
    _fcmSubscription?.cancel();
    super.dispose();
  }

  String get _avatarInitials {
    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    final name = authProvider.currentUser?.name.trim() ?? '';
    if (name.isEmpty) return 'AD';
    final parts = name.split(RegExp(r'\s+'));
    if (parts.length == 1) {
      final word = parts[0];
      return word.substring(0, word.length >= 2 ? 2 : 1).toUpperCase();
    }
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  void _showLogoutDialog(AuthProvider authProvider) {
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
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
            onPressed: () {
              Navigator.pop(context);
              authProvider.logout();
            },
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final authProvider = Provider.of<AuthProvider>(context, listen: false);
    final tutorProvider = Provider.of<TutorProvider>(context);
    final payoutProvider = Provider.of<PayoutProvider>(context);
    final disputeProvider = Provider.of<DisputeProvider>(context);
    final dashboardProvider = Provider.of<DashboardProvider>(context);
    final notificationProvider = Provider.of<NotificationProvider>(context);

    final pendingTutorCount = tutorProvider.pendingTutors.length;
    final pendingPayoutCount = payoutProvider.payouts.length;
    final pendingDisputesCount = disputeProvider.openDisputeCount;
    final pendingTopupsCount = dashboardProvider.stats?.pendingTopupsCount ?? 0;

    final totalInboxCount = pendingTutorCount + pendingPayoutCount + pendingDisputesCount + pendingTopupsCount;

    final List<Widget> screens = [
      DashboardScreen(onNavigateTab: _onTabTapped),
      const BookingMonitorScreen(),
      MasterHubScreen(initialTabIndex: _masterSubTabIndex),
    ];

    final bool canGoBack = _currentIndex != 0 || _navigationHistory.length > 1;
    final double screenWidth = MediaQuery.of(context).size.width;
    final bool isWideScreen = screenWidth >= 768;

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
            IconButton(
              tooltip: 'Notifikasi Admin',
              onPressed: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => const NotificationScreen(),
                  ),
                );
              },
              icon: notificationProvider.unreadCount > 0
                  ? Badge(
                      label: Text('${notificationProvider.unreadCount}'),
                      backgroundColor: Colors.red.shade700,
                      child: const Icon(Icons.notifications_outlined),
                    )
                  : const Icon(Icons.notifications_outlined),
            ),
            Padding(
              padding: const EdgeInsets.only(right: 12.0, left: 4.0),
              child: PopupMenuButton<String>(
                tooltip: 'Menu Akun',
                offset: const Offset(0, 44),
                onSelected: (value) {
                  if (value == 'audit') {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => const LocalAuditScreen(),
                      ),
                    );
                  } else if (value == 'logout') {
                    _showLogoutDialog(authProvider);
                  }
                },
                itemBuilder: (context) => [
                  PopupMenuItem<String>(
                    enabled: false,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          authProvider.currentUser?.name ?? 'Administrator',
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 13,
                            color: Color(0xFF0F172A),
                          ),
                        ),
                        if ((authProvider.currentUser?.email ?? '').isNotEmpty)
                          Text(
                            authProvider.currentUser!.email,
                            style: const TextStyle(
                              fontSize: 11,
                              color: Color(0xFF64748B),
                            ),
                          ),
                      ],
                    ),
                  ),
                  const PopupMenuDivider(),
                  const PopupMenuItem<String>(
                    value: 'audit',
                    child: Row(
                      children: [
                        Icon(Icons.history_outlined, size: 18, color: Color(0xFF355982)),
                        SizedBox(width: 10),
                        Text('Riwayat Aktivitas', style: TextStyle(fontSize: 13)),
                      ],
                    ),
                  ),
                  const PopupMenuItem<String>(
                    value: 'logout',
                    child: Row(
                      children: [
                        Icon(Icons.logout, size: 18, color: Colors.red),
                        SizedBox(width: 10),
                        Text('Keluar', style: TextStyle(fontSize: 13, color: Colors.red)),
                      ],
                    ),
                  ),
                ],
                child: Container(
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(color: const Color(0xFFBFDBFE)),
                  ),
                  child: CircleAvatar(
                    radius: 16,
                    backgroundColor: const Color(0xFFEFF6FF),
                    child: Text(
                      _avatarInitials,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.primary,
                        fontWeight: FontWeight.bold,
                        fontSize: 11,
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
        body: SafeArea(
          child: isWideScreen
              ? Row(
                  children: [
                    NavigationRail(
                      selectedIndex: _currentIndex,
                      onDestinationSelected: (index) => _onTabTapped(index),
                      extended: screenWidth >= 1024,
                      backgroundColor: Colors.white,
                      indicatorColor: const Color(0xFFEFF6FF),
                      selectedIconTheme: const IconThemeData(color: Color(0xFF355982)),
                      selectedLabelTextStyle: const TextStyle(
                        color: Color(0xFF355982),
                        fontWeight: FontWeight.bold,
                        fontSize: 13,
                      ),
                      unselectedIconTheme: const IconThemeData(color: Color(0xFF64748B)),
                      unselectedLabelTextStyle: const TextStyle(
                        color: Color(0xFF64748B),
                        fontSize: 13,
                      ),
                      destinations: [
                        NavigationRailDestination(
                          icon: totalInboxCount > 0
                              ? Badge(
                                  label: Text('$totalInboxCount'),
                                  backgroundColor: Colors.red.shade700,
                                  child: const Icon(Icons.inbox_outlined),
                                )
                              : const Icon(Icons.inbox_outlined),
                          selectedIcon: totalInboxCount > 0
                              ? Badge(
                                  label: Text('$totalInboxCount'),
                                  backgroundColor: Colors.red.shade700,
                                  child: const Icon(Icons.inbox),
                                )
                              : const Icon(Icons.inbox),
                          label: const Text('Kotak Tindakan'),
                        ),
                        const NavigationRailDestination(
                          icon: Icon(Icons.event_note_outlined),
                          selectedIcon: Icon(Icons.event_note),
                          label: Text('Monitor Sesi'),
                        ),
                        const NavigationRailDestination(
                          icon: Icon(Icons.layers_outlined),
                          selectedIcon: Icon(Icons.layers),
                          label: Text('Data & Katalog'),
                        ),
                      ],
                    ),
                    const VerticalDivider(width: 1, thickness: 1, color: Color(0xFFE2E8F0)),
                    Expanded(child: screens[_currentIndex]),
                  ],
                )
              : screens[_currentIndex],
        ),
        bottomNavigationBar: isWideScreen
            ? null
            : Container(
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

