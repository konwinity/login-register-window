<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// ── Class ─────────────────────────────────────────────────────────────────────

class Person {
    protected string $firstName = "";
    protected string $lastName  = "";
    protected int    $age       = 20;
    protected string $login     = "";
    protected string $password  = "";

    public function __get(string $name): mixed {
        if (property_exists($this, $name)) return $this->$name;
        throw new InvalidArgumentException("Property '$name' does not exist.");
    }

    public function __set(string $name, mixed $value): void {
        switch ($name) {
            case 'age':
                if (!is_int($value) || $value <= 0 || $value > 150)
                    throw new InvalidArgumentException("Age must be a number between 1 and 150.");
                $this->age = $value;
                break;
            case 'firstName':
            case 'lastName':
            case 'login':
                if (!is_string($value) || mb_strlen(trim($value)) < 2)
                    throw new InvalidArgumentException("Field '$name' must be longer than 2 characters.");
                $this->$name = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
                break;
            case 'password':
                if (!is_string($value) || mb_strlen($value) < 3)
                    throw new InvalidArgumentException("Password must be longer than 2 characters.");
                $this->password = password_hash($value, PASSWORD_BCRYPT);
                break;
            default:
                throw new InvalidArgumentException("Unknown property '$name'.");
        }
    }

    public function verifyPassword(string $plain): bool {
        return password_verify($plain, $this->password);
    }

    public function toPublicArray(): array {
        return [
            'firstName' => $this->firstName,
            'lastName'  => $this->lastName,
            'age'       => $this->age,
            'login'     => $this->login,
        ];
    }
}

// ── Helpers ───────────────────────────────────────────────────────────────────

function json_ok(array $data): never {
    echo json_encode(['ok' => true, ...$data]);
    exit;
}

function json_err(string $msg, int $code = 400): never {
    http_response_code($code);
    echo json_encode(['ok' => false, 'message' => $msg]);
    exit;
}

// ── Bootstrap ─────────────────────────────────────────────────────────────────

if (!isset($_SESSION['users'])) $_SESSION['users'] = [];

$body   = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $body['action'] ?? '';

// ── Routes ────────────────────────────────────────────────────────────────────

try {
    // GET current user status
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        if (isset($_SESSION['logged_user'])) {
            $u = unserialize($_SESSION['logged_user']);
            json_ok(['user' => $u->toPublicArray()]);
        }
        json_ok(['user' => null]);
    }

    // REGISTER
    if ($action === 'register') {
        $login = trim($body['login'] ?? '');
        if (isset($_SESSION['users'][$login]))
            json_err("The login '{$login}' is already taken.");

        $user = new Person();
        $user->firstName = $body['firstName'] ?? '';
        $user->lastName  = $body['lastName']  ?? '';
        $user->age       = (int)($body['age'] ?? 0);
        $user->login     = $login;
        $user->password  = $body['password']  ?? '';

        $_SESSION['users'][$user->login] = serialize($user);
        json_ok(['message' => 'Registration successful! You can now log in.']);
    }

    // LOGIN
    if ($action === 'login') {
        $login = trim($body['login'] ?? '');
        if (!isset($_SESSION['users'][$login]))
            json_err("User '{$login}' not found.");

        $user = unserialize($_SESSION['users'][$login]);
        if (!$user->verifyPassword($body['password'] ?? ''))
            json_err("Incorrect password.");

        $_SESSION['logged_user'] = serialize($user);
        json_ok(['message' => "Welcome back, {$user->firstName}!", 'user' => $user->toPublicArray()]);
    }

    // LOGOUT
    if ($action === 'logout') {
        unset($_SESSION['logged_user']);
        json_ok(['message' => 'You have been logged out.']);
    }

    json_err("Unknown action.", 400);

} catch (InvalidArgumentException $e) {
    json_err($e->getMessage());
}
