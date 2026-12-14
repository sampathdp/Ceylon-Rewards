import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/auth/session_controller.dart';
import '../../../core/config/app_config.dart';
import '../../../core/errors/app_failure.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/brand.dart';
import '../data/auth_repository.dart';

/// Sign-in for existing members: email and password, or mobile number and SMS code (both are
/// supported by the backend). There is no registration in the app.
class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

enum _Method { password, sms }

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _phone = TextEditingController();
  final _code = TextEditingController();
  _Method _method = _Method.password;
  bool _busy = false;
  bool _obscure = true;
  bool _codeSent = false;
  String? _error;
  int _resendIn = 0;
  Timer? _timer;

  @override
  void dispose() {
    _timer?.cancel();
    for (final c in [_email, _password, _phone, _code]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    if (!(_form.currentState?.validate() ?? false)) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    final session = ref.read(sessionControllerProvider.notifier);
    try {
      if (_method == _Method.password) {
        await session.signInWithPassword(_email.text, _password.text);
      } else if (!_codeSent) {
        await ref.read(authRepositoryProvider).requestOtp(_phone.text);
        setState(() => _codeSent = true);
        _startCooldown();
      } else {
        await session.signInWithOtp(_phone.text, _code.text);
      }
    } on AppFailure catch (f) {
      setState(() => _error = f.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _startCooldown() {
    _timer?.cancel();
    setState(() => _resendIn = 60);
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted || _resendIn <= 1) {
        t.cancel();
        if (mounted) setState(() => _resendIn = 0);
        return;
      }
      setState(() => _resendIn--);
    });
  }

  void _switch(_Method m) => setState(() {
    _method = m;
    _error = null;
    _codeSent = false;
    _code.clear();
  });

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: CrColors.ink,
      body: Theme(
        data: _darkTheme,
        child: Builder(
          builder: (context) {
            return SafeArea(
              child: Center(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.symmetric(horizontal: CrSpace.xl, vertical: CrSpace.xl),
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 440),
                    child: AutofillGroup(
                      child: Form(
                        key: _form,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            const Center(child: CrLogo(size: 128)),
                            const SizedBox(height: CrSpace.lg),
                            Text('Welcome back', textAlign: TextAlign.center, style: context.text.displaySmall),
                            const SizedBox(height: CrSpace.xs),
                            Text(
                              'Sign in to your Ceylon Rewards membership.',
                              textAlign: TextAlign.center,
                              style: context.text.bodyMedium?.copyWith(color: context.colors.onSurfaceVariant),
                            ),
                            const SizedBox(height: CrSpace.xl),
                            if (AppConfig.smsLoginEnabled)
                              SegmentedButton<_Method>(
                                segments: const [
                                  ButtonSegment(value: _Method.password, label: Text('Email'), icon: Icon(Icons.mail_outline_rounded)),
                                  ButtonSegment(value: _Method.sms, label: Text('Mobile'), icon: Icon(Icons.sms_outlined)),
                                ],
                                selected: {_method},
                                showSelectedIcon: false,
                                onSelectionChanged: _busy ? null : (s) => _switch(s.first),
                                style: SegmentedButton.styleFrom(
                                  selectedBackgroundColor: CrColors.goldMist,
                                  selectedForegroundColor: CrColors.gold,
                                  foregroundColor: CrColors.mutedOnDark,
                                  side: const BorderSide(color: CrColors.inkLine),
                                ),
                              ),
                            const SizedBox(height: CrSpace.lg),
                            ..._fields(context),
                            if (_error != null) ...[
                              const SizedBox(height: CrSpace.md),
                              Semantics(
                                liveRegion: true,
                                child: Container(
                                  padding: const EdgeInsets.all(CrSpace.sm),
                                  decoration: BoxDecoration(color: CrColors.danger.withValues(alpha: 0.14), borderRadius: CrRadius.all(CrRadius.md)),
                                  child: Row(
                                    children: [
                                      const Icon(Icons.info_outline_rounded, color: Color(0xFFF0A49B), size: 18),
                                      const SizedBox(width: CrSpace.xs),
                                      Expanded(
                                        child: Text(_error!, style: context.text.bodyMedium?.copyWith(color: const Color(0xFFF6C9C3))),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                            const SizedBox(height: CrSpace.lg),
                            FilledButton(
                              onPressed: _busy ? null : _submit,
                              child: _busy
                                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: CrColors.ink))
                                  : Text(_method == _Method.sms && !_codeSent ? 'Send code' : 'Sign in'),
                            ),
                            if (_method == _Method.password)
                              TextButton(
                                onPressed: _busy ? null : () => context.push('/login/forgot', extra: _email.text),
                                child: const Text('Forgot password?'),
                              ),
                            if (_method == _Method.sms && _codeSent)
                              TextButton(
                                onPressed: _busy || _resendIn > 0
                                    ? null
                                    : () => setState(() {
                                        _codeSent = false;
                                        _submit();
                                      }),
                                child: Text(_resendIn > 0 ? 'Resend code in $_resendIn s' : 'Resend code'),
                              ),
                            const SizedBox(height: CrSpace.xl),
                            Text(
                              'Membership is by invitation or through your organization. '
                              'If you do not have an account yet, visit ceylonrewards.lk.',
                              textAlign: TextAlign.center,
                              style: context.text.bodySmall,
                            ),
                            const SizedBox(height: CrSpace.sm),
                            Wrap(
                              alignment: WrapAlignment.center,
                              children: [
                                TextButton(onPressed: () => launchUrl(AppConfig.web('/privacy')), child: const Text('Privacy policy')),
                                TextButton(onPressed: () => launchUrl(AppConfig.web('/terms')), child: const Text('Terms & conditions')),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ),
              ),
            );
          },
        ),
      ),
    );
  }

  List<Widget> _fields(BuildContext context) {
    if (_method == _Method.password) {
      return [
        TextFormField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          textInputAction: TextInputAction.next,
          autofillHints: const [AutofillHints.email, AutofillHints.username],
          autocorrect: false,
          enabled: !_busy,
          decoration: const InputDecoration(labelText: 'Email address', prefixIcon: Icon(Icons.mail_outline_rounded)),
          validator: (v) =>
              (v == null || !RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(v.trim())) ? 'Enter the email address on your account' : null,
        ),
        const SizedBox(height: CrSpace.md),
        TextFormField(
          controller: _password,
          obscureText: _obscure,
          textInputAction: TextInputAction.done,
          autofillHints: const [AutofillHints.password],
          enabled: !_busy,
          onFieldSubmitted: (_) => _submit(),
          decoration: InputDecoration(
            labelText: 'Password',
            prefixIcon: const Icon(Icons.lock_outline_rounded),
            suffixIcon: IconButton(
              tooltip: _obscure ? 'Show password' : 'Hide password',
              icon: Icon(_obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined),
              onPressed: () => setState(() => _obscure = !_obscure),
            ),
          ),
          validator: (v) => (v == null || v.isEmpty) ? 'Enter your password' : null,
        ),
      ];
    }
    return [
      TextFormField(
        controller: _phone,
        keyboardType: TextInputType.phone,
        textInputAction: _codeSent ? TextInputAction.next : TextInputAction.done,
        autofillHints: const [AutofillHints.telephoneNumber],
        enabled: !_busy && !_codeSent,
        inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9+ ]'))],
        decoration: const InputDecoration(labelText: 'Mobile number', hintText: '07X XXX XXXX', prefixIcon: Icon(Icons.phone_iphone_rounded)),
        validator: (v) => (v == null || v.replaceAll(RegExp(r'\D'), '').length < 9) ? 'Enter the mobile number on your account' : null,
        onFieldSubmitted: (_) => _submit(),
      ),
      if (_codeSent) ...[
        const SizedBox(height: CrSpace.md),
        Text('We sent a 6-digit code to ${_phone.text} if it belongs to a member account.', style: context.text.bodySmall),
        const SizedBox(height: CrSpace.sm),
        TextFormField(
          controller: _code,
          keyboardType: TextInputType.number,
          autofillHints: const [AutofillHints.oneTimeCode],
          maxLength: 6,
          enabled: !_busy,
          inputFormatters: [FilteringTextInputFormatter.digitsOnly],
          decoration: const InputDecoration(labelText: 'Verification code', prefixIcon: Icon(Icons.password_rounded), counterText: ''),
          validator: (v) => (v == null || v.length != 6) ? 'Enter the 6-digit code' : null,
          onFieldSubmitted: (_) => _submit(),
        ),
      ],
    ];
  }
}

/// The login screen always uses the dark (Ink) theme for a consistent first impression.
final _darkTheme = AppTheme.dark();
