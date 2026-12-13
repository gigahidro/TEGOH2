import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:file_picker/file_picker.dart';
import '../../models/material_item.dart';
import '../../providers/material_provider.dart';
import '../../providers/subject_provider.dart';

class MaterialManagementScreen extends StatefulWidget {
  const MaterialManagementScreen({Key? key}) : super(key: key);

  @override
  State<MaterialManagementScreen> createState() => _MaterialManagementScreenState();
}

class _MaterialManagementScreenState extends State<MaterialManagementScreen> {
  String _selectedCategory = 'SEMUA';
  String _selectedSubject = 'Semua Mapel';
  final TextEditingController _searchController = TextEditingController();

  final List<String> _subjects = [
    'Semua Mapel',
    'Matematika SMA',
    'Fisika SMA',
    'Kimia SMA',
    'Biologi SMA',
    'Bahasa Inggris SMA',
    'Bahasa Indonesia SMA',
    'Persiapan UTBK/SNBT',
  ];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadMaterials();
      Provider.of<SubjectProvider>(context, listen: false).fetchSubjects(all: true);
    });
  }

  void _loadMaterials() {
    Provider.of<MaterialProvider>(context, listen: false).fetchMaterials(
      category: _selectedCategory,
      subject: _selectedSubject,
      query: _searchController.text.trim(),
    );
  }

  String _formatDate(DateTime dt) {
    try {
      return DateFormat('dd MMM yyyy, HH:mm', 'id_ID').format(dt);
    } catch (_) {
      final d = dt.day.toString().padLeft(2, '0');
      final m = dt.month.toString().padLeft(2, '0');
      final y = dt.year;
      final hr = dt.hour.toString().padLeft(2, '0');
      final min = dt.minute.toString().padLeft(2, '0');
      return '$d/$m/$y $hr:$min';
    }
  }

  String _formatFileSize(int sizeKb) {
    if (sizeKb >= 1024) {
      return '${(sizeKb / 1024).toStringAsFixed(1)} MB';
    }
    return '$sizeKb KB';
  }

  Widget _buildFileTypeIcon(String fileType) {
    switch (fileType.toUpperCase()) {
      case 'PDF':
        return Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.red.shade50,
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(Icons.picture_as_pdf, color: Colors.red, size: 28),
        );
      case 'SLIDE':
        return Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.orange.shade50,
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(Icons.slideshow, color: Colors.orange, size: 28),
        );
      case 'GDRIVE':
      case 'LINK':
        return Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.teal.shade50,
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(Icons.cloud_outlined, color: Colors.teal, size: 28),
        );
      default:
        return Container(
          padding: const EdgeInsets.all(10),
          decoration: BoxDecoration(
            color: Colors.blue.shade50,
            borderRadius: BorderRadius.circular(10),
          ),
          child: const Icon(Icons.description, color: Colors.blue, size: 28),
        );
    }
  }

  void _showDeleteDialog(MaterialItem item) {
    showDialog(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Materi/Soal'),
        content: Text('Apakah Anda yakin ingin menghapus "${item.title}"? Berkas materi ini akan dihapus secara permanen.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.red,
              foregroundColor: Colors.white,
            ),
            onPressed: () async {
              Navigator.pop(ctx);
              final success = await Provider.of<MaterialProvider>(context, listen: false)
                  .deleteMaterial(item.id);
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(
                      success
                          ? 'Materi "${item.title}" berhasil dihapus.'
                          : 'Gagal menghapus materi.',
                    ),
                    backgroundColor: success ? Colors.green : Colors.red,
                  ),
                );
              }
            },
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
  }

  void _showUploadBottomSheet() {
    Provider.of<SubjectProvider>(context, listen: false).fetchSubjects(all: true);
    final titleController = TextEditingController();
    final descController = TextEditingController();
    final urlController = TextEditingController();
    String? selectedFilePath;
    String? selectedFileName;
    Uint8List? selectedFileBytes;
    int? selectedFileSizeKb;
    String sourceMode = 'FILE'; // 'FILE' or 'GDRIVE'
    String selectedSubject = 'Matematika SMA';
    String selectedCat = 'BANK_SOAL';
    String selectedLevel = 'SMA';

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            return Padding(
              padding: EdgeInsets.only(
                bottom: MediaQuery.of(ctx).viewInsets.bottom + 20,
                left: 20,
                right: 20,
                top: 20,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text(
                          'Unggah Modul / Bank Soal',
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF355982),
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close),
                          onPressed: () => Navigator.pop(ctx),
                        ),
                      ],
                    ),
                    const Divider(),
                    const SizedBox(height: 12),
                    TextField(
                      controller: titleController,
                      decoration: const InputDecoration(
                        labelText: 'Judul Modul / Paket Soal *',
                        hintText: 'Judul materi atau modul',
                        border: OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: DropdownButtonFormField<String>(
                            value: selectedCat,
                            decoration: const InputDecoration(
                              labelText: 'Kategori *',
                              border: OutlineInputBorder(),
                              isDense: true,
                            ),
                            items: const [
                              DropdownMenuItem(value: 'BANK_SOAL', child: Text('Bank Soal')),
                              DropdownMenuItem(value: 'MATERI', child: Text('Modul Belajar')),
                            ],
                            onChanged: (val) {
                              if (val != null) setModalState(() => selectedCat = val);
                            },
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: DropdownButtonFormField<String>(
                            value: selectedLevel,
                            decoration: const InputDecoration(
                              labelText: 'Jenjang *',
                              border: OutlineInputBorder(),
                              isDense: true,
                            ),
                            items: const [
                              DropdownMenuItem(value: 'SMA', child: Text('SMA')),
                              DropdownMenuItem(value: 'SMP', child: Text('SMP')),
                              DropdownMenuItem(value: 'SD', child: Text('SD')),
                              DropdownMenuItem(value: 'UMUM', child: Text('Umum / UTBK')),
                            ],
                            onChanged: (val) {
                              if (val != null) setModalState(() => selectedLevel = val);
                            },
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    Consumer<SubjectProvider>(
                      builder: (context, subjectProv, _) {
                        final dynamicSubjects = subjectProv.subjects
                            .where((s) => s.isActive)
                            .map((s) => s.name.trim())
                            .where((s) => s.isNotEmpty)
                            .toList();

                        final defaultList = [
                          'Matematika SMA',
                          'Fisika SMA',
                          'Kimia SMA',
                          'Biologi SMA',
                          'Bahasa Inggris SMA',
                          'Bahasa Indonesia SMA',
                          'Persiapan UTBK/SNBT',
                        ];

                        final Set<String> mergedSet = {...dynamicSubjects, ...defaultList};
                        final availableSubjects = mergedSet.toList()..sort();

                        if (!availableSubjects.contains(selectedSubject)) {
                          selectedSubject = availableSubjects.isNotEmpty
                              ? availableSubjects.first
                              : 'Matematika SMA';
                        }

                        return DropdownButtonFormField<String>(
                          value: selectedSubject,
                          decoration: const InputDecoration(
                            labelText: 'Mata Pelajaran *',
                            border: OutlineInputBorder(),
                            isDense: true,
                          ),
                          items: availableSubjects
                              .map((s) => DropdownMenuItem(value: s, child: Text(s)))
                              .toList(),
                          onChanged: (val) {
                            if (val != null) setModalState(() => selectedSubject = val);
                          },
                        );
                      },
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: descController,
                      maxLines: 2,
                      decoration: const InputDecoration(
                        labelText: 'Deskripsi Singkat',
                        hintText: 'Pembahasan kunci jawaban, ringkasan rumus...',
                        border: OutlineInputBorder(),
                        isDense: true,
                      ),
                    ),
                    const SizedBox(height: 14),
                    const Text(
                      'Sumber Materi *',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF475569),
                      ),
                    ),
                    const SizedBox(height: 6),
                    Container(
                      decoration: BoxDecoration(
                        color: const Color(0xFFF1F5F9),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      padding: const EdgeInsets.all(4),
                      child: Row(
                        children: [
                          Expanded(
                            child: GestureDetector(
                              onTap: () => setModalState(() => sourceMode = 'FILE'),
                              child: Container(
                                padding: const EdgeInsets.symmetric(vertical: 8),
                                decoration: BoxDecoration(
                                  color: sourceMode == 'FILE' ? Colors.white : Colors.transparent,
                                  borderRadius: BorderRadius.circular(6),
                                  boxShadow: sourceMode == 'FILE'
                                      ? [
                                          BoxShadow(
                                            color: Colors.black.withOpacity(0.06),
                                            blurRadius: 4,
                                            offset: const Offset(0, 1),
                                          ),
                                        ]
                                      : null,
                                ),
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(
                                      Icons.upload_file,
                                      size: 16,
                                      color: sourceMode == 'FILE' ? const Color(0xFF355982) : const Color(0xFF64748B),
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      'Unggah Berkas Fisik',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: sourceMode == 'FILE' ? FontWeight.w600 : FontWeight.normal,
                                        color: sourceMode == 'FILE' ? const Color(0xFF355982) : const Color(0xFF64748B),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                          Expanded(
                            child: GestureDetector(
                              onTap: () => setModalState(() => sourceMode = 'GDRIVE'),
                              child: Container(
                                padding: const EdgeInsets.symmetric(vertical: 8),
                                decoration: BoxDecoration(
                                  color: sourceMode == 'GDRIVE' ? Colors.white : Colors.transparent,
                                  borderRadius: BorderRadius.circular(6),
                                  boxShadow: sourceMode == 'GDRIVE'
                                      ? [
                                          BoxShadow(
                                            color: Colors.black.withOpacity(0.06),
                                            blurRadius: 4,
                                            offset: const Offset(0, 1),
                                          ),
                                        ]
                                      : null,
                                ),
                                child: Row(
                                  mainAxisAlignment: MainAxisAlignment.center,
                                  children: [
                                    Icon(
                                      Icons.cloud_outlined,
                                      size: 16,
                                      color: sourceMode == 'GDRIVE' ? const Color(0xFF355982) : const Color(0xFF64748B),
                                    ),
                                    const SizedBox(width: 6),
                                    Text(
                                      'Tautan Google Drive',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: sourceMode == 'GDRIVE' ? FontWeight.w600 : FontWeight.normal,
                                        color: sourceMode == 'GDRIVE' ? const Color(0xFF355982) : const Color(0xFF64748B),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 12),
                    if (sourceMode == 'FILE')
                      Builder(
                        builder: (ctx) {
                          Future<void> pickFile() async {
                            try {
                              final result = await FilePicker.pickFiles(
                                type: FileType.custom,
                                allowedExtensions: ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'zip'],
                                withData: true,
                              );
                              if (result != null && result.files.isNotEmpty) {
                                final picked = result.files.single;
                                setModalState(() {
                                  selectedFileName = picked.name;
                                  selectedFileBytes = picked.bytes;
                                  selectedFilePath = picked.path;
                                  selectedFileSizeKb = (picked.size / 1024).round();
                                });
                              }
                            } catch (e) {
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(
                                  SnackBar(content: Text('Gagal memilih berkas: $e')),
                                );
                              }
                            }
                          }

                          final bool hasFile = (selectedFileBytes != null && selectedFileBytes!.isNotEmpty) ||
                              (selectedFilePath != null && selectedFilePath!.isNotEmpty);

                          if (!hasFile) {
                            return InkWell(
                              onTap: pickFile,
                              borderRadius: BorderRadius.circular(12),
                              child: Container(
                                width: double.infinity,
                                padding: const EdgeInsets.symmetric(vertical: 22, horizontal: 16),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: const Color(0xFFCBD5E1)),
                                ),
                                child: Column(
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(12),
                                      decoration: const BoxDecoration(
                                        color: Color(0xFFEFF6FF),
                                        shape: BoxShape.circle,
                                      ),
                                      child: const Icon(
                                        Icons.file_upload_outlined,
                                        color: Color(0xFF355982),
                                        size: 28,
                                      ),
                                    ),
                                    const SizedBox(height: 10),
                                    const Text(
                                      'Pilih Berkas Dokumen dari Perangkat',
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF355982),
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    const Text(
                                      'Mendukung PDF, DOC, DOCX, PPT, PPTX, ZIP (Maks. 25 MB)',
                                      style: TextStyle(
                                        fontSize: 11,
                                        color: Color(0xFF64748B),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            );
                          } else {
                            return Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF1F5F9),
                                borderRadius: BorderRadius.circular(12),
                                border: Border.all(color: const Color(0xFFCBD5E1)),
                              ),
                              child: Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.all(8),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(8),
                                    ),
                                    child: const Icon(
                                      Icons.insert_drive_file_outlined,
                                      color: Color(0xFF355982),
                                      size: 26,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Text(
                                          selectedFileName ?? 'Berkas Terpilih',
                                          style: const TextStyle(
                                            fontSize: 13,
                                            fontWeight: FontWeight.bold,
                                            color: Color(0xFF0F172A),
                                          ),
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                        ),
                                        const SizedBox(height: 2),
                                        Text(
                                          _formatFileSize(selectedFileSizeKb ?? 0),
                                          style: const TextStyle(
                                            fontSize: 11,
                                            color: Color(0xFF64748B),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  IconButton(
                                    icon: const Icon(Icons.refresh, size: 20, color: Color(0xFF355982)),
                                    tooltip: 'Ganti Berkas',
                                    onPressed: pickFile,
                                  ),
                                  IconButton(
                                    icon: const Icon(Icons.close, size: 20, color: Colors.red),
                                    tooltip: 'Hapus Pilihan',
                                    onPressed: () {
                                      setModalState(() {
                                        selectedFilePath = null;
                                        selectedFileBytes = null;
                                        selectedFileName = null;
                                        selectedFileSizeKb = null;
                                      });
                                    },
                                  ),
                                ],
                              ),
                            );
                          }
                        },
                      )
                    else
                      TextField(
                        controller: urlController,
                        keyboardType: TextInputType.url,
                        decoration: const InputDecoration(
                          labelText: 'Tautan Google Drive (URL) *',
                          hintText: 'https://drive.google.com/...',
                          prefixIcon: Icon(Icons.link),
                          border: OutlineInputBorder(),
                          isDense: true,
                        ),
                      ),
                    const SizedBox(height: 18),
                    SizedBox(
                      width: double.infinity,
                      height: 48,
                      child: ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: const Color(0xFF355982),
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10),
                          ),
                        ),
                        icon: Icon(sourceMode == 'FILE' ? Icons.cloud_upload : Icons.link),
                        label: Text(
                          sourceMode == 'FILE' ? 'Unggah Modul' : 'Simpan Tautan',
                          style: const TextStyle(fontWeight: FontWeight.bold),
                        ),
                        onPressed: () async {
                          final title = titleController.text.trim();
                          if (title.isEmpty) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('Harap isi judul modul/soal.')),
                            );
                            return;
                          }

                          if (sourceMode == 'FILE') {
                            final bool hasFile = (selectedFileBytes != null && selectedFileBytes!.isNotEmpty) ||
                                (selectedFilePath != null && selectedFilePath!.isNotEmpty);
                            if (!hasFile) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Harap pilih berkas dokumen yang akan diunggah.')),
                              );
                              return;
                            }

                            Navigator.pop(ctx);
                            final fileName = selectedFileName ??
                                (selectedFilePath != null ? selectedFilePath!.split(RegExp(r'[/\\]')).last : 'dokumen.pdf');
                            final success = await Provider.of<MaterialProvider>(context, listen: false)
                                .uploadMaterial(
                              title: title,
                              subjectName: selectedSubject,
                              category: selectedCat,
                              educationLevel: selectedLevel,
                              description: descController.text.trim(),
                              filePath: selectedFilePath,
                              fileBytes: selectedFileBytes,
                              fileName: fileName,
                            );

                            if (mounted) {
                              final provider = Provider.of<MaterialProvider>(context, listen: false);
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    success
                                        ? 'Materi "$title" berhasil diunggah!'
                                        : (provider.error ?? 'Gagal mengunggah materi.'),
                                  ),
                                  backgroundColor: success ? Colors.green.shade700 : Colors.red.shade700,
                                ),
                              );
                            }
                          } else {
                            final url = urlController.text.trim();
                            if (url.isEmpty || !url.startsWith('http')) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Harap masukkan tautan Google Drive / URL yang valid (diawali http/https).')),
                              );
                              return;
                            }

                            Navigator.pop(ctx);
                            final success = await Provider.of<MaterialProvider>(context, listen: false)
                                .uploadMaterial(
                              title: title,
                              subjectName: selectedSubject,
                              category: selectedCat,
                              educationLevel: selectedLevel,
                              description: descController.text.trim(),
                              externalUrl: url,
                            );

                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    success
                                        ? 'Tautan materi "$title" berhasil disimpan!'
                                        : 'Gagal menyimpan tautan materi.',
                                  ),
                                  backgroundColor: success ? Colors.green : Colors.red,
                                ),
                              );
                            }
                          }
                        },
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final materialProvider = Provider.of<MaterialProvider>(context);

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: Column(
        children: [
          // Filter & Search Header
          Container(
            padding: const EdgeInsets.all(16),
            color: Colors.white,
            child: Column(
              children: [
                // Search Field
                TextField(
                  controller: _searchController,
                  onSubmitted: (_) => _loadMaterials(),
                  decoration: InputDecoration(
                    hintText: 'Cari modul atau bank soal...',
                    prefixIcon: const Icon(Icons.search, color: Color(0xFF94A3B8)),
                    suffixIcon: _searchController.text.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.clear),
                            onPressed: () {
                              _searchController.clear();
                              _loadMaterials();
                            },
                          )
                        : null,
                    filled: true,
                    fillColor: const Color(0xFFF1F5F9),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide.none,
                    ),
                    isDense: true,
                  ),
                ),
                const SizedBox(height: 12),
                // Category Filter Chips & Tambah Button
                Row(
                  children: [
                    Expanded(
                      child: SingleChildScrollView(
                        scrollDirection: Axis.horizontal,
                        child: Row(
                          children: [
                            _buildFilterChip('SEMUA', 'Semua'),
                            const SizedBox(width: 6),
                            _buildFilterChip('BANK_SOAL', 'Bank Soal'),
                            const SizedBox(width: 6),
                            _buildFilterChip('MATERI', 'Modul Belajar'),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    ElevatedButton.icon(
                      onPressed: _showUploadBottomSheet,
                      icon: const Icon(Icons.add, size: 16),
                      label: const Text('Tambah', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: const Color(0xFF355982),
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),

          if (materialProvider.isOffline)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.amber.shade50,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.amber.shade300),
              ),
              child: Row(
                children: [
                  Icon(Icons.offline_pin_outlined, color: Colors.amber.shade900, size: 16),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Anda sedang offline',
                      style: TextStyle(
                        color: Colors.amber.shade900,
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ],
              ),
            ),

          if (materialProvider.error != null)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              decoration: BoxDecoration(
                color: Colors.red.shade50,
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: Colors.red.shade200),
              ),
              child: Row(
                children: [
                  Icon(Icons.error_outline, color: Colors.red.shade700, size: 18),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      materialProvider.error!,
                      style: TextStyle(color: Colors.red.shade800, fontSize: 12),
                    ),
                  ),
                ],
              ),
            ),

          // Material List
          Expanded(
            child: RefreshIndicator(
              onRefresh: () async => _loadMaterials(),
              child: Builder(
                builder: (context) {
                  if (materialProvider.isLoading && materialProvider.materials.isEmpty) {
                    return const Center(child: CircularProgressIndicator());
                  }

                  if (materialProvider.materials.isEmpty) {
                    return Center(
                      child: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.folder_open, size: 64, color: Colors.grey.shade400),
                          const SizedBox(height: 12),
                          const Text(
                            'Belum ada materi atau bank soal',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                              color: Color(0xFF64748B),
                            ),
                          ),
                          const SizedBox(height: 6),
                          const Text(
                            'Gunakan tombol Tambah di atas untuk mengunggah.',
                            style: TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
                          ),
                        ],
                      ),
                    );
                  }

                  return ListView.separated(
                    padding: const EdgeInsets.only(left: 16, right: 16, top: 16, bottom: 24),
                    itemCount: materialProvider.materials.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (context, index) {
                      final item = materialProvider.materials[index];
                      return Container(
                        padding: const EdgeInsets.all(16),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(12),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withOpacity(0.04),
                              blurRadius: 6,
                              offset: const Offset(0, 2),
                            ),
                          ],
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _buildFileTypeIcon(item.fileType),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        item.title,
                                        style: const TextStyle(
                                          fontWeight: FontWeight.bold,
                                          fontSize: 15,
                                          color: Color(0xFF0F172A),
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      Row(
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                            decoration: BoxDecoration(
                                              color: item.category == 'BANK_SOAL'
                                                  ? Colors.purple.shade50
                                                  : Colors.blue.shade50,
                                              borderRadius: BorderRadius.circular(6),
                                            ),
                                            child: Text(
                                              item.category == 'BANK_SOAL' ? 'Bank Soal' : 'Modul',
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                                color: item.category == 'BANK_SOAL'
                                                    ? Colors.purple.shade700
                                                    : Colors.blue.shade700,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 6),
                                          Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                            decoration: BoxDecoration(
                                              color: Colors.amber.shade50,
                                              borderRadius: BorderRadius.circular(6),
                                            ),
                                            child: Text(
                                              item.subjectName,
                                              style: TextStyle(
                                                fontSize: 11,
                                                fontWeight: FontWeight.w600,
                                                color: Colors.amber.shade900,
                                              ),
                                            ),
                                          ),
                                          if (item.externalUrl != null && item.externalUrl!.isNotEmpty) ...[
                                            const SizedBox(width: 6),
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                              decoration: BoxDecoration(
                                                color: Colors.teal.shade50,
                                                borderRadius: BorderRadius.circular(6),
                                              ),
                                              child: Row(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  Icon(Icons.cloud_outlined, size: 12, color: Colors.teal.shade700),
                                                  const SizedBox(width: 4),
                                                  Text(
                                                    'Google Drive',
                                                    style: TextStyle(
                                                      fontSize: 11,
                                                      fontWeight: FontWeight.w600,
                                                      color: Colors.teal.shade700,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                                PopupMenuButton<String>(
                                  onSelected: (val) {
                                    if (val == 'delete') {
                                      _showDeleteDialog(item);
                                    } else if (val == 'open') {
                                      final url = item.externalUrl ?? item.fileUrl;
                                      if (url != null && url.isNotEmpty) {
                                        launchUrl(Uri.parse(url), mode: LaunchMode.externalApplication);
                                      }
                                    }
                                  },
                                  itemBuilder: (ctx) {
                                    final url = item.externalUrl ?? item.fileUrl;
                                    return [
                                      if (url != null && url.isNotEmpty)
                                        PopupMenuItem(
                                          value: 'open',
                                          child: Row(
                                            children: [
                                              const Icon(Icons.open_in_new, size: 18),
                                              const SizedBox(width: 8),
                                              Text(item.externalUrl != null && item.externalUrl!.isNotEmpty
                                                  ? 'Buka Tautan'
                                                  : 'Buka Berkas'),
                                            ],
                                          ),
                                        ),
                                      const PopupMenuItem(
                                        value: 'delete',
                                        child: Row(
                                          children: [
                                            Icon(Icons.delete, color: Colors.red, size: 18),
                                            SizedBox(width: 8),
                                            Text('Hapus', style: TextStyle(color: Colors.red)),
                                          ],
                                        ),
                                      ),
                                    ];
                                  },
                                ),
                              ],
                            ),
                            if (item.description != null && item.description!.isNotEmpty) ...[
                              const SizedBox(height: 8),
                              Text(
                                item.description!,
                                style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                              ),
                            ],
                            const Divider(height: 20),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.download, size: 14, color: Color(0xFF94A3B8)),
                                    const SizedBox(width: 4),
                                    Text(
                                      '${item.downloadCount} unduhan',
                                      style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                    ),
                                    const SizedBox(width: 12),
                                    Icon(
                                      item.externalUrl != null && item.externalUrl!.isNotEmpty
                                          ? Icons.link
                                          : Icons.sd_storage,
                                      size: 14,
                                      color: const Color(0xFF94A3B8),
                                    ),
                                    const SizedBox(width: 4),
                                    Text(
                                      item.externalUrl != null && item.externalUrl!.isNotEmpty
                                          ? 'Google Drive'
                                          : _formatFileSize(item.fileSizeKb),
                                      style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                                    ),
                                  ],
                                ),
                                Text(
                                  _formatDate(item.createdAt),
                                  style: const TextStyle(fontSize: 11, color: Color(0xFF94A3B8)),
                                ),
                              ],
                            ),
                          ],
                        ),
                      );
                    },
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFilterChip(String value, String label) {
    final isSelected = _selectedCategory == value;
    return ChoiceChip(
      label: Text(label),
      selected: isSelected,
      onSelected: (selected) {
        if (selected) {
          setState(() {
            _selectedCategory = value;
          });
          _loadMaterials();
        }
      },
      selectedColor: const Color(0xFF355982),
      backgroundColor: const Color(0xFFF1F5F9),
      side: BorderSide(color: isSelected ? const Color(0xFF355982) : const Color(0xFFE2E8F0)),
      labelStyle: TextStyle(
        color: isSelected ? Colors.white : const Color(0xFF334155),
        fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
        fontSize: 12,
      ),
    );
  }
}

