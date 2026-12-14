import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/utils/format.dart';
import '../../../core/widgets/brand.dart';
import '../../../core/widgets/states.dart';
import '../../../core/widgets/status_pill.dart';
import '../../../core/widgets/net_image.dart';
import '../data/membership.dart';
import '../data/membership_repository.dart';

/// Every membership on the account, current first, each with its organization. Read-only: the
/// app never activates, renews, suspends or approves anything.
class MembershipsScreen extends ConsumerWidget {
  const MembershipsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final async = ref.watch(membershipsProvider);
    return Scaffold(
      appBar: AppBar(title: const Text('Memberships')),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(membershipsProvider);
          await ref.read(membershipsProvider.future).catchError((_) => <Membership>[]);
        },
        child: async.when(
          loading: () => ListView(
            children: const [
              SizedBox(height: CrSpace.md),
              SkeletonList(count: 3, itemHeight: 150),
            ],
          ),
          error: (e, _) => ListView(
            children: [ErrorPanel(error: e, onRetry: () => ref.invalidate(membershipsProvider))],
          ),
          data: (list) {
            if (list.isEmpty) {
              return ListView(
                children: const [
                  EmptyState(
                    icon: Icons.card_membership_rounded,
                    title: 'No memberships',
                    message: 'There is no membership on this account yet. Memberships are issued by Ceylon Rewards or your organization.',
                  ),
                ],
              );
            }
            final live = list.where((m) => m.status.isLive).toList();
            final past = list.where((m) => !m.status.isLive).toList();
            return ListView(
              padding: const EdgeInsets.only(bottom: CrSpace.xxl),
              children: [
                if (live.isNotEmpty) ...[const SectionHeader(title: 'Current'), for (final m in live) _MembershipCard(m)],
                if (past.isNotEmpty) ...[const SectionHeader(title: 'History'), for (final m in past) _MembershipCard(m)],
              ],
            );
          },
        ),
      ),
    );
  }
}

class _MembershipCard extends StatelessWidget {
  const _MembershipCard(this.m);
  final Membership m;

  @override
  Widget build(BuildContext context) {
    final org = m.organization;
    return Padding(
      padding: const EdgeInsets.fromLTRB(CrSpace.page, 0, CrSpace.page, CrSpace.sm),
      child: Card(
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => context.push('/membership/${m.id}', extra: m),
          child: Padding(
            padding: const EdgeInsets.all(CrSpace.md),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    _OrgMark(name: org?.name ?? 'Ceylon Rewards', logoUrl: org?.isPlatform == false ? org?.logoUrl : null),
                    const SizedBox(width: CrSpace.sm),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(m.planName ?? 'Membership', style: context.text.titleMedium),
                          Text(org?.name ?? 'Ceylon Rewards', style: context.text.bodySmall),
                        ],
                      ),
                    ),
                    StatusPill(m.status),
                  ],
                ),
                const SizedBox(height: CrSpace.md),
                Row(
                  children: [
                    Expanded(
                      child: _KV(label: 'Number', value: m.membershipNumber),
                    ),
                    Expanded(
                      child: _KV(label: 'Started', value: formatDate(m.startsAt)),
                    ),
                    Expanded(
                      child: _KV(label: m.status == MembershipStatus.expired ? 'Ended' : 'Expires', value: formatDate(m.expiresAt)),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _OrgMark extends StatelessWidget {
  const _OrgMark({required this.name, this.logoUrl});
  final String name;
  final String? logoUrl;

  @override
  Widget build(BuildContext context) => SizedBox(
    width: 40,
    height: 40,
    child: logoUrl == null
        ? const CrLogo(size: 40, semanticLabel: null)
        : ClipRRect(
            borderRadius: CrRadius.all(CrRadius.sm),
            child: NetImage(url: logoUrl, fallbackText: name, fit: BoxFit.contain),
          ),
  );
}

class _KV extends StatelessWidget {
  const _KV({required this.label, required this.value});
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Text(label.toUpperCase(), style: context.text.labelSmall),
      const SizedBox(height: 2),
      Text(value, style: context.text.titleSmall, maxLines: 1, overflow: TextOverflow.ellipsis),
    ],
  );
}

/// One membership in full, with usage guidance appropriate to its status.
class MembershipDetailScreen extends ConsumerWidget {
  const MembershipDetailScreen({super.key, required this.id, this.preview});
  final String id;
  final Membership? preview;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final list = ref.watch(membershipsProvider).valueOrNull;
    final m = list?.where((x) => x.id == id).firstOrNull ?? preview;
    if (m == null) {
      return Scaffold(
        appBar: AppBar(),
        body: const EmptyState(icon: Icons.search_off_rounded, title: 'Membership not found', message: 'It may have been removed from your account.'),
      );
    }
    final org = m.organization;
    final guidance = switch (m.status) {
      MembershipStatus.active =>
        'Show your digital card or physical card at any participating partner before paying. '
            'The partner confirms your membership by scanning the QR code.',
      MembershipStatus.pending => 'Your membership is awaiting activation. Benefits and your digital card become available once it is active.',
      MembershipStatus.expired =>
        'This membership has ended. Benefits are no longer available. Contact Ceylon Rewards or your organization to renew.',
      MembershipStatus.suspended => 'Benefits are paused while this membership is suspended. Please contact support for help.',
      _ => 'This membership is not in use.',
    };
    return Scaffold(
      appBar: AppBar(title: Text(m.planName ?? 'Membership')),
      body: ListView(
        padding: const EdgeInsets.all(CrSpace.page),
        children: [
          Row(
            children: [
              StatusPill(m.status),
              const Spacer(),
              if (m.status == MembershipStatus.active) Text('${m.daysRemaining} days left', style: context.text.labelMedium),
            ],
          ),
          const SizedBox(height: CrSpace.md),
          Card(
            child: Column(
              children: [
                _row(context, 'Membership number', m.membershipNumber, selectable: true),
                const Divider(),
                _row(context, 'Organization', org?.name ?? 'Ceylon Rewards'),
                const Divider(),
                _row(context, 'Plan', m.planName ?? '—'),
                const Divider(),
                _row(context, 'Start date', formatDate(m.startsAt)),
                const Divider(),
                _row(context, m.status == MembershipStatus.expired ? 'Ended' : 'Expiry date', formatDate(m.expiresAt)),
              ],
            ),
          ),
          if (m.planDescription != null) ...[
            const SizedBox(height: CrSpace.lg),
            Text('Benefits', style: context.text.titleMedium),
            const SizedBox(height: CrSpace.xs),
            Text(m.planDescription!, style: context.text.bodyLarge),
          ],
          const SizedBox(height: CrSpace.lg),
          Text('How to use', style: context.text.titleMedium),
          const SizedBox(height: CrSpace.xs),
          Text(guidance, style: context.text.bodyLarge),
          if (m.status.isLive) ...[
            const SizedBox(height: CrSpace.xl),
            FilledButton.icon(onPressed: () => context.go('/card'), icon: const Icon(Icons.qr_code_2_rounded), label: const Text('Open my card')),
          ],
        ],
      ),
    );
  }

  Widget _row(BuildContext context, String label, String value, {bool selectable = false}) => ListTile(
    title: Text(label, style: context.text.bodyMedium?.copyWith(color: context.colors.onSurfaceVariant)),
    trailing: ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 200),
      child: selectable
          ? SelectableText(value, style: context.text.titleSmall, textAlign: TextAlign.end)
          : Text(value, style: context.text.titleSmall, textAlign: TextAlign.end),
    ),
  );
}
