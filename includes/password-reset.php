<?php
function reset_password_error(string $password, string $confirmation): string
{
    if (strlen($password) < 12 || strlen($password) > 72) return 'Use 12 to 72 characters.';
    return $password === $confirmation ? '' : 'The passwords do not match.';
}

final class PasswordResetService
{
    private function __construct(private PDO $pdo) {}
    public static function withDurableMail(PDO $pdo): self { return new self($pdo); }

    private function run(string $sql, array $params): PDOStatement
    {
        $s = $this->pdo->prepare($sql);
        $s->execute($params);
        return $s;
    }

    // Unknown emails get a row too, so the response doesn't reveal who has an account.
    public function issue(string $email, string $ip, string $role): array
    {
        $recent = $this->run('SELECT COUNT(*) FROM Password_Reset WHERE (email = ? OR ip = ?) AND created_At > NOW() - INTERVAL 15 MINUTE', [$email, $ip])->fetchColumn();
        if ($recent >= 3) return ['limited' => true, 'id' => null];

        $userId = $this->run("SELECT user_ID FROM Login WHERE user_Email = ? AND (? = '' OR user_Type = ?)", [$email, $role, $role])->fetchColumn() ?: null;
        $code = sprintf('%06d', random_int(0, 999999));
        $this->run('UPDATE Password_Reset SET used = 1 WHERE email = ?', [$email]);
        $this->run('INSERT INTO Password_Reset (user_ID, email, ip, code_Hash, expires_At) VALUES (?,?,?,?, NOW() + INTERVAL 15 MINUTE)',
            [$userId, $email, $ip, password_hash($code, PASSWORD_DEFAULT)]);
        $id = (int) $this->pdo->lastInsertId();
        if ($userId) AccountNotifications::resetCode($email, $code);
        return ['limited' => false, 'id' => $id];
    }

    // Returns a one-time grant, or null. Each code allows 5 guesses.
    public function verify(int $id, string $code): ?string
    {
        $claimed = $this->run('UPDATE Password_Reset SET tries = tries + 1 WHERE reset_ID = ? AND used = 0 AND tries < 5 AND expires_At > NOW()', [$id])->rowCount();
        if (!$claimed) return null;
        $row = $this->run('SELECT user_ID, code_Hash FROM Password_Reset WHERE reset_ID = ?', [$id])->fetch(PDO::FETCH_ASSOC);
        if (!password_verify($code, $row['code_Hash']) || !$row['user_ID']) return null;
        $grant = bin2hex(random_bytes(32));
        $this->run('UPDATE Password_Reset SET grant_Hash = ? WHERE reset_ID = ?', [hash('sha256', $grant), $id]);
        return $grant;
    }

    public function verifyForEmail(string $email, string $code, string $role): ?array
    {
        $id = $this->run("SELECT r.reset_ID FROM Password_Reset r JOIN Login l ON l.user_ID = r.user_ID
            WHERE r.email = ? AND r.used = 0 AND (? = '' OR l.user_Type = ?) ORDER BY r.reset_ID DESC LIMIT 1", [$email, $role, $role])->fetchColumn();
        $grant = $id ? $this->verify((int) $id, $code) : null;
        return $grant ? ['id' => (int) $id, 'grant' => $grant] : null;
    }

    public function complete(int $id, string $grant, string $password): bool
    {
        $this->pdo->beginTransaction();
        $userId = $this->run('SELECT user_ID FROM Password_Reset WHERE reset_ID = ? AND used = 0 AND grant_Hash = ? AND expires_At > NOW() FOR UPDATE',
            [$id, hash('sha256', $grant)])->fetchColumn();
        if ($userId) {
            // Does not unlock the account.
            $this->run('UPDATE Login SET user_Password = ? WHERE user_ID = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
            $this->run('UPDATE Password_Reset SET used = 1 WHERE reset_ID = ?', [$id]);
        }
        $this->pdo->commit();
        return (bool) $userId;
    }
}
