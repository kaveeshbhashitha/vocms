<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/User.php';

/**
 * Authentication and RBAC: login, session, role checks.
 * Vendors see only their own data via vendor_id scope.
 */
class AuthService
{
    private const SESSION_USER_ID = 'vocms_user_id';
    private const SESSION_ROLES = 'vocms_roles';
    private const SESSION_VENDOR_ID = 'vocms_vendor_id';

    public function __construct(private PDO $db) {}

    public function login(string $username, string $password): ?User
    {
        $stmt = $this->db->prepare(
            'SELECT id, username, email, password_hash, vendor_id, is_active, last_login_at, created_at FROM users WHERE username = ? AND is_active = 1'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return null;
        }
        $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $row['id']]);
        $user = User::fromRow($row);
        $this->setSession($user);
        return $user;
    }

    private function setSession(User $user): void
    {
        $stmt = $this->db->prepare(
            'SELECT r.code FROM roles r INNER JOIN user_roles ur ON ur.role_id = r.id WHERE ur.user_id = ?'
        );
        $stmt->execute([$user->id]);
        $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $_SESSION[self::SESSION_USER_ID] = $user->id;
        $_SESSION[self::SESSION_ROLES] = $roles;
        $_SESSION[self::SESSION_VENDOR_ID] = $user->vendor_id;
    }

    public function logout(): void
    {
        unset($_SESSION[self::SESSION_USER_ID], $_SESSION[self::SESSION_ROLES], $_SESSION[self::SESSION_VENDOR_ID]);
    }

    public function getCurrentUserId(): ?int
    {
        $id = $_SESSION[self::SESSION_USER_ID] ?? null;
        return $id !== null ? (int) $id : null;
    }

    /** @return string[] Role codes (ADMIN, VENDOR, etc.) */
    public function getCurrentUserRoles(): array
    {
        return $_SESSION[self::SESSION_ROLES] ?? [];
    }

    /** Vendor data scope: for VENDOR role, only this vendor's data is visible. */
    public function getCurrentVendorId(): ?int
    {
        $id = $_SESSION[self::SESSION_VENDOR_ID] ?? null;
        return $id !== null ? (int) $id : null;
    }

    public function isLoggedIn(): bool
    {
        return $this->getCurrentUserId() !== null;
    }

    public function hasRole(string $roleCode): bool
    {
        return in_array($roleCode, $this->getCurrentUserRoles(), true);
    }

    public function hasAnyRole(array $roleCodes): bool
    {
        return count(array_intersect($roleCodes, $this->getCurrentUserRoles())) > 0;
    }

    /** Check permission by permission code (requires loading role_permissions). */
    public function hasPermission(string $permissionCode): bool
    {
        if ($this->hasRole('ADMIN')) {
            return true;
        }
        $userId = $this->getCurrentUserId();
        if ($userId === null) {
            return false;
        }
        $stmt = $this->db->prepare(
            'SELECT 1 FROM user_roles ur
             INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
             INNER JOIN permissions p ON p.id = rp.permission_id AND p.code = ?
             WHERE ur.user_id = ?'
        );
        $stmt->execute([$permissionCode, $userId]);
        return (bool) $stmt->fetch();
    }

    public function getCurrentUser(): ?User
    {
        $id = $this->getCurrentUserId();
        if ($id === null) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT id, username, email, vendor_id, is_active, last_login_at, created_at FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? User::fromRow($row) : null;
    }

    /** AUDITOR: read-only, can access only views (enforced in controllers). */
    public function isAuditor(): bool
    {
        return $this->hasRole('AUDITOR');
    }
}
