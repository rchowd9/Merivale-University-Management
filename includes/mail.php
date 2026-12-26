<?php
// Development only: codes go to the PHP/Apache error log instead of email.
final class AccountNotifications
{
    public static function validateConfiguration(): void
    {
        if (runtime_is_production()) throw new RuntimeException('Real email delivery is not set up.');
    }

    public static function resetCode(string $email, string $code): void
    {
        self::validateConfiguration();
        error_log("DEV ONLY reset code for $email: $code");
    }
}
