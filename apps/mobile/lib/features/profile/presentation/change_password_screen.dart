import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/errors/app_failure.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/states.dart';
import '../data/profile_repository.dart';

/// PUT /me/password. The server keeps this device signed in and signs out every other one.
class ChangePasswordScreen extends ConsumerStatefulWidget {
  const ChangePasswordScreen({super.key});

  @override
  ConsumerState<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends ConsumerState<ChangePasswordScreen> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController();
  final _next = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  Map<String, List<String>> _errors = const {};

  @override
  void dispose() {
    _current.dispose();
    _next.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (!(_form.currentState?.validate() ?? false)) return;
    setState(() {
      _busy = true;
      _errors = const {};
    });
    try {
      await ref.read(profileRepositoryProvider).changePassword(_current.text, _next.text);
      if (mounted) {
        showMessage(context, 'Password changed. Other devices have been signed out.');
        Navigator.of(context).maybePop();
      }
    } on AppFailure catch (f) {
      setState(() => _errors = f.fieldErrors);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Change password')),
      body: SafeArea(
        child: AutofillGroup(
          child: Form(
            key: _form,
            child: ListView(
              padding: const EdgeInsets.all(CrSpace.page),
              children: [
                TextFormField(
                  controller: _current,
                  obscureText: true,
                  autofillHints: const [AutofillHints.password],
                  decoration: InputDecoration(labelText: 'Current password', errorText: _errors['current_password']?.first),
                  validator: (v) => (v == null || v.isEmpty) ? 'Enter your current password' : null,
                ),
                const SizedBox(height: CrSpace.md),
                TextFormField(
                  controller: _next,
                  obscureText: true,
                  autofillHints: const [AutofillHints.newPassword],
                  decoration: InputDecoration(
                    labelText: 'New password',
                    helperText: 'At least 12 characters. A short phrase is easiest to remember.',
                    errorText: _errors['password']?.first,
                    errorMaxLines: 3,
                  ),
                  validator: (v) => (v == null || v.length < 12) ? 'Use at least 12 characters' : null,
                ),
                const SizedBox(height: CrSpace.md),
                TextFormField(
                  controller: _confirm,
                  obscureText: true,
                  autofillHints: const [AutofillHints.newPassword],
                  decoration: const InputDecoration(labelText: 'Confirm new password'),
                  validator: (v) => v != _next.text ? 'The passwords do not match' : null,
                ),
                const SizedBox(height: CrSpace.lg),
                FilledButton(
                  onPressed: _busy ? null : _save,
                  child: _busy
                      ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4))
                      : const Text('Change password'),
                ),
                const SizedBox(height: CrSpace.sm),
                Text('For your security, other devices signed in to your account will be signed out.', style: context.text.bodySmall),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
