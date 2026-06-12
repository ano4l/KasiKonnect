<?php
/**
 * Supabase OAuth bridge for the PHP app.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

function supabaseAllowedProviders(): array {
    return array_values(array_filter(array_map(
        fn($provider) => strtolower(trim($provider)),
        explode(',', SUPABASE_OAUTH_PROVIDERS)
    )));
}

function supabaseBase64Url(string $bytes): string {
    return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
}

function supabasePkcePair(): array {
    $codeVerifier = supabaseBase64Url(random_bytes(64));
    return [
        'verifier' => $codeVerifier,
        'challenge' => supabaseBase64Url(hash('sha256', $codeVerifier, true)),
        'method' => 's256',
    ];
}

function supabaseValidateProvider(string $provider): string {
    $provider = strtolower(trim($provider));
    if (!preg_match('/^[a-z0-9_-]+$/', $provider)) {
        throw new RuntimeException('Invalid OAuth provider.');
    }
    if (!in_array($provider, supabaseAllowedProviders(), true)) {
        throw new RuntimeException('OAuth provider is not enabled for this app.');
    }
    return $provider;
}

function supabaseAuthHeaders(?string $jwt = null): array {
    $bearer = $jwt ?: SUPABASE_PUBLISHABLE_KEY;
    return [
        'apikey: ' . SUPABASE_PUBLISHABLE_KEY,
        'Authorization: Bearer ' . $bearer,
        'Content-Type: application/json',
    ];
}

function supabaseAuthRequest(string $method, string $path, ?array $body = null, ?string $jwt = null): array {
    $url = SUPABASE_URL . '/auth/v1' . $path;
    $payload = $body === null ? null : json_encode($body);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => supabaseAuthHeaders($jwt),
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\n", supabaseAuthHeaders($jwt)),
                'content' => $payload ?? '',
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);
        $raw = file_get_contents($url, false, $context);
        $statusLine = $http_response_header[0] ?? '';
        preg_match('/\s(\d{3})\s/', $statusLine, $matches);
        $status = isset($matches[1]) ? (int)$matches[1] : 0;
        $curlError = $raw === false ? 'Request failed.' : '';
    }

    if (($raw === false || $raw === '') && $status >= 200 && $status < 300) {
        return ['success' => true, 'status' => $status, 'data' => [], 'error' => null];
    }

    if ($raw === false || $raw === '') {
        return ['success' => false, 'status' => $status, 'data' => null, 'error' => $curlError ?: 'Empty Supabase response.'];
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return ['success' => false, 'status' => $status, 'data' => null, 'error' => 'Invalid Supabase response.'];
    }

    if ($status < 200 || $status >= 300) {
        $message = $data['msg'] ?? $data['message'] ?? $data['error_description'] ?? $data['error'] ?? 'Supabase Auth request failed.';
        return ['success' => false, 'status' => $status, 'data' => $data, 'error' => (string)$message];
    }

    return ['success' => true, 'status' => $status, 'data' => $data, 'error' => null];
}

function supabaseOAuthStartUrl(string $provider, string $returnTo = ''): string {
    $provider = supabaseValidateProvider($provider);
    $state = supabaseBase64Url(random_bytes(24));
    $pkce = supabasePkcePair();

    $_SESSION['supabase_oauth_state'] = [
        'state' => $state,
        'provider' => $provider,
        'code_verifier' => $pkce['verifier'],
        'return_to' => supabaseSafeReturnTo($returnTo),
        'created_at' => time(),
    ];

    $redirectTo = BASE_URL . '/supabase-oauth-callback.php?state=' . rawurlencode($state);
    $params = [
        'provider' => $provider,
        'redirect_to' => $redirectTo,
        'code_challenge' => $pkce['challenge'],
        'code_challenge_method' => $pkce['method'],
    ];

    return SUPABASE_URL . '/auth/v1/authorize?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function supabaseRequestMagicLink(string $email, string $returnTo = ''): array {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'status' => 0, 'data' => null, 'error' => 'Enter a valid email address.'];
    }

    $state = supabaseBase64Url(random_bytes(24));
    $pkce = supabasePkcePair();
    $_SESSION['supabase_magic_state'] = [
        'state' => $state,
        'email' => $email,
        'code_verifier' => $pkce['verifier'],
        'return_to' => supabaseSafeReturnTo($returnTo),
        'created_at' => time(),
    ];

    $redirectTo = BASE_URL . '/supabase-magic-callback.php?state=' . rawurlencode($state);
    $path = '/otp?redirect_to=' . rawurlencode($redirectTo);

    $response = supabaseAuthRequest('POST', $path, [
        'email' => $email,
        'data' => [],
        'create_user' => true,
        'gotrue_meta_security' => ['captcha_token' => null],
        'code_challenge' => $pkce['challenge'],
        'code_challenge_method' => $pkce['method'],
    ]);

    if (!$response['success']) {
        unset($_SESSION['supabase_magic_state']);
    }

    return $response;
}

function supabaseSafeReturnTo(string $returnTo): string {
    if ($returnTo === '') return BASE_URL . '/';
    if (str_starts_with($returnTo, BASE_URL)) return $returnTo;
    if (str_starts_with($returnTo, '/')) return BASE_URL . $returnTo;
    return BASE_URL . '/';
}

function supabaseExchangeCodeForSession(string $authCode, string $codeVerifier): array {
    return supabaseAuthRequest('POST', '/token?grant_type=pkce', [
        'auth_code' => $authCode,
        'code_verifier' => $codeVerifier,
    ]);
}

function supabaseVerifyOtpTokenHash(string $tokenHash, string $type = 'email'): array {
    $type = strtolower(trim($type ?: 'email'));
    $allowedTypes = ['email', 'magiclink', 'signup'];
    if (!in_array($type, $allowedTypes, true)) {
        return ['success' => false, 'status' => 0, 'data' => null, 'error' => 'Unsupported Supabase email link type.'];
    }

    return supabaseAuthRequest('POST', '/verify', [
        'token_hash' => $tokenHash,
        'type' => $type,
        'gotrue_meta_security' => ['captcha_token' => null],
    ]);
}

function supabaseFetchUser(string $accessToken): array {
    return supabaseAuthRequest('GET', '/user', null, $accessToken);
}

function supabaseProviderUser(array $sessionData): ?array {
    if (!empty($sessionData['user']) && is_array($sessionData['user'])) {
        return $sessionData['user'];
    }
    if (!empty($sessionData['access_token'])) {
        $response = supabaseFetchUser($sessionData['access_token']);
        if ($response['success'] && !empty($response['data']) && is_array($response['data'])) {
            return $response['data'];
        }
    }
    return null;
}

function supabaseUsernameFromEmail(string $email): string {
    $base = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', strstr($email, '@', true) ?: 'user'));
    $base = trim($base, '_') ?: 'user';
    $base = substr($base, 0, 42);

    $db = getDB();
    $username = $base;
    $suffix = 1;
    while (true) {
        $stmt = $db->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        if (!$stmt->fetch()) return $username;
        $suffix++;
        $username = substr($base, 0, 42 - strlen((string)$suffix)) . $suffix;
    }
}

function supabaseFindOrCreateLocalUser(array $supabaseUser): array {
    $email = strtolower(trim((string)($supabaseUser['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Supabase did not return a valid email address.');
    }

    $metadata = $supabaseUser['user_metadata'] ?? [];
    $fullName = trim((string)($metadata['full_name'] ?? $metadata['name'] ?? strstr($email, '@', true)));
    $emailVerified = !empty($supabaseUser['email_confirmed_at']) || !empty($metadata['email_verified']);

    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        if ($user['status'] !== 'active') {
            throw new RuntimeException('This local account is suspended.');
        }
        if (($fullName !== '') || $emailVerified) {
            $stmt = $db->prepare('UPDATE users SET full_name = COALESCE(NULLIF(full_name, ""), ?), email_verified = GREATEST(email_verified, ?) WHERE id = ?');
            $stmt->execute([$fullName ?: $user['full_name'], $emailVerified ? 1 : 0, $user['id']]);
        }
        return $user;
    }

    $username = supabaseUsernameFromEmail($email);
    $passwordHash = password_hash(supabaseBase64Url(random_bytes(32)), PASSWORD_DEFAULT);
    $stmt = $db->prepare(
        'INSERT INTO users (username, email, password_hash, full_name, email_verified, status) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$username, $email, $passwordHash, $fullName ?: null, $emailVerified ? 1 : 0, 'active']);
    $userId = (int)$db->lastInsertId();

    $stmt = $db->prepare(
        'INSERT INTO user_roles (user_id, role_id) SELECT ?, id FROM roles WHERE name = ?'
    );
    $stmt->execute([$userId, 'user']);

    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function supabaseLoginLocalUser(array $localUser, array $sessionData, array $supabaseUser): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$localUser['id'];
    $_SESSION['username'] = $localUser['username'];
    $_SESSION['supabase_user_id'] = $supabaseUser['id'] ?? null;
    $_SESSION['supabase_access_token'] = $sessionData['access_token'] ?? null;
    $_SESSION['supabase_refresh_token'] = $sessionData['refresh_token'] ?? null;
}

function supabaseSignOut(?string $accessToken): void {
    if ($accessToken) {
        supabaseAuthRequest('POST', '/logout', [], $accessToken);
    }
}
