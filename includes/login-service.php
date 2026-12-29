<?php
final class PortalLoginService
{
    public function __construct(private PDO $pdo) {}

    public function attempt(string $identifier, string $password, string $role): array
    {
        $find = $this->pdo->prepare(
            "SELECT l.*, u.first_Name, u.last_Name FROM Login l JOIN User u ON u.user_ID = l.user_ID
             WHERE l.user_Email = ? OR (LOCATE('@', ?) = 0 AND SUBSTRING_INDEX(l.user_Email, '@', 1) = ?)
             LIMIT 2"
        );
        $find->execute([$identifier, $identifier, $identifier]);
        $matches = $find->fetchAll(PDO::FETCH_ASSOC);
        if (count($matches) !== 1) return ['allowed' => false, 'reason' => 'credentials'];
        $user = $matches[0];
        if ((int) $user['lock_var'] !== 0) return ['allowed' => false, 'reason' => 'locked'];

        if (!password_verify($password, $user['user_Password'])) {
            // MySQL applies SET left to right, so lock_var sees the new count.
            $this->pdo->prepare('UPDATE Login SET no_Of_Tries = no_Of_Tries + 1, lock_var = IF(no_Of_Tries >= 3, 1, 0) WHERE user_ID = ?')
                ->execute([$user['user_ID']]);
            return ['allowed' => false, 'reason' => $user['no_Of_Tries'] >= 2 ? 'attempt-limit' : 'credentials'];
        }
        if ($role !== '' && $role !== $user['user_Type']) return ['allowed' => false, 'reason' => 'portal'];

        $this->pdo->prepare('UPDATE Login SET no_Of_Tries = 0 WHERE user_ID = ?')->execute([$user['user_ID']]);
        return ['allowed' => true, 'auth_version' => hash('sha256', $user['user_Password'])] + $user;
    }
}
