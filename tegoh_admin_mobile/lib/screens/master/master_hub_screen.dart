import 'package:flutter/material.dart';
import '../users/user_management_screen.dart';
import '../subjects/subject_management_screen.dart';
import '../districts/district_management_screen.dart';
import '../materials/material_management_screen.dart';

class MasterHubScreen extends StatefulWidget {
  final int initialTabIndex;
  const MasterHubScreen({Key? key, this.initialTabIndex = 0}) : super(key: key);

  @override
  State<MasterHubScreen> createState() => _MasterHubScreenState();
}

class _MasterHubScreenState extends State<MasterHubScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(
      length: 4,
      vsync: this,
      initialIndex: widget.initialTabIndex.clamp(0, 3),
    );
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: PreferredSize(
        preferredSize: const Size.fromHeight(48),
        child: Container(
          color: Colors.white,
          child: TabBar(
            controller: _tabController,
            labelColor: const Color(0xFF355982),
            unselectedLabelColor: const Color(0xFF64748B),
            indicatorColor: const Color(0xFF355982),
            indicatorWeight: 3,
            labelStyle: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12),
            unselectedLabelStyle: const TextStyle(fontWeight: FontWeight.normal, fontSize: 12),
            tabs: const [
              Tab(
                icon: Icon(Icons.people_outline, size: 18),
                text: 'Pengguna',
              ),
              Tab(
                icon: Icon(Icons.school_outlined, size: 18),
                text: 'Mapel',
              ),
              Tab(
                icon: Icon(Icons.map_outlined, size: 18),
                text: 'Wilayah',
              ),
              Tab(
                icon: Icon(Icons.folder_shared_outlined, size: 18),
                text: 'Bank Soal',
              ),
            ],
          ),
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: const [
          UserManagementScreen(),
          SubjectManagementScreen(),
          DistrictManagementScreen(),
          MaterialManagementScreen(),
        ],
      ),
    );
  }
}

