import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/auth/session_controller.dart';
import '../../../core/errors/app_failure.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/theme/tokens.dart';
import '../../../core/widgets/states.dart';
import '../data/profile_repository.dart';

/// Edits only the fields the API lets customers change. Email is changed through a verified
/// flow on the website, so it is shown read-only here.
class EditProfileScreen extends ConsumerStatefulWidget {
  const EditProfileScreen({super.key});

  @override
  ConsumerState<EditProfileScreen> createState() => _EditProfileScreenState();
}

class _EditProfileScreenState extends ConsumerState<EditProfileScreen> {
  final _form = GlobalKey<FormState>();
  late final _c = ref.read(currentCustomerProvider)!;
  late final _first = TextEditingController(text: _c.firstName);
  late final _last = TextEditingController(text: _c.lastName);
  late final _phone = TextEditingController(text: _c.phone);
  late final _dob = TextEditingController(text: _c.dateOfBirth);
  late final _address = TextEditingController(text: _c.addressLine);
  bool _busy = false;
  Map<String, List<String>> _errors = const {};

  @override
  void dispose() {
    for (final c in [_first, _last, _phone, _dob, _address]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _pickDob() async {
    final now = DateTime.now();
    final initial = DateTime.tryParse(_dob.text) ?? DateTime(now.year - 30);
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime(1900, 1, 2),
      lastDate: DateTime(now.year - 13, now.month, now.day),
    );
    if (picked != null) {
      _dob.text = '${picked.year.toString().padLeft(4, '0')}-${picked.month.toString().padLeft(2, '0')}-${picked.day.toString().padLeft(2, '0')}';
    }
  }

  Future<void> _save() async {
    if (!(_form.currentState?.validate() ?? false)) return;
    String? v(TextEditingController c) => c.text.trim().isEmpty ? null : c.text.trim();
    final changes = <String, Object?>{
      if (v(_first) != _c.firstName) 'first_name': v(_first),
      if (v(_last) != _c.lastName) 'last_name': v(_last),
      if (v(_phone) != _c.phone && v(_phone) != null) 'phone': v(_phone),
      if (v(_dob) != _c.dateOfBirth) 'date_of_birth': v(_dob),
      if (v(_address) != _c.addressLine) 'address_line': v(_address),
    };
    if (changes.isEmpty) {
      Navigator.of(context).maybePop();
      return;
    }
    setState(() {
      _busy = true;
      _errors = const {};
    });
    try {
      final updated = await ref.read(profileRepositoryProvider).update(changes);
      ref.read(sessionControllerProvider.notifier).updateCustomer(updated);
      if (mounted) {
        showMessage(context, 'Profile updated');
        Navigator.of(context).maybePop();
      }
    } on AppFailure catch (f) {
      setState(() => _errors = f.fieldErrors);
      if (mounted) showFailure(context, f);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  String? _err(String key) => _errors[key]?.first;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Personal details')),
      body: SafeArea(
        child: Form(
          key: _form,
          child: ListView(
            padding: const EdgeInsets.all(CrSpace.page),
            children: [
              TextFormField(
                controller: _first,
                textCapitalization: TextCapitalization.words,
                autofillHints: const [AutofillHints.givenName],
                decoration: InputDecoration(labelText: 'First name', errorText: _err('first_name')),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter your first name' : null,
              ),
              const SizedBox(height: CrSpace.md),
              TextFormField(
                controller: _last,
                textCapitalization: TextCapitalization.words,
                autofillHints: const [AutofillHints.familyName],
                decoration: InputDecoration(labelText: 'Last name', errorText: _err('last_name')),
                validator: (v) => (v == null || v.trim().isEmpty) ? 'Enter your last name' : null,
              ),
              const SizedBox(height: CrSpace.md),
              TextFormField(
                initialValue: _c.email,
                enabled: false,
                decoration: const InputDecoration(labelText: 'Email', helperText: 'To change your email, use your account page on ceylonrewards.lk.'),
              ),
              const SizedBox(height: CrSpace.md),
              TextFormField(
                controller: _phone,
                keyboardType: TextInputType.phone,
                autofillHints: const [AutofillHints.telephoneNumber],
                inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9+ ]'))],
                decoration: InputDecoration(labelText: 'Mobile number', errorText: _err('phone')),
              ),
              const SizedBox(height: CrSpace.md),
              TextFormField(
                controller: _dob,
                readOnly: true,
                onTap: _pickDob,
                decoration: InputDecoration(
                  labelText: 'Date of birth',
                  suffixIcon: const Icon(Icons.calendar_today_outlined),
                  errorText: _err('date_of_birth'),
                ),
              ),
              const SizedBox(height: CrSpace.md),
              TextFormField(
                controller: _address,
                maxLength: 255,
                autofillHints: const [AutofillHints.fullStreetAddress],
                decoration: InputDecoration(labelText: 'Address', errorText: _err('address_line')),
              ),
              const SizedBox(height: CrSpace.lg),
              FilledButton(
                onPressed: _busy ? null : _save,
                child: _busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4)) : const Text('Save changes'),
              ),
              const SizedBox(height: CrSpace.sm),
              Text('Your membership number, status and verification details are managed by Ceylon Rewards.', style: context.text.bodySmall),
            ],
          ),
        ),
      ),
    );
  }
}
