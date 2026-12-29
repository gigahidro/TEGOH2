import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../models/admin_subject_item.dart';
import '../../providers/subject_provider.dart';

class SubjectManagementScreen extends StatefulWidget {
  const SubjectManagementScreen({Key? key}) : super(key: key);

  @override
  State<SubjectManagementScreen> createState() => _SubjectManagementScreenState();
}

class _SubjectManagementScreenState extends State<SubjectManagementScreen> {
  final TextEditingController _searchController = TextEditingController();
  String _selectedStatus = 'ALL';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadSubjects();
    });
  }

  Future<void> _loadSubjects() async {
    await Provider.of<SubjectProvider>(context, listen: false).fetchSubjects(
      search: _searchController.text.trim(),
      status: _selectedStatus,
    );
  }

  void _showSubjectDialog({AdminSubjectItem? subject}) {
    final bool isEdit = subject != null;
    final nameController = TextEditingController(text: subject?.name ?? '');
    final categoryController = TextEditingController(text: subject?.category ?? 'SMA');
    bool isActive = subject?.isActive ?? true;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: Text(
            isEdit ? 'Ubah Mata Pelajaran' : 'Tambah Mata Pelajaran Baru',
            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
          ),
          content: SingleChildScrollView(
            child: SizedBox(
              width: 420,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  TextField(
                    controller: nameController,
                    decoration: const InputDecoration(
                      labelText: 'Nama Mata Pelajaran *',
                      hintText: 'Masukkan nama mata pelajaran',
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: categoryController,
                    decoration: const InputDecoration(
                      labelText: 'Kategori / Jenjang',
                      hintText: 'Masukkan kategori atau jenjang',
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 14),
                  SwitchListTile(
                    title: const Text('Status Aktif', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
                    subtitle: Text(
                      isActive ? 'Mata pelajaran tampil di pencarian murid & profil tentor' : 'Disembunyikan dari pilihan les',
                      style: const TextStyle(fontSize: 11),
                    ),
                    value: isActive,
                    activeColor: Colors.green.shade700,
                    contentPadding: EdgeInsets.zero,
                    onChanged: (val) {
                      setDialogState(() => isActive = val);
                    },
                  ),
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
                if (name.isEmpty) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Nama mata pelajaran wajib diisi.'), backgroundColor: Colors.red),
                  );
                  return;
                }

                Navigator.pop(ctx);
                final provider = Provider.of<SubjectProvider>(context, listen: false);
                final String? err;
                if (isEdit) {
                  err = await provider.updateSubject(
                    id: subject.id,
                    name: name,
                    category: categoryController.text.trim().isEmpty ? null : categoryController.text.trim(),
                    isActive: isActive,
                  );
                } else {
                  err = await provider.createSubject(
                    name: name,
                    category: categoryController.text.trim().isEmpty ? null : categoryController.text.trim(),
                    isActive: isActive,
                  );
                }

                // Muat ulang dengan filter dan pencarian yang sedang aktif
                if (mounted && err == null) await _loadSubjects();

                if (mounted) {
                  if (err != null) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(err), backgroundColor: Colors.red),
                    );
                  } else {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(isEdit ? 'Mata pelajaran berhasil diperbarui.' : 'Mata pelajaran baru berhasil ditambahkan.'),
                        backgroundColor: Colors.green,
                      ),
                    );
                  }
                }
              },
              child: Text(isEdit ? 'Simpan Perubahan' : 'Tambah Mapel'),
            ),
          ],
        ),
      ),
    );
  }

  void _confirmDeleteSubject(AdminSubjectItem subject) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Mata Pelajaran?'),
        content: Text('Apakah Anda yakin ingin menghapus "${subject.name}"? Jika sudah terkait tentor/booking, sistem akan menonaktifkannya.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            onPressed: () async {
              Navigator.pop(ctx);
              final provider = Provider.of<SubjectProvider>(context, listen: false);
              final err = await provider.deleteSubject(subject.id);
              if (mounted) {
                if (err != null) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(err), backgroundColor: Colors.red),
                  );
                } else {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Mata pelajaran berhasil dihapus.'), backgroundColor: Colors.green),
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

  @override
  Widget build(BuildContext context) {
    final provider = Provider.of<SubjectProvider>(context);
    final subjects = provider.subjects;

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: Column(
        children: [
          // Header & Search
          Container(
            padding: const EdgeInsets.all(16),
            color: Colors.white,
            child: Column(
              children: [
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _searchController,
                        decoration: InputDecoration(
                          hintText: 'Cari mata pelajaran...',
                          prefixIcon: const Icon(Icons.search, size: 20),
                          suffixIcon: _searchController.text.isNotEmpty
                              ? IconButton(
                                  icon: const Icon(Icons.clear, size: 18),
                                  onPressed: () {
                                    _searchController.clear();
                                    _loadSubjects();
                                  },
                                )
                              : null,
                          isDense: true,
                          contentPadding: const EdgeInsets.symmetric(vertical: 10, horizontal: 12),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(10),
                            borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                          ),
                        ),
                        onSubmitted: (_) => _loadSubjects(),
                      ),
                    ),
                    const SizedBox(width: 8),
                    ElevatedButton.icon(
                      onPressed: () => _showSubjectDialog(),
                      icon: const Icon(Icons.add, size: 18),
                      label: const Text('Tambah', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF355982),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    _buildFilterChip('ALL', 'Semua Status'),
                    const SizedBox(width: 8),
                    _buildFilterChip('ACTIVE', 'Hanya Aktif'),
                    const SizedBox(width: 8),
                    _buildFilterChip('INACTIVE', 'Nonaktif'),
                  ],
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFFE2E8F0)),

          // Subject List
          Expanded(
            child: provider.isLoading
                ? const Center(child: CircularProgressIndicator())
                : subjects.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.menu_book, size: 56, color: Colors.grey.shade400),
                            const SizedBox(height: 12),
                            Text('Belum ada mata pelajaran.', style: TextStyle(color: Colors.grey.shade600, fontSize: 14)),
                          ],
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadSubjects,
                        child: ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: subjects.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 8),
                          itemBuilder: (context, index) {
                            final s = subjects[index];
                            return Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                              ),
                              child: Row(
                                children: [
                                  CircleAvatar(
                                    radius: 18,
                                    backgroundColor: s.isActive ? const Color(0xFFEFF6FF) : const Color(0xFFF1F5F9),
                                    child: Icon(
                                      Icons.school,
                                      size: 18,
                                      color: s.isActive ? const Color(0xFF355982) : Colors.grey,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          s.name,
                                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: Color(0xFF0F172A)),
                                        ),
                                        const SizedBox(height: 4),
                                        Row(
                                          children: [
                                            if (s.category != null && s.category!.isNotEmpty) ...[
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                                decoration: BoxDecoration(
                                                  color: const Color(0xFFF1F5F9),
                                                  borderRadius: BorderRadius.circular(4),
                                                ),
                                                child: Text(
                                                  s.category!,
                                                  style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Color(0xFF475569)),
                                                ),
                                              ),
                                              const SizedBox(width: 6),
                                            ],
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: s.isActive ? Colors.green.shade50 : Colors.red.shade50,
                                                borderRadius: BorderRadius.circular(4),
                                              ),
                                              child: Text(
                                                s.isActive ? 'AKTIF' : 'NONAKTIF',
                                                style: TextStyle(
                                                  fontSize: 9,
                                                  fontWeight: FontWeight.bold,
                                                  color: s.isActive ? Colors.green.shade700 : Colors.red.shade700,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                  PopupMenuButton<String>(
                                    icon: const Icon(Icons.more_vert, size: 20, color: Color(0xFF64748B)),
                                    onSelected: (val) {
                                      if (val == 'EDIT') {
                                        _showSubjectDialog(subject: s);
                                      } else if (val == 'DELETE') {
                                        _confirmDeleteSubject(s);
                                      }
                                    },
                                    itemBuilder: (context) => [
                                      const PopupMenuItem(
                                        value: 'EDIT',
                                        child: Row(
                                          children: [
                                            Icon(Icons.edit, size: 16, color: Color(0xFF355982)),
                                            SizedBox(width: 8),
                                            Text('Ubah', style: TextStyle(fontSize: 12)),
                                          ],
                                        ),
                                      ),
                                      const PopupMenuItem(
                                        value: 'DELETE',
                                        child: Row(
                                          children: [
                                            Icon(Icons.delete, size: 16, color: Colors.red),
                                            SizedBox(width: 8),
                                            Text('Hapus', style: TextStyle(fontSize: 12, color: Colors.red)),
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
    );
  }

  Widget _buildFilterChip(String status, String label) {
    final isSelected = _selectedStatus == status;
    return ChoiceChip(
      label: Text(label),
      selected: isSelected,
      selectedColor: const Color(0xFF355982),
      labelStyle: TextStyle(
        color: isSelected ? Colors.white : const Color(0xFF334155),
        fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
        fontSize: 11,
      ),
      backgroundColor: const Color(0xFFF1F5F9),
      onSelected: (selected) {
        if (selected) {
          setState(() => _selectedStatus = status);
          _loadSubjects();
        }
      },
    );
  }
}

