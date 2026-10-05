<?php

declare(strict_types=1);

namespace App\Modules\Security\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum AuthenticationEventType: string
{
    use HasValues;

    case LoginSucceeded = 'login_succeeded';
    case LoginFailed = 'login_failed';
    case Logout = 'logout';
    case PasswordResetRequested = 'password_reset_requested';
    case PasswordChanged = 'password_changed';
    case MfaEnrolled = 'mfa_enrolled';
    case MfaFailed = 'mfa_failed';
    case AccountLocked = 'account_locked';
}
