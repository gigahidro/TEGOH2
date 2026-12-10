import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../providers/tutor_provider.dart';
import '../../models/pending_tutor.dart';

class TutorVerificationScreen extends StatefulWidget {
  const TutorVerificationScreen({Key? key}) : super(key: key);

  @override
  State<TutorVerificationScreen> createState() => _TutorVerificationScreenState();
}

class _TutorVerificationScreenState extends State<TutorVerificationScreen> {
  final TextEditingController _searchController = TextEditingController();
  String _searchQuery = '';
  bool _initialLoaded = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadTutors();
    });
  }

  Future<void> _loadTutors() async {
    final tutorProvider = Provider.of<TutorProvider>(context, listen: false);
    await tutorProvider.fetchPendingTutors();
    if (mounted) setState(() => _initialLoaded = true);
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _launchCvUrl(String urlString) async {
    if (urlString.trim().isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Berkas dokumen tidak tersedia.')),
        );
      }
      return;
    }

    String formattedUrl = urlString.trim();
    if (!formattedUrl.startsWith('http://') && !formattedUrl.startsWith('https://')) {
      formattedUrl = 'https://tegoh.id/storage/${formattedUrl.replaceFirst(RegExp(r"^/+"), "")}';
    }

    final Uri url = Uri.parse(formattedUrl);
    if (!await launchUrl(url, mode: LaunchMode.externalApplication)) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Tidak dapat membuka tautan dokumen: $formattedUrl')),
        );
      }
    }
  }

  void _approveTutor(PendingTutor tutor) {
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Setujui Tentor?'),
        content: Text('Apakah Anda yakin ingin menyetujui ${tutor.name} sebagai Tentor resmi TEGOH? Akun akan langsung aktif.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.green, foregroundColor: Colors.white),
            onPressed: () async {
              Navigator.pop(context);
              final tutorProvider = Provider.of<TutorProvider>(context, listen: false);
              final success = await tutorProvider.approveTutor(tutor.id);
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(success
                        ? '${tutor.name} berhasil disetujui!'
                        : (tutorProvider.error ?? 'Gagal menyetujui tentor.')),
                    backgroundColor: success ? Colors.green : Colors.red,
                  ),
                );
              }
            },
            child: const Text('Setujui'),
          ),
        ],
      ),
    );
  }

  void _rejectTutor(PendingTutor tutor) {
    final TextEditingController reasonController = TextEditingController();
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Tolak Pendaftaran Tentor'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Berikan alasan penolakan untuk ${tutor.name}:'),
            const SizedBox(height: 12),
            TextField(
              controller: reasonController,
              maxLines: 3,
              decoration: const InputDecoration(
                hintText: 'Contoh: Transkrip nilai kurang dari standar IPK 3.50',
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
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red, foregroundColor: Colors.white),
            onPressed: () async {
              if (reasonController.text.trim().isEmpty) {
                return;
              }
              Navigator.pop(context);
              final tutorProvider = Provider.of<TutorProvider>(context, listen: false);
              final success = await tutorProvider.rejectTutor(tutor.id, reason: reasonController.text.trim());
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(success
                        ? 'Pendaftaran ${tutor.name} ditolak.'
                        : (tutorProvider.error ?? 'Gagal menolak pendaftaran.')),
                    backgroundColor: success ? Colors.red : Colors.red.shade900,
                  ),
                );
              }
            },
            child: const Text('Tolak Pendaftaran'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final tutorProvider = Provider.of<TutorProvider>(context);
    final filteredTutors = tutorProvider.pendingTutors.where((t) {
      final query = _searchQuery.toLowerCase();
      return t.name.toLowerCase().contains(query) ||
          t.university.toLowerCase().contains(query) ||
          t.subjects.any((s) => s.toLowerCase().contains(query));
    }).toList();

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: const Text('Verifikasi Calon Tentor'),
      ),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 960),
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Search Bar
          TextField(
            controller: _searchController,
            onChanged: (value) => setState(() => _searchQuery = value),
            decoration: InputDecoration(
              hintText: 'Cari nama tentor, kampus, atau mata pelajaran...',
              prefixIcon: const Icon(Icons.search),
              suffixIcon: _searchQuery.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.clear),
                      onPressed: () {
                        _searchController.clear();
                        setState(() => _searchQuery = '');
                      },
                    )
                  : null,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(12),
              ),
              filled: true,
              fillColor: Colors.white,
            ),
          ),
          const SizedBox(height: 16),

          // Count header
          Text(
            'Menunggu Verifikasi (${filteredTutors.length} Tentor)',
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.bold,
              color: Color(0xFF355982),
            ),
          ),
          const SizedBox(height: 12),

          if (tutorProvider.error != null)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 12),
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
                      tutorProvider.error!,
                      style: TextStyle(color: Colors.red.shade800, fontSize: 12),
                    ),
                  ),
                  TextButton(
                    onPressed: _loadTutors,
                    child: const Text('Coba lagi'),
                  ),
                ],
              ),
            ),

          // Tutors List
          Expanded(
            child: tutorProvider.isLoading && !_initialLoaded
                ? const Center(child: CircularProgressIndicator())
                : filteredTutors.isEmpty
                    ? Center(
                        child: Text(
                          tutorProvider.error != null
                              ? 'Tidak dapat memuat data tentor.'
                              : 'Tidak ada tentor yang menunggu verifikasi.',
                          style: const TextStyle(color: Color(0xFF64748B)),
                        ),
                      )
                    : RefreshIndicator(
                        onRefresh: _loadTutors,
                        child: ListView.builder(
                          itemCount: filteredTutors.length,
                          itemBuilder: (context, index) {
                            final tutor = filteredTutors[index];
                            final documentUrl = tutor.cvUrl.isNotEmpty
                                ? tutor.cvUrl
                                : tutor.studentCardUrl;
                            return Card(
                              margin: const EdgeInsets.only(bottom: 16),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(14),
                              ),
                              elevation: 2,
                              child: Padding(
                                padding: const EdgeInsets.all(16.0),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        CircleAvatar(
                                          radius: 24,
                                          backgroundColor: const Color(0xFF355982),
                                          child: Text(
                                            tutor.name.trim().isEmpty
                                                ? 'TT'
                                                : tutor.name.trim().length >= 2
                                                    ? tutor.name.trim().substring(0, 2).toUpperCase()
                                                    : tutor.name.trim().toUpperCase(),
                                            style: const TextStyle(
                                              color: Colors.white,
                                              fontWeight: FontWeight.bold,
                                            ),
                                          ),
                                        ),
                                        const SizedBox(width: 12),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                tutor.name,
                                                style: const TextStyle(
                                                  fontSize: 16,
                                                  fontWeight: FontWeight.bold,
                                                  color: Color(0xFF355982),
                                                ),
                                              ),
                                              const SizedBox(height: 2),
                                              Text(
                                                tutor.university,
                                                style: const TextStyle(
                                                  fontSize: 13,
                                                  color: Color(0xFF64748B),
                                                ),
                                              ),
                                              const SizedBox(height: 4),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                                decoration: BoxDecoration(
                                                  color: Colors.green.shade50,
                                                  borderRadius: BorderRadius.circular(6),
                                                  border: Border.all(color: Colors.green.shade200),
                                                ),
                                                child: Text(
                                                  tutor.major.isNotEmpty && tutor.semester > 0
                                                      ? '${tutor.major} - Semester ${tutor.semester}'
                                                      : (tutor.major.isEmpty ? 'Data jurusan belum lengkap' : tutor.major),
                                                  style: TextStyle(
                                                    fontSize: 12,
                                                    fontWeight: FontWeight.bold,
                                                    color: Colors.green.shade800,
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 12),
                                    const Text(
                                      'Mata Pelajaran:',
                                      style: TextStyle(
                                        fontSize: 12,
                                        fontWeight: FontWeight.bold,
                                        color: Color(0xFF64748B),
                                      ),
                                    ),
                                    const SizedBox(height: 6),
                                    tutor.subjects.isEmpty
                                        ? const Text(
                                            'Belum memilih mata pelajaran',
                                            style: TextStyle(
                                              fontSize: 12,
                                              color: Color(0xFF94A3B8),
                                            ),
                                          )
                                        : Wrap(
                                            spacing: 6,
                                            runSpacing: 4,
                                            children: tutor.subjects.map((sub) {
                                              return Chip(
                                                label: Text(sub, style: const TextStyle(fontSize: 11)),
                                                backgroundColor: const Color(0xFFF1F5F9),
                                                padding: EdgeInsets.zero,
                                                materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                                              );
                                            }).toList(),
                                          ),
                                    const Divider(height: 24),
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        documentUrl.isNotEmpty
                                            ? OutlinedButton.icon(
                                                onPressed: () => _launchCvUrl(documentUrl),
                                                icon: const Icon(Icons.description, size: 16),
                                                label: Text(
                                                  tutor.cvUrl.isNotEmpty ? 'Lihat CV' : 'Lihat KTM',
                                                ),
                                                style: OutlinedButton.styleFrom(
                                                  foregroundColor: const Color(0xFF355982),
                                                ),
                                              )
                                            : const SizedBox.shrink(),
                                        Row(
                                          children: [
                                            OutlinedButton(
                                              onPressed: () => _rejectTutor(tutor),
                                              style: OutlinedButton.styleFrom(
                                                foregroundColor: Colors.red,
                                                side: const BorderSide(color: Colors.red),
                                              ),
                                              child: const Text('Tolak'),
                                            ),
                                            const SizedBox(width: 8),
                                            ElevatedButton(
                                              onPressed: () => _approveTutor(tutor),
                                              style: ElevatedButton.styleFrom(
                                                backgroundColor: Colors.green.shade700,
                                                foregroundColor: Colors.white,
                                              ),
                                              child: const Text('Setujui'),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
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
        ),
      ),
    );
  }
}

