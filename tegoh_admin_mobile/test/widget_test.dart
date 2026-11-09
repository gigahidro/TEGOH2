import 'package:flutter_test/flutter_test.dart';
import 'package:tegoh_admin_mobile/main.dart';

void main() {
  testWidgets('TEGOH Admin Console Smoke Test', (WidgetTester tester) async {
    await tester.pumpWidget(const TegohAdminApp());
    expect(find.byType(TegohAdminApp), findsOneWidget);
  });
}
