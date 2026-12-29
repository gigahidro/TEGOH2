import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:tegoh_admin_mobile/providers/tutor_provider.dart';
import 'package:tegoh_admin_mobile/providers/user_provider.dart';
import 'package:tegoh_admin_mobile/screens/users/user_management_screen.dart';

class _FakeUserProvider extends UserProvider {
  final List<String?> requestedRoles = [];
  int created = 0;

  @override
  Future<void> fetchUsers({String? role, String? status, String? search}) async {
    requestedRoles.add(role);
  }

  @override
  Future<String?> createUser(Map<String, dynamic> data) async {
    created++;
    return null;
  }
}

void main() {
  testWidgets('Filter peran tetap dipakai setelah menambah pengguna', (tester) async {
    final users = _FakeUserProvider();

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<UserProvider>.value(value: users),
          ChangeNotifierProvider(create: (_) => TutorProvider()),
        ],
        child: const MaterialApp(home: Scaffold(body: UserManagementScreen())),
      ),
    );
    await tester.pumpAndSettle();

    await tester.tap(find.text('Tentor'));
    await tester.pumpAndSettle();
    expect(users.requestedRoles.last, 'TUTOR');
    final requestsBefore = users.requestedRoles.length;

    await tester.tap(find.text('Tambah'));
    await tester.pumpAndSettle();
    await tester.enterText(find.widgetWithText(TextField, 'Nama Lengkap *'), 'Budi');
    await tester.enterText(find.widgetWithText(TextField, 'Alamat Email *'), 'budi@example.test');
    await tester.enterText(find.widgetWithText(TextField, 'Kata Sandi *'), 'rahasia123');
    await tester.tap(find.text('Tambah Pengguna'));
    await tester.pumpAndSettle();

    expect(users.created, 1);
    expect(users.requestedRoles.length, requestsBefore + 1);
    expect(users.requestedRoles.last, 'TUTOR');
  });
}
