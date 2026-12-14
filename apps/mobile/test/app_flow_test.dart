import 'package:ceylon_rewards/app.dart';
import 'package:ceylon_rewards/core/providers.dart';
import 'package:ceylon_rewards/features/offers/presentation/offer_detail_screen.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/fake_api.dart';
import 'support/harness.dart';

/// End-to-end UI flows against the real app shell, router and repositories, with the HTTP layer faked.
Finder tab(String label) => find.descendant(of: find.byType(NavigationBar), matching: find.text(label));

void main() {
  Future<Harness> pumpApp(WidgetTester tester, {String? token, void Function(FakeAdapter)? stub}) async {
    tester.view.physicalSize = const Size(1080, 2280); // a typical 360 dp Android phone
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);
    final h = await Harness.create(storedToken: token);
    stub?.call(h.api);
    await tester.pumpWidget(UncontrolledProviderScope(container: h.container, child: const CeylonRewardsApp()));
    await tester.pumpAndSettle();
    return h;
  }

  testWidgets('login screen offers sign-in only: no registration anywhere', (tester) async {
    await pumpApp(tester);
    expect(find.text('Welcome back'), findsOneWidget);
    for (final word in ['Register', 'Sign up', 'Create account', 'Join now']) {
      expect(find.textContaining(word, findRichText: true), findsNothing, reason: word);
    }
    expect(find.text('Privacy policy'), findsOneWidget);
    expect(find.text('Terms & conditions'), findsOneWidget);
  });

  testWidgets('validates input before calling the API', (tester) async {
    final h = await pumpApp(tester);
    await tester.tap(find.widgetWithText(FilledButton, 'Sign in'));
    await tester.pumpAndSettle();
    expect(find.text('Enter the email address on your account'), findsOneWidget);
    expect(find.text('Enter your password'), findsOneWidget);
    expect(h.api.requests, isEmpty);
  });

  testWidgets('wrong password shows the safe API message', (tester) async {
    final h = await pumpApp(
      tester,
      stub: (api) {
        api.json('POST', '/auth/tokens', 401, {'code': 'invalid_credentials', 'detail': 'The email or password is incorrect.'});
      },
    );
    await tester.enterText(find.widgetWithText(TextFormField, 'Email address'), 'nimal@example.test');
    await tester.enterText(find.widgetWithText(TextFormField, 'Password'), 'wrong');
    await tester.tap(find.widgetWithText(FilledButton, 'Sign in'));
    await tester.pumpAndSettle();
    expect(find.text('The email or password is incorrect.'), findsOneWidget);
    expect(await h.tokens.read(), isNull);
  });

  testWidgets('sign in, see the dashboard, open card, browse offers, sign out', (tester) async {
    final h = await pumpApp(
      tester,
      stub: (api) {
        stubSignedInBackend(api);
        api.json(
          'POST',
          '/auth/tokens',
          201,
          envelope({'token_type': 'Bearer', 'access_token': 'crt_new', 'expires_at': '2027-06-01T00:00:00Z', 'customer': customerJson}),
        );
        api.json('POST', '/me/card/qr', 200, envelope({'qr_payload': 'https://ceylonrewards.lk/verify#tok'}));
        api.json('GET', '/me/organization/offers/01JOFFER1', 200, envelope(offerJson('01JOFFER1', 'Spa day', featured: true)));
        api.json('GET', '/me/organization/partners/lotus-spa', 200, envelope({'id': 'p1', 'slug': 'lotus-spa', 'name': 'Lotus Spa'}));
      },
    );

    await tester.enterText(find.widgetWithText(TextFormField, 'Email address'), 'nimal@example.test');
    await tester.enterText(find.widgetWithText(TextFormField, 'Password'), 'correct horse');
    await tester.tap(find.widgetWithText(FilledButton, 'Sign in'));
    await tester.pumpAndSettle();

    // Personalised home with the membership card.
    expect(find.textContaining('Nimal'), findsWidgets);
    expect(find.bySemanticsLabel(RegExp('Membership card.*CR-000123')), findsWidgets);
    expect(find.text('Featured offers'), findsOneWidget);

    // My Card tab: QR only on request, issued by the backend.
    await tester.tap(tab('My Card'));
    await tester.pumpAndSettle();
    expect(h.api.requests.where((r) => r.method == 'POST' && r.uri.path.endsWith('/me/card/qr')), isEmpty);
    await tester.tap(find.text('Show my QR code'));
    await tester.pumpAndSettle();
    expect(find.bySemanticsLabel(RegExp('Membership QR code')), findsOneWidget);

    // Offers tab and an offer's redemption instructions.
    await tester.tap(tab('Offers'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Spa day').hitTestable().first);
    await tester.pumpAndSettle();
    final detail = find.descendant(of: find.byType(OfferDetailScreen), matching: find.byType(Scrollable)).first;
    await tester.scrollUntilVisible(find.text('How to redeem'), 300, scrollable: detail);
    expect(find.text('How to redeem'), findsOneWidget);
    expect(find.text('Show my card'), findsOneWidget);
    await tester.pageBack();
    await tester.pumpAndSettle();

    // Android back on a tab other than Home returns to Home.
    await tester.binding.handlePopRoute();
    await tester.pumpAndSettle();
    expect(find.text('Featured offers'), findsOneWidget);

    // Sign out.
    await tester.tap(tab('Profile'));
    await tester.pumpAndSettle();
    await tester.scrollUntilVisible(find.widgetWithText(OutlinedButton, 'Sign out'), 300);
    await tester.tap(find.widgetWithText(OutlinedButton, 'Sign out'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'Sign out'));
    await tester.pumpAndSettle();

    expect(find.text('Welcome back'), findsOneWidget);
    expect(await h.tokens.read(), isNull);
    expect(h.api.requests.any((r) => r.method == 'DELETE' && r.uri.path.endsWith('/auth/tokens/current')), isTrue);
  });

  testWidgets('a customer without a membership can still discover offers', (tester) async {
    await pumpApp(
      tester,
      token: 'crt_saved',
      stub: (api) => stubSignedInBackend(api, memberships: []),
    );
    expect(find.text('No membership yet'), findsOneWidget);
    await tester.scrollUntilVisible(find.text('Recently added'), 300, scrollable: find.byType(Scrollable).first);
    expect(find.text('Spa day'), findsWidgets);

    await tester.tap(tab('My Card'));
    await tester.pumpAndSettle();
    expect(find.text('No membership card'), findsOneWidget);
  });

  testWidgets('expired membership: clear status and no QR', (tester) async {
    await pumpApp(
      tester,
      token: 'crt_saved',
      stub: (api) => stubSignedInBackend(api, memberships: [membershipJson(status: 'expired', days: 0)]),
    );
    expect(find.textContaining('This membership ended'), findsOneWidget);
    await tester.tap(tab('My Card'));
    await tester.pumpAndSettle();
    expect(find.text('QR code unavailable'), findsOneWidget);
    expect(find.text('Show my QR code'), findsNothing);
  });

  testWidgets('catalogue failure shows a retry state instead of crashing', (tester) async {
    await pumpApp(
      tester,
      token: 'crt_saved',
      stub: (api) {
        stubSignedInBackend(api);
        api.json('GET', '/me/organization/offers', 500, {'code': 'server_error'});
      },
    );
    expect(find.text('Try again'), findsWidgets);
    expect(find.text('Could not load this'), findsWidgets);
  });

  testWidgets('dark theme renders the dashboard', (tester) async {
    final h = await pumpApp(tester, token: 'crt_saved', stub: stubSignedInBackend);
    h.container.read(themeModeProvider.notifier).set('dark');
    await tester.pumpAndSettle();
    expect(Theme.of(tester.element(find.text('Featured offers'))).brightness, Brightness.dark);
  });
}
