import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../features/authentication/presentation/forgot_password_screen.dart';
import '../../features/authentication/presentation/login_screen.dart';
import '../../features/authentication/presentation/splash_screen.dart';
import '../../features/digital_card/presentation/card_screen.dart';
import '../../features/home/presentation/home_screen.dart';
import '../../features/memberships/data/membership.dart';
import '../../features/memberships/presentation/memberships_screen.dart';
import '../../features/notifications/presentation/notifications_screen.dart';
import '../../features/offers/data/offer.dart';
import '../../features/offers/presentation/offer_detail_screen.dart';
import '../../features/offers/presentation/offers_screen.dart';
import '../../features/partners/data/partner.dart';
import '../../features/partners/presentation/partner_detail_screen.dart';
import '../../features/partners/presentation/partners_screen.dart';
import '../../features/profile/presentation/change_password_screen.dart';
import '../../features/profile/presentation/edit_profile_screen.dart';
import '../../features/profile/presentation/profile_screen.dart';
import '../../features/settings/presentation/support_screen.dart';
import '../auth/session_controller.dart';
import 'app_shell.dart';

final _rootKey = GlobalKey<NavigatorState>(debugLabel: 'root');

/// Re-runs the router's redirect whenever the session changes (sign-in, sign-out, expiry).
class _SessionListenable extends ChangeNotifier {
  _SessionListenable(Ref ref) {
    ref.listen(sessionControllerProvider, (_, _) => notifyListeners());
  }
}

/// Where a session state may be. Pure, so it can be unit tested.
String? redirectFor({required AsyncValue<Session> session, required String location}) {
  final atSplash = location == '/splash';
  final atLogin = location.startsWith('/login');

  if (session.isLoading && !session.hasValue) return atSplash ? null : '/splash';
  final s = session.valueOrNull;
  if (s == null || s.status == SessionStatus.unreachable) return atSplash ? null : '/splash';
  if (!s.isSignedIn) return atLogin ? null : '/login';
  if (atLogin || atSplash) return '/home';
  return null;
}

final routerProvider = Provider<GoRouter>((ref) {
  final listenable = _SessionListenable(ref);
  ref.onDispose(listenable.dispose);

  return GoRouter(
    navigatorKey: _rootKey,
    initialLocation: '/splash',
    refreshListenable: listenable,
    redirect: (context, state) => redirectFor(session: ref.read(sessionControllerProvider), location: state.matchedLocation),
    routes: [
      GoRoute(path: '/splash', builder: (_, _) => const SplashScreen()),
      GoRoute(
        path: '/login',
        builder: (_, _) => const LoginScreen(),
        routes: [
          GoRoute(
            path: 'forgot',
            builder: (_, s) => ForgotPasswordScreen(initialEmail: s.extra as String?),
          ),
        ],
      ),
      StatefulShellRoute.indexedStack(
        builder: (_, _, shell) => AppShell(shell: shell),
        branches: [
          StatefulShellBranch(
            routes: [GoRoute(path: '/home', builder: (_, _) => const HomeScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/offers', builder: (_, _) => const OffersScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/partners', builder: (_, _) => const PartnersScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/card', builder: (_, _) => const CardScreen())],
          ),
          StatefulShellBranch(
            routes: [GoRoute(path: '/profile', builder: (_, _) => const ProfileScreen())],
          ),
        ],
      ),
      // Detail screens cover the bottom bar and can be opened from any tab.
      GoRoute(
        parentNavigatorKey: _rootKey,
        path: '/offer/:id',
        builder: (_, s) => OfferDetailScreen(id: s.pathParameters['id']!, preview: s.extra as Offer?),
      ),
      GoRoute(
        parentNavigatorKey: _rootKey,
        path: '/partner/:slug',
        builder: (_, s) => PartnerDetailScreen(slug: s.pathParameters['slug']!, preview: s.extra as Partner?),
      ),
      GoRoute(parentNavigatorKey: _rootKey, path: '/memberships', builder: (_, _) => const MembershipsScreen()),
      GoRoute(
        parentNavigatorKey: _rootKey,
        path: '/membership/:id',
        builder: (_, s) => MembershipDetailScreen(id: s.pathParameters['id']!, preview: s.extra as Membership?),
      ),
      GoRoute(parentNavigatorKey: _rootKey, path: '/notifications', builder: (_, _) => const NotificationsScreen()),
      GoRoute(parentNavigatorKey: _rootKey, path: '/profile/edit', builder: (_, _) => const EditProfileScreen()),
      GoRoute(parentNavigatorKey: _rootKey, path: '/profile/password', builder: (_, _) => const ChangePasswordScreen()),
      GoRoute(parentNavigatorKey: _rootKey, path: '/support', builder: (_, _) => const SupportScreen()),
      GoRoute(
        parentNavigatorKey: _rootKey,
        path: '/card/qr',
        pageBuilder: (_, s) => MaterialPage(fullscreenDialog: true, child: QrFullScreen(args: s.extra! as QrFullScreenArgs)),
        redirect: (_, s) => s.extra is QrFullScreenArgs ? null : '/card',
      ),
    ],
  );
});
