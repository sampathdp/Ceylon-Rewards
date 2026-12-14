import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/brand.dart';

class SupportScreen extends StatelessWidget {
  const SupportScreen({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Help and support')),
      body: ListView(
        padding: const EdgeInsets.all(CrSpace.page),
        children: [
          const Center(child: CrLogo(size: 96)),
          const SizedBox(height: CrSpace.md),
          Text('We are here to help', textAlign: TextAlign.center, style: context.text.headlineSmall),
          const SizedBox(height: CrSpace.xs),
          Text(
            'Questions about your membership, card or an offer? Get in touch.',
            textAlign: TextAlign.center,
            style: context.text.bodyMedium?.copyWith(color: context.colors.onSurfaceVariant),
          ),
          const SizedBox(height: CrSpace.xl),
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: const Icon(Icons.mail_outline_rounded),
                  title: const Text('Email support'),
                  subtitle: const Text(AppConfig.supportEmail),
                  onTap: () => launchUrl(Uri(scheme: 'mailto', path: AppConfig.supportEmail, query: 'subject=Ceylon%20Rewards%20app')),
                ),
                const Divider(indent: 56),
                ListTile(
                  leading: const Icon(Icons.chat_bubble_outline_rounded),
                  title: const Text('Contact form'),
                  subtitle: const Text('ceylonrewards.lk/contact'),
                  onTap: () => launchUrl(AppConfig.web('/contact')),
                ),
                const Divider(indent: 56),
                ListTile(
                  leading: const Icon(Icons.help_outline_rounded),
                  title: const Text('How Ceylon Rewards works'),
                  onTap: () => launchUrl(AppConfig.web('/how-it-works')),
                ),
                const Divider(indent: 56),
                ListTile(
                  leading: const Icon(Icons.article_outlined),
                  title: const Text('Open-source licences'),
                  onTap: () => showLicensePage(context: context, applicationName: 'Ceylon Rewards'),
                ),
              ],
            ),
          ),
          const SizedBox(height: CrSpace.lg),
          Text('Lost your card or think someone else is using it? Contact support straight away so we can block it.', style: context.text.bodySmall),
        ],
      ),
    );
  }
}
