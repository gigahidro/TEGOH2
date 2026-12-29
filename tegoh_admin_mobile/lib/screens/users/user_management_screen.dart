import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../models/admin_user_item.dart';
import '../../providers/user_provider.dart';
import '../../providers/tutor_provider.dart';
import '../tutors/tutor_verification_screen.dart';

class UserManagementScreen extends StatefulWidget {
  const UserManagementScreen({Key? key}) : super(key: key);

  @override
  State<UserManagementScreen> createState() => _UserManagementScreenState();
}

class _UserManagementScreenState extends State<UserManagementScreen> {
  final TextEditingController _searchController = TextEditingController();
  String _selectedRole = 'ALL';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadUsers();
    });
  }

  Future<void> _loadUsers() async {
    final provider = Provider.of<UserProvider>(context, listen: false);
    await provider.fetchUsers(
      role: _selectedRole,
      search: _searchController.text,
    );
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  void _showUserFormDialog({AdminUserItem? user}) {
    final isEdit = user != null;
    final nameController = TextEditingController(text: user?.name ?? '');
    final emailController = TextEditingController(text: user?.email ?? '');
    final phoneController = TextEditingController(text: user?.phone ?? '');
    final passwordController = TextEditingController();
    final schoolController = TextEditingController(text: user?.schoolName ?? '');
    final gradeController = TextEditingController(text: user?.grade ?? '');
    final uniController = TextEditingController(text: user?.university ?? '');
    final majorController = TextEditingController(text: user?.major ?? '');
    final rateController = TextEditingController(text: user?.hourlyRate?.toStringAsFixed(0) ?? '50000');

    String role = user?.role ?? 'STUDENT';
    String status = user?.status ?? 'ACTIVE';

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDialogState) {
          return AlertDialog(
            title: Text(
              isEdit ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru',
              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
            ),
            content: SingleChildScrollView(
              child: SizedBox(
                width: 440,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    TextField(
                      controller: nameController,
                      decoration: const InputDecoration(
                        labelText: 'Nama Lengkap *',
                        hintText: 'Masukkan nama lengkap',
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: emailController,
                      keyboardType: TextInputType.emailAddress,
                      decoration: const InputDecoration(
                        labelText: 'Alamat Email *',
                        hintText: 'Masukkan alamat email',
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: phoneController,
                      keyboardType: TextInputType.phone,
                      decoration: const InputDecoration(
                        labelText: 'Nomor WhatsApp / HP',
                        hintText: 'Masukkan nomor WhatsApp',
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      value: role,
                      decoration: const InputDecoration(labelText: 'Peran Akun (Role) *', isDense: true),
                      items: const [
                        DropdownMenuItem(value: 'STUDENT', child: Text('Murid (Student)')),
                        DropdownMenuItem(value: 'TUTOR', child: Text('Tentor (Tutor)')),
                        DropdownMenuItem(value: 'ADMIN', child: Text('Administrator')),
                      ],
                      onChanged: (val) {
                        if (val != null) setDialogState(() => role = val);
                      },
                    ),
                    const SizedBox(height: 12),
                    if (isEdit)
                      DropdownButtonFormField<String>(
                        value: status,
                        decoration: const InputDecoration(labelText: 'Status Akun *', isDense: true),
                        items: const [
                          DropdownMenuItem(value: 'ACTIVE', child: Text('Aktif (ACTIVE)')),
                          DropdownMenuItem(value: 'SUSPENDED', child: Text('Ditangguhkan (SUSPENDED)')),
                          DropdownMenuItem(value: 'BANNED', child: Text('Diblokir (BANNED)')),
                        ],
                        onChanged: (val) {
                          if (val != null) setDialogState(() => status = val);
                        },
                      ),
                    if (isEdit) const SizedBox(height: 12),
                    TextField(
                      controller: passwordController,
                      obscureText: true,
                      decoration: InputDecoration(
                        labelText: isEdit ? 'Kata Sandi Baru (Kosongkan jika tidak diubah)' : 'Kata Sandi *',
                        hintText: 'Minimal 6 karakter',
                        isDense: true,
                      ),
                    ),
                    if (role == 'STUDENT') ...[
                      const SizedBox(height: 12),
                      TextField(
                        controller: schoolController,
                        decoration: const InputDecoration(labelText: 'Asal Sekolah', isDense: true),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: gradeController,
                        decoration: const InputDecoration(labelText: 'Jenjang / Kelas', hintText: 'Masukkan jenjang atau kelas', isDense: true),
                      ),
                    ],
                    if (role == 'TUTOR') ...[
                      const SizedBox(height: 12),
                      TextField(
                        controller: uniController,
                        decoration: const InputDecoration(labelText: 'Asal Kampus / Universitas', isDense: true),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: majorController,
                        decoration: const InputDecoration(labelText: 'Jurusan / Program Studi', isDense: true),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: rateController,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Tarif Mengajar per Jam (Rp)', isDense: true),
                      ),
                    ],
                  ],
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(ctx),
                child: const Text('Batal'),
              ),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF355982),
                  foregroundColor: Colors.white,
                ),
                onPressed: () async {
                  final name = nameController.text.trim();
                  final email = emailController.text.trim();
                  if (name.isEmpty || email.isEmpty) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Nama dan Email wajib diisi.')),
                    );
                    return;
                  }
                  if (!isEdit && passwordController.text.trim().length < 6) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Kata sandi minimal 6 karakter.')),
                    );
                    return;
                  }

                  Navigator.pop(ctx);

                  final provider = Provider.of<UserProvider>(context, listen: false);
                  final payload = <String, dynamic>{
                    'name': name,
                    'email': email,
                    'phone': phoneController.text.trim(),
                    'role': role,
                    'status': status,
                    if (passwordController.text.trim().isNotEmpty) 'password': passwordController.text.trim(),
                    if (role == 'STUDENT') ...{
                      'school_name': schoolController.text.trim(),
                      'grade': gradeController.text.trim(),
                    },
                    if (role == 'TUTOR') ...{
                      'university': uniController.text.trim(),
                      'major': majorController.text.trim(),
                      'hourly_rate': double.tryParse(rateController.text) ?? 50000,
                    },
                  };

                  final error = isEdit
                      ? await provider.updateUser(user.id, payload)
                      : await provider.createUser(payload);

                  // Muat ulang dengan filter peran dan pencarian yang sedang aktif
                  if (mounted && error == null) await _loadUsers();

                  if (mounted) {
                    if (error != null) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(content: Text(error), backgroundColor: Colors.red),
                      );
                    } else {
                      ScaffoldMessenger.of(context).showSnackBar(
                        SnackBar(
                          content: Text(isEdit ? 'Pengguna berhasil diperbarui.' : 'Pengguna baru berhasil ditambahkan.'),
                          backgroundColor: Colors.green,
                        ),
                      );
                    }
                  }
                },
                child: Text(isEdit ? 'Simpan Perubahan' : 'Tambah Pengguna'),
              ),
            ],
          );
        },
      ),
    );
  }

  void _confirmDeleteUser(AdminUserItem user) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Pengguna?'),
        content: Text('Apakah Anda yakin ingin menghapus akun "${user.name}" (${user.email})? Tindakan ini tidak dapat dibatalkan.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            onPressed: () async {
              Navigator.pop(ctx);
              final provider = Provider.of<UserProvider>(context, listen: false);
              final err = await provider.deleteUser(user.id);
              if (mounted) {
                if (err != null) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(err), backgroundColor: Colors.red),
                  );
                } else {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Pengguna berhasil dihapus.'), backgroundColor: Colors.green),
                  );
                }
              }
            },
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
  }

  Color _roleColor(String role) {
    switch (role) {
      case 'ADMIN':
        return Colors.purple.shade700;
      case 'TUTOR':
        return const Color(0xFF355982);
      case 'STUDENT':
      default:
        return Colors.teal.shade700;
    }
  }

  String _roleLabel(String role) {
    switch (role) {
      case 'ADMIN':
        return 'Admin';
      case 'TUTOR':
        return 'Tentor';
      case 'STUDENT':
      default:
        return 'Murid';
    }
  }

  @override
  Widget build(BuildContext context) {
    final userProvider = Provider.of<UserProvider>(context);
    final users = userProvider.users;

    return Container(
      color: const Color(0xFFF8FAFC),
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 1040),
          child: Column(
            children: [
              // Header Segmented Role Filter + Search + Tambah + Verifikasi
              Container(
                padding: const EdgeInsets.all(16),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  border: Border(bottom: BorderSide(color: Color(0xFFE2E8F0))),
                ),
                child: Column(
                  children: [
                    // 4 Segmen Rata Lebar Penuh (Ringkasan + Filter Role)
                    Container(
                      padding: const EdgeInsets.all(4),
                      decoration: BoxDecoration(
                        color: const Color(0xFFF1F5F9),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: Row(
                        children: [
                          _buildRoleSegment('ALL', 'Semua', '${userProvider.stats['total'] ?? 0}'),
                          const SizedBox(width: 4),
                          _buildRoleSegment('STUDENT', 'Murid', '${userProvider.stats['students'] ?? 0}'),
                          const SizedBox(width: 4),
                          _buildRoleSegment('TUTOR', 'Tentor', '${userProvider.stats['tutors'] ?? 0}'),
                          const SizedBox(width: 4),
                          _buildRoleSegment('ADMIN', 'Admin', '${userProvider.stats['admins'] ?? 0}'),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    // Search Input + Tombol Tambah sejajar
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _searchController,
                            onChanged: (_) => setState(() {}),
                            decoration: InputDecoration(
                              hintText: 'Cari nama, email, atau no telepon...',
                              prefixIcon: const Icon(Icons.search, size: 20),
                              suffixIcon: _searchController.text.isNotEmpty
                                  ? IconButton(
                                      icon: const Icon(Icons.clear, size: 18),
                                      onPressed: () {
                                        _searchController.clear();
                                        setState(() {});
                                        _loadUsers();
                                      },
                                    )
                                  : null,
                              isDense: true,
                              filled: true,
                              fillColor: const Color(0xFFF8FAFC),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                                borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                                borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                              ),
                              focusedBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(8),
                                borderSide: const BorderSide(color: Color(0xFF355982)),
                              ),
                            ),
                            onSubmitted: (_) => _loadUsers(),
                          ),
                        ),
                        const SizedBox(width: 8),
                        ElevatedButton.icon(
                          onPressed: () => _showUserFormDialog(),
                          icon: const Icon(Icons.person_add_outlined, size: 16),
                          label: const Text('Tambah', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 12)),
                          style: ElevatedButton.styleFrom(
                            backgroundColor: const Color(0xFF355982),
                            foregroundColor: Colors.white,
                            elevation: 0,
                            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    // Strip Antrean Verifikasi Tentor (lebar penuh, tidak terpotong)
                    Consumer<TutorProvider>(
                      builder: (context, tutorProv, _) {
                        final pendingCount = tutorProv.pendingTutors.length;
                        final hasPending = pendingCount > 0;
                        return InkWell(
                          borderRadius: BorderRadius.circular(8),
                          onTap: () {
                            Navigator.push(
                              context,
                              MaterialPageRoute(builder: (_) => const TutorVerificationScreen()),
                            ).then((_) => _loadUsers());
                          },
                          child: Container(
                            width: double.infinity,
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                            decoration: BoxDecoration(
                              color: hasPending ? const Color(0xFFFEF2F2) : const Color(0xFFF0FDF4),
                              borderRadius: BorderRadius.circular(8),
                              border: Border.all(
                                color: hasPending ? const Color(0xFFFECACA) : const Color(0xFFBBF7D0),
                              ),
                            ),
                            child: Row(
                              children: [
                                Icon(
                                  hasPending ? Icons.person_search_outlined : Icons.verified_user_outlined,
                                  size: 16,
                                  color: hasPending ? Colors.red.shade700 : Colors.green.shade700,
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    hasPending
                                        ? '$pendingCount calon tentor menunggu verifikasi berkas'
                                        : 'Verifikasi Tentor: seluruh antrean bersih',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w600,
                                      color: hasPending ? Colors.red.shade800 : Colors.green.shade800,
                                    ),
                                  ),
                                ),
                                Text(
                                  hasPending ? 'Review' : 'Lihat',
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.bold,
                                    color: hasPending ? Colors.red.shade700 : Colors.green.shade700,
                                  ),
                                ),
                                const SizedBox(width: 2),
                                Icon(
                                  Icons.chevron_right,
                                  size: 16,
                                  color: hasPending ? Colors.red.shade700 : Colors.green.shade700,
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ],
                ),
              ),

          // User List
          Expanded(
            child: userProvider.isLoading
                ? const Center(child: CircularProgressIndicator())
                : users.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.people_outline, size: 56, color: Colors.grey.shade400),
                            const SizedBox(height: 12),
                            Text(
                              'Tidak ada pengguna ditemukan.',
                              style: TextStyle(color: Colors.grey.shade600, fontSize: 14),
                            ),
                          ],
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadUsers,
                        child: ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: users.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 10),
                          itemBuilder: (context, index) {
                            final u = users[index];
                            final rColor = _roleColor(u.role);
                            return Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                                boxShadow: [
                                  BoxShadow(
                                    color: Colors.black.withOpacity(0.02),
                                    blurRadius: 4,
                                    offset: const Offset(0, 2),
                                  ),
                                ],
                              ),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  // Avatar Initials
                                  CircleAvatar(
                                    radius: 20,
                                    backgroundColor: rColor.withOpacity(0.12),
                                    child: Text(
                                      u.name.isNotEmpty ? u.name[0].toUpperCase() : 'U',
                                      style: TextStyle(
                                        color: rColor,
                                        fontWeight: FontWeight.bold,
                                        fontSize: 14,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  // Details
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Expanded(
                                              child: Text(
                                                u.name,
                                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                              ),
                                            ),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: rColor.withOpacity(0.1),
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                _roleLabel(u.role),
                                                style: TextStyle(
                                                  color: rColor,
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 10,
                                                ),
                                              ),
                                            ),
                                            const SizedBox(width: 4),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: u.isActive ? Colors.green.shade50 : Colors.red.shade50,
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Text(
                                                u.status,
                                                style: TextStyle(
                                                  color: u.isActive ? Colors.green.shade700 : Colors.red.shade700,
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 9,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          u.email,
                                          style: TextStyle(color: Colors.grey.shade700, fontSize: 12),
                                        ),
                                        if (u.phone != null && u.phone!.isNotEmpty)
                                          Text(
                                            'WA/Telp: ${u.phone}',
                                            style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                                          ),
                                        if (u.isStudent && u.schoolName != null && u.schoolName!.isNotEmpty)
                                          Text(
                                            'Sekolah: ${u.schoolName} ${u.grade != null ? "(${u.grade})" : ""}',
                                            style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                                          ),
                                        if (u.isTutor && u.university != null && u.university!.isNotEmpty)
                                          Text(
                                            'Pendidikan: ${u.university} - ${u.major ?? ""}',
                                            style: TextStyle(color: Colors.grey.shade600, fontSize: 11),
                                          ),
                                      ],
                                    ),
                                  ),
                                  // Action Popup Menu
                                  PopupMenuButton<String>(
                                    icon: const Icon(Icons.more_vert, size: 20, color: Color(0xFF64748B)),
                                    onSelected: (val) {
                                      if (val == 'EDIT') {
                                        _showUserFormDialog(user: u);
                                      } else if (val == 'DELETE') {
                                        _confirmDeleteUser(u);
                                      }
                                    },
                                    itemBuilder: (context) => [
                                      const PopupMenuItem(
                                        value: 'EDIT',
                                        child: Row(
                                          children: [
                                            Icon(Icons.edit, size: 16, color: Color(0xFF355982)),
                                            SizedBox(width: 8),
                                            Text('Ubah Data', style: TextStyle(fontSize: 12)),
                                          ],
                                        ),
                                      ),
                                      const PopupMenuItem(
                                        value: 'DELETE',
                                        child: Row(
                                          children: [
                                            Icon(Icons.delete, size: 16, color: Colors.red),
                                            SizedBox(width: 8),
                                            Text('Hapus Pengguna', style: TextStyle(fontSize: 12, color: Colors.red)),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            );
                          },
                        ),
                      ),
          ),
        ],
          ),
        ),
      ),
    );
  }

  Widget _buildRoleSegment(String role, String label, String count) {
    final isSelected = _selectedRole == role;
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(8),
        onTap: () {
          if (_selectedRole != role) {
            setState(() => _selectedRole = role);
            _loadUsers();
          }
        },
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 150),
          padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 4),
          decoration: BoxDecoration(
            color: isSelected ? Colors.white : Colors.transparent,
            borderRadius: BorderRadius.circular(8),
            border: isSelected ? Border.all(color: const Color(0xFFCBD5E1)) : null,
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                count,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 14,
                  color: isSelected ? const Color(0xFF355982) : const Color(0xFF334155),
                ),
              ),
              const SizedBox(height: 1),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: isSelected ? FontWeight.bold : FontWeight.w500,
                  color: isSelected ? const Color(0xFF355982) : const Color(0xFF64748B),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

