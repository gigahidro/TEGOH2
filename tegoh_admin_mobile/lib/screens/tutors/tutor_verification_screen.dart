import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

class TutorVerificationScreen extends StatefulWidget {
  const TutorVerificationScreen({Key? key}) : super(key: key);

  @override
  State<TutorVerificationScreen> createState() => _TutorVerificationScreenState();
}

class TutorVerificationScreenItem {
  final String id;
  final String name;
  final String university;
  final String gpa;
  final List<String> subjects;
  final String cvUrl;

  TutorVerificationScreenItem({
    required this.id,
    required this.name,
    required this.university,
    required this.gpa,
    required this.subjects,
    required this.cvUrl,
  });
}

class _TutorVerificationScreenState extends State<TutorVerificationScreen> {
  final TextEditingController _searchController = TextEditingController();
  
  final List<TutorVerificationScreenItem> _tutors = [
    TutorVerificationScreenItem(
      id: '1',
      name: 'Dr. Ahmad Fauzi, M.Sc.',
      university: 'Institut Teknologi Bandung (ITB)',
      gpa: '3.88',
      subjects: ['Matematika Lanjut', 'Fisika Kuantum', 'Kalkulus'],
      cvUrl: 'https://tegoh.id/docs/cv_ahmad_fauzi.pdf',
    ),
    TutorVerificationScreenItem(
      id: '2',
      name: 'Siti Rahmawati, S.Pd.',
      university: 'Universitas Indonesia (UI)',
      gpa: '3.75',
      subjects: ['Kimia Analitik', 'Biologi Sel', 'Sains Dasar'],
      cvUrl: 'https://tegoh.id/docs/cv_siti_rahma.pdf',
    ),
    TutorVerificationScreenItem(
      id: '3',
      name: 'Rizky Pratama, S.Kom.',
      university: 'Universitas Gadjah Mada (UGM)',
      gpa: '3.82',
      subjects: ['Algoritma & Pemrograman', 'Struktur Data', 'Flutter Mobile'],
      cvUrl: 'https://tegoh.id/docs/cv_rizky_pratama.pdf',
    ),
    TutorVerificationScreenItem(
      id: '4',
      name: 'Dewi Lestari, M.Hum.',
      university: 'Universitas Airlangga (UNAIR)',
      gpa: '3.70',
      subjects: ['Bahasa Inggris', 'Literature', 'Public Speaking'],
      cvUrl: 'https://tegoh.id/docs/cv_dewi_lestari.pdf',
    ),
    TutorVerificationScreenItem(
      id: '5',
      name: 'Budi Santoso, S.T.',
      university: 'Institut Teknologi Sepuluh Nopember (ITS)',
      gpa: '3.68',
      subjects: ['Matematika Diskrit', 'Statistika', 'Logika Informatika'],
      cvUrl: 'https://tegoh.id/docs/cv_budi_santoso.pdf',
    ),
  ];

  String _searchQuery = '';

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _launchCvUrl(String urlString) async {
    final Uri url = Uri.parse(urlString);
    if (!await launchUrl(url, mode: LaunchMode.externalApplication)) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Tidak dapat membuka tautan dokumen: $urlString')),
        );
      }
    }
  }

  void _approveTutor(TutorVerificationScreenItem tutor) {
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
            onPressed: () {
              setState(() {
                _tutors.removeWhere((t) => t.id == tutor.id);
              });
              Navigator.pop(context);
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text('${tutor.name} berhasil disetujui!'), backgroundColor: Colors.green),
              );
            },
            child: const Text('Setujui'),
          ),
        ],
      ),
    );
  }

  void _rejectTutor(TutorVerificationScreenItem tutor) {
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
            onPressed: () {
              if (reasonController.text.trim().isEmpty) {
                return;
              }
              setState(() {
                _tutors.removeWhere((t) => t.id == tutor.id);
              });
              Navigator.pop(context);
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text('Pendaftaran ${tutor.name} ditolak.'), backgroundColor: Colors.red),
              );
            },
            child: const Text('Tolak Pendaftaran'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filteredTutors = _tutors.where((t) {
      final query = _searchQuery.toLowerCase();
      return t.name.toLowerCase().contains(query) ||
          t.university.toLowerCase().contains(query) ||
          t.subjects.any((s) => s.toLowerCase().contains(query));
    }).toList();

    return Padding(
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
              color: Color(0xFF1E3A8A),
            ),
          ),
          const SizedBox(height: 12),

          // Tutors List
          Expanded(
            child: filteredTutors.isEmpty
                ? const Center(
                    child: Text(
                      'Tidak ada tentor yang menunggu verifikasi.',
                      style: TextStyle(color: Color(0xFF64748B)),
                    ),
                  )
                : ListView.builder(
                    itemCount: filteredTutors.length,
                    itemBuilder: (context, index) {
                      final tutor = filteredTutors[index];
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
                                    backgroundColor: const Color(0xFF1E3A8A),
                                    child: Text(
                                      tutor.name.substring(0, 2).toUpperCase(),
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
                                            color: Color(0xFF1E3A8A),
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
                                            'IPK: ${tutor.gpa}',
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
                              Wrap(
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
                                  OutlinedButton.icon(
                                    onPressed: () => _launchCvUrl(tutor.cvUrl),
                                    icon: const Icon(Icons.description, size: 16),
                                    label: const Text('Lihat CV'),
                                    style: OutlinedButton.styleFrom(
                                      foregroundColor: const Color(0xFF1E3A8A),
                                    ),
                                  ),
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
        ],
      ),
    );
  }
}
