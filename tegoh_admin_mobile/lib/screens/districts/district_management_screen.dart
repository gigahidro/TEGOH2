import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import '../../models/admin_district_item.dart';
import '../../providers/district_provider.dart';

class DistrictManagementScreen extends StatefulWidget {
  const DistrictManagementScreen({Key? key}) : super(key: key);

  @override
  State<DistrictManagementScreen> createState() => _DistrictManagementScreenState();
}

class _DistrictManagementScreenState extends State<DistrictManagementScreen> {
  final TextEditingController _searchController = TextEditingController();
  String _selectedStatus = 'ALL';

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadDistricts();
    });
  }

  Future<void> _loadDistricts() async {
    await Provider.of<DistrictProvider>(context, listen: false).fetchDistricts(
      search: _searchController.text.trim(),
      status: _selectedStatus,
    );
  }

  void _showDistrictDialog({AdminDistrictItem? district}) {
    final bool isEdit = district != null;
    final nameController = TextEditingController(text: district?.districtName ?? '');
    final cityController = TextEditingController(text: district?.city ?? '');
    final provinceController = TextEditingController(text: district?.province ?? 'Jawa Tengah');
    bool isActive = district?.isActive ?? true;

    showDialog(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (context, setDialogState) => AlertDialog(
          title: Text(
            isEdit ? 'Ubah Zona Wilayah' : 'Tambah Zona Wilayah Baru',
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
                      labelText: 'Nama Kecamatan / Wilayah *',
                      hintText: 'Masukkan nama kecamatan',
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: cityController,
                    decoration: const InputDecoration(
                      labelText: 'Kota / Kabupaten *',
                      hintText: 'Masukkan nama kota atau kabupaten',
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: provinceController,
                    decoration: const InputDecoration(
                      labelText: 'Provinsi',
                      hintText: 'Masukkan nama provinsi',
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 14),
                  SwitchListTile(
                    title: const Text('Status Jangkauan Aktif', style: TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
                    subtitle: Text(
                      isActive ? 'Wilayah dapat dipilih saat pemesanan & cakupan tentor' : 'Jangkauan dinonaktifkan sementara',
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
                final city = cityController.text.trim();
                if (name.isEmpty || city.isEmpty) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Nama kecamatan dan kota wajib diisi.'), backgroundColor: Colors.red),
                  );
                  return;
                }

                Navigator.pop(ctx);
                final provider = Provider.of<DistrictProvider>(context, listen: false);
                final String? err;
                if (isEdit) {
                  err = await provider.updateDistrict(
                    id: district.id,
                    districtName: name,
                    city: city,
                    province: provinceController.text.trim().isEmpty ? 'Jawa Tengah' : provinceController.text.trim(),
                    isActive: isActive,
                  );
                } else {
                  err = await provider.createDistrict(
                    districtName: name,
                    city: city,
                    province: provinceController.text.trim().isEmpty ? 'Jawa Tengah' : provinceController.text.trim(),
                    isActive: isActive,
                  );
                }

                // Muat ulang dengan filter dan pencarian yang sedang aktif
                if (mounted && err == null) await _loadDistricts();

                if (mounted) {
                  if (err != null) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text(err), backgroundColor: Colors.red),
                    );
                  } else {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(isEdit ? 'Zona wilayah berhasil diperbarui.' : 'Zona wilayah baru berhasil ditambahkan.'),
                        backgroundColor: Colors.green,
                      ),
                    );
                  }
                }
              },
              child: Text(isEdit ? 'Simpan' : 'Tambah Zona'),
            ),
          ],
        ),
      ),
    );
  }

  void _confirmDeleteDistrict(AdminDistrictItem district) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Zona Wilayah?'),
        content: Text('Apakah Anda yakin ingin menghapus "${district.districtName}, ${district.city}"? Jika sudah terkait pesanan, sistem akan menonaktifkannya.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            onPressed: () async {
              Navigator.pop(ctx);
              final provider = Provider.of<DistrictProvider>(context, listen: false);
              final err = await provider.deleteDistrict(district.id);
              if (mounted) {
                if (err != null) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(err), backgroundColor: Colors.red),
                  );
                } else {
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Zona wilayah berhasil dihapus.'), backgroundColor: Colors.green),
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
    final provider = Provider.of<DistrictProvider>(context);
    final districts = provider.districts;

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
                          hintText: 'Cari kecamatan / kota...',
                          prefixIcon: const Icon(Icons.search, size: 20),
                          suffixIcon: _searchController.text.isNotEmpty
                              ? IconButton(
                                  icon: const Icon(Icons.clear, size: 18),
                                  onPressed: () {
                                    _searchController.clear();
                                    _loadDistricts();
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
                        onSubmitted: (_) => _loadDistricts(),
                      ),
                    ),
                    const SizedBox(width: 8),
                    ElevatedButton.icon(
                      onPressed: () => _showDistrictDialog(),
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
                    _buildFilterChip('ALL', 'Semua'),
                    const SizedBox(width: 8),
                    _buildFilterChip('ACTIVE', 'Aktif'),
                    const SizedBox(width: 8),
                    _buildFilterChip('INACTIVE', 'Nonaktif'),
                  ],
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFFE2E8F0)),

          // District List
          Expanded(
            child: provider.isLoading
                ? const Center(child: CircularProgressIndicator())
                : districts.isEmpty
                    ? Center(
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(Icons.location_city, size: 56, color: Colors.grey.shade400),
                            const SizedBox(height: 12),
                            Text('Belum ada data kecamatan/kota.', style: TextStyle(color: Colors.grey.shade600, fontSize: 14)),
                          ],
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadDistricts,
                        child: ListView.separated(
                          padding: const EdgeInsets.all(16),
                          itemCount: districts.length,
                          separatorBuilder: (_, __) => const SizedBox(height: 8),
                          itemBuilder: (context, index) {
                            final d = districts[index];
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
                                    backgroundColor: d.isActive ? const Color(0xFFF0FDF4) : const Color(0xFFF1F5F9),
                                    child: Icon(
                                      Icons.map,
                                      size: 18,
                                      color: d.isActive ? const Color(0xFF15803D) : Colors.grey,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          d.districtName,
                                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 14, color: Color(0xFF0F172A)),
                                        ),
                                        const SizedBox(height: 4),
                                        Row(
                                          children: [
                                            Text(
                                              '${d.city}, ${d.province}',
                                              style: TextStyle(fontSize: 11, color: Colors.grey.shade700),
                                            ),
                                            const SizedBox(width: 8),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: d.isActive ? Colors.green.shade50 : Colors.red.shade50,
                                                borderRadius: BorderRadius.circular(4),
                                              ),
                                              child: Text(
                                                d.isActive ? 'AKTIF' : 'NONAKTIF',
                                                style: TextStyle(
                                                  fontSize: 9,
                                                  fontWeight: FontWeight.bold,
                                                  color: d.isActive ? Colors.green.shade700 : Colors.red.shade700,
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
                                        _showDistrictDialog(district: d);
                                      } else if (val == 'DELETE') {
                                        _confirmDeleteDistrict(d);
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
          _loadDistricts();
        }
      },
    );
  }
}

