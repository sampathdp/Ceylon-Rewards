import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/errors/app_failure.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/states.dart';
import '../data/auth_repository.dart';

/// Requests a reset email. The answer is the same whether or not the address has an account,
/// so the app cannot be used to discover members. The link in the email opens the website.
class ForgotPasswordScreen extends ConsumerStatefulWidget {
  const ForgotPasswordScreen({super.key, this.initialEmail});
  final String? initialEmail;

  @override
  ConsumerState<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends ConsumerState<ForgotPasswordScreen> {
  late final _email = TextEditingController(text: widget.initialEmail);
  final _form = GlobalKey<FormState>();
  bool _busy = false;
  bool _sent = false;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    if (!(_form.currentState?.validate() ?? false)) return;
    setState(() => _busy = true);
    try {
      await ref.read(authRepositoryProvider).forgotPassword(_email.text);
      setState(() => _sent = true);
    } on AppFailure catch (f) {
      if (mounted) showFailure(context, f);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Reset password')),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(CrSpace.page),
          children: [
            if (_sent) ...[
              const EmptyState(
                icon: Icons.mark_email_read_outlined,
                title: 'Check your email',
                message: 'If an account uses this address, we have sent a link to reset your password. The link expires in 60 minutes.',
              ),
              FilledButton(onPressed: () => Navigator.of(context).maybePop(), child: const Text('Back to sign in')),
            ] else
              Form(
                key: _form,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text('Enter the email address on your account and we will send you a reset link.', style: context.text.bodyLarge),
                    const SizedBox(height: CrSpace.lg),
                    TextFormField(
                      controller: _email,
                      keyboardType: TextInputType.emailAddress,
                      autofillHints: const [AutofillHints.email],
                      decoration: const InputDecoration(labelText: 'Email address', prefixIcon: Icon(Icons.mail_outline_rounded)),
                      validator: (v) => (v == null || !v.contains('@')) ? 'Enter a valid email address' : null,
                      onFieldSubmitted: (_) => _send(),
                    ),
                    const SizedBox(height: CrSpace.lg),
                    FilledButton(
                      onPressed: _busy ? null : _send,
                      child: _busy
                          ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4))
                          : const Text('Send reset link'),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}
