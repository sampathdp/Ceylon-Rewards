import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/auth/session_controller.dart';
import '../../../core/config/app_config.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/states.dart';
import '../../../core/widgets/status_pill.dart';
import '../../memberships/data/membership_repository.dart';
import '../data/customer.dart';
import '../data/profile_repository.dart';

class ProfileScreen extends ConsumerWidget {
  const ProfileScreen({super.key});

  Future<void> _signOut(BuildContext context, WidgetRef ref) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Sign out?'),
        content: const Text('You will need to sign in again to see your card on this device.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: const Text('Cancel')),
          FilledButton(onPressed: () => Navigator.pop(c, true), child: const Text('Sign out')),
        ],
      ),
    );
    if (ok == true) await ref.read(sessionControllerProvider.notifier).signOut();
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final customer = ref.watch(currentCustomerProvider);
    if (customer == null) return const Scaffold();
    final membership = ref.watch(currentMembershipProvider).valueOrNull;
    final marketing = customer.marketingOptIn;

    return Scaffold(
      appBar: AppBar(title: const Text('Profile')),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(profilePhotoProvider);
          ref.invalidate(membershipsProvider);
          await ref.read(sessionControllerProvider.notifier).refreshCustomer().catchError((_) {});
        },
        child: ListView(
          padding: const EdgeInsets.only(bottom: CrSpace.xxl),
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.sm, CrSpace.page, CrSpace.lg),
              child: Row(
                children: [
                  _Avatar(customer: customer),
                  const SizedBox(width: CrSpace.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(customer.fullName.isEmpty ? customer.email : customer.fullName, style: context.text.headlineSmall),
                        Text(customer.email, style: context.text.bodySmall),
                        if (customer.createdAt != null) Text('Member since ${formatDate(customer.createdAt)}', style: context.text.bodySmall),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            if (membership != null)
              _Group(
                children: [
                  ListTile(
                    leading: const Icon(Icons.workspace_premium_outlined),
                    title: Text(membership.planName ?? 'Membership'),
                    subtitle: Text('${membership.membershipNumber} · until ${formatDate(membership.expiresAt)}'),
                    trailing: StatusPill(membership.status),
                    onTap: () => context.push('/memberships'),
                  ),
                ],
              ),
            _Label('Personal information'),
            _Group(
              children: [
                _Info(icon: Icons.badge_outlined, label: 'Name', value: customer.fullName.isEmpty ? '—' : customer.fullName),
                _Info(
                  icon: Icons.mail_outline_rounded,
                  label: 'Email',
                  value: customer.email,
                  trailing: customer.emailVerified ? const Icon(Icons.verified_rounded, size: 18, color: CrColors.success) : null,
                ),
                _Info(icon: Icons.phone_iphone_rounded, label: 'Mobile', value: customer.phone ?? 'Not added'),
                _Info(icon: Icons.cake_outlined, label: 'Date of birth', value: customer.dateOfBirth ?? 'Not added'),
                _Info(
                  icon: Icons.home_outlined,
                  label: 'Address',
                  value: [customer.addressLine, customer.district].whereType<String>().join(', ').ifEmpty('Not added'),
                ),
                ListTile(
                  leading: const Icon(Icons.edit_outlined),
                  title: const Text('Edit personal details'),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => context.push('/profile/edit'),
                ),
              ],
            ),
            _Label('Preferences'),
            _Group(
              children: [
                SwitchListTile(
                  secondary: const Icon(Icons.campaign_outlined),
                  title: const Text('Offers and news by email'),
                  subtitle: const Text('Marketing messages from Ceylon Rewards'),
                  value: marketing,
                  onChanged: (v) async {
                    try {
                      final updated = await ref.read(profileRepositoryProvider).update({'marketing_opt_in': v});
                      ref.read(sessionControllerProvider.notifier).updateCustomer(updated);
                    } catch (e) {
                      if (context.mounted) showFailure(context, e);
                    }
                  },
                ),
                const _ThemeTile(),
              ],
            ),
            _Label('Account'),
            _Group(
              children: [
                ListTile(
                  leading: const Icon(Icons.lock_outline_rounded),
                  title: const Text('Change password'),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => context.push('/profile/password'),
                ),
                ListTile(
                  leading: const Icon(Icons.support_agent_outlined),
                  title: const Text('Help and support'),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => context.push('/support'),
                ),
                ListTile(
                  leading: const Icon(Icons.privacy_tip_outlined),
                  title: const Text('Privacy policy'),
                  trailing: const Icon(Icons.open_in_new_rounded, size: 18),
                  onTap: () => launchUrl(AppConfig.web('/privacy')),
                ),
                ListTile(
                  leading: const Icon(Icons.description_outlined),
                  title: const Text('Terms and conditions'),
                  trailing: const Icon(Icons.open_in_new_rounded, size: 18),
                  onTap: () => launchUrl(AppConfig.web('/terms')),
                ),
              ],
            ),
            const SizedBox(height: CrSpace.lg),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
              child: OutlinedButton.icon(
                style: OutlinedButton.styleFrom(foregroundColor: CrColors.danger),
                onPressed: () => _signOut(context, ref),
                icon: const Icon(Icons.logout_rounded),
                label: const Text('Sign out'),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

extension on String {
  String ifEmpty(String v) => isEmpty ? v : this;
}

class _Avatar extends ConsumerWidget {
  const _Avatar({required this.customer});
  final Customer customer;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final photo = customer.hasPhoto ? ref.watch(profilePhotoProvider).valueOrNull : null;
    return Container(
      width: 72,
      height: 72,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        border: Border.all(color: CrColors.gold.withValues(alpha: 0.6), width: 1.5),
      ),
      padding: const EdgeInsets.all(3),
      child: CircleAvatar(
        backgroundColor: CrColors.ink,
        backgroundImage: photo == null ? null : MemoryImage(photo),
        child: photo == null
            ? Text(
                customer.initials,
                style: const TextStyle(fontFamily: CrFonts.display, fontSize: 26, fontWeight: FontWeight.w600, color: CrColors.gold),
              )
            : null,
      ),
    );
  }
}

class _Label extends StatelessWidget {
  const _Label(this.text);
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(CrSpace.page, CrSpace.lg, CrSpace.page, CrSpace.xs),
    child: Text(text.toUpperCase(), style: context.text.labelSmall),
  );
}

class _Group extends StatelessWidget {
  const _Group({required this.children});
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.symmetric(horizontal: CrSpace.page),
    child: Card(
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          for (var i = 0; i < children.length; i++) ...[if (i > 0) const Divider(indent: 56), children[i]],
        ],
      ),
    ),
  );
}

class _Info extends StatelessWidget {
  const _Info({required this.icon, required this.label, required this.value, this.trailing});
  final IconData icon;
  final String label;
  final String value;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) => ListTile(
    leading: Icon(icon),
    title: Text(label, style: context.text.bodySmall),
    subtitle: Text(value, style: context.text.bodyLarge),
    trailing: trailing,
  );
}

class _ThemeTile extends ConsumerWidget {
  const _ThemeTile();

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final mode = ref.watch(themeModeProvider);
    const labels = {'system': 'Match device', 'light': 'Ivory (light)', 'dark': 'Ink (dark)'};
    return ListTile(
      leading: const Icon(Icons.palette_outlined),
      title: const Text('Appearance'),
      subtitle: Text(labels[mode] ?? labels['system']!),
      trailing: const Icon(Icons.chevron_right_rounded),
      onTap: () => showModalBottomSheet<void>(
        context: context,
        builder: (c) => SafeArea(
          child: RadioGroup<String>(
            groupValue: mode,
            onChanged: (v) {
              if (v != null) ref.read(themeModeProvider.notifier).set(v);
              Navigator.pop(c);
            },
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [for (final e in labels.entries) RadioListTile<String>(value: e.key, title: Text(e.value))],
            ),
          ),
        ),
      ),
    );
  }
}
