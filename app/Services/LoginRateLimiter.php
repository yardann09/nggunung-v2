<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use Throwable;

/**
 * Pembatasan login lintas-session, disimpan di InnoDB.
 * Gunakan REMOTE_ADDR yang disediakan web server, bukan X-Forwarded-For yang belum dipercaya.
 */
final class LoginRateLimiter
{
    public const WINDOW_SECONDS = 900;
    public const ACCOUNT_MAX_FAILURES = 5;
    public const IP_MAX_FAILURES = 30;

    /**
     * $verify menerima PDO dalam transaksi dan mengembalikan row pengguna jika login valid.
     * Format hasil: status = success|invalid|limited, user, retry_after (detik).
     * Operasi check, verify, dan increment dilindungi transaksi + row lock.
     *
     * @param callable(PDO):?array $verify
     * @return array{status:string,user:?array,retry_after:int}
     */
    public static function checkAndVerify(PDO $db, string $email, string $remoteIp, callable $verify): array
    {
        $account = hash('sha256', 'account:' . strtolower(trim($email)));
        $ip = filter_var($remoteIp, FILTER_VALIDATE_IP) ? bin2hex(inet_pton($remoteIp)) : 'unknown';
        $ipHash = hash('sha256', 'ip:' . $ip);
        $buckets = [
            ['scope' => 'account', 'hash' => $account, 'limit' => self::ACCOUNT_MAX_FAILURES],
            ['scope' => 'ip', 'hash' => $ipHash, 'limit' => self::IP_MAX_FAILURES],
        ];

        $db->beginTransaction();
        try {
            $states = [];
            $insert = $db->prepare(
                'INSERT INTO login_rate_limits (scope, identity_hash, failed_attempts, window_started_at) '
                . "VALUES (?, ?, 0, UTC_TIMESTAMP(6)) ON DUPLICATE KEY UPDATE scope = VALUES(scope)"
            );
            $select = $db->prepare(
                'SELECT failed_attempts, '
                . 'GREATEST(0, TIMESTAMPDIFF(SECOND, window_started_at, UTC_TIMESTAMP(6))) AS elapsed_seconds '
                . 'FROM login_rate_limits WHERE scope = ? AND identity_hash = ? FOR UPDATE'
            );
            $resetExpired = $db->prepare(
                'UPDATE login_rate_limits SET failed_attempts = 0, window_started_at = UTC_TIMESTAMP(6) '
                . 'WHERE scope = ? AND identity_hash = ?'
            );
            // Urutan penguncian tetap: akun, kemudian IP (mencegah deadlock silang).
            foreach ($buckets as $bucket) {
                $params = [$bucket['scope'], $bucket['hash']];
                $insert->execute($params);
                $select->execute($params);
                $row = $select->fetch(PDO::FETCH_ASSOC);
                $select->closeCursor();
                if (!is_array($row)) {
                    throw new \RuntimeException('Rate limit row tidak ditemukan setelah insert.');
                }
                $elapsed = (int) $row['elapsed_seconds'];
                $count = (int) $row['failed_attempts'];
                if ($elapsed >= self::WINDOW_SECONDS) {
                    $resetExpired->execute($params);
                    $elapsed = 0;
                    $count = 0;
                }
                $states[$bucket['scope']] = [
                    'count' => $count,
                    'elapsed' => $elapsed,
                    'limit' => $bucket['limit'],
                    'params' => $params,
                ];
            }

            $retryAfter = 0;
            foreach ($states as $state) {
                if ($state['count'] >= $state['limit']) {
                    $retryAfter = max($retryAfter, max(1, self::WINDOW_SECONDS - $state['elapsed']));
                }
            }
            if ($retryAfter > 0) {
                $db->commit();
                return ['status' => 'limited', 'user' => null, 'retry_after' => $retryAfter];
            }

            $user = $verify($db);
            if ($user !== null) {
                if (!is_array($user)) {
                    throw new \UnexpectedValueException('Callback autentikasi harus mengembalikan array atau null.');
                }
                // Reset akun setelah login valid. Penghitung IP tetap ada untuk menangkal password spraying.
                $resetAccount = $db->prepare(
                    'UPDATE login_rate_limits SET failed_attempts = 0, window_started_at = UTC_TIMESTAMP(6) '
                    . 'WHERE scope = ? AND identity_hash = ?'
                );
                $resetAccount->execute($states['account']['params']);
                $db->commit();
                return ['status' => 'success', 'user' => $user, 'retry_after' => 0];
            }

            $increment = $db->prepare(
                'UPDATE login_rate_limits SET failed_attempts = failed_attempts + 1, '
                . 'last_failed_at = UTC_TIMESTAMP(6) WHERE scope = ? AND identity_hash = ?'
            );
            foreach ($states as $state) {
                $increment->execute($state['params']);
            }
            $db->commit();
            $newRetryAfter = 0;
            foreach ($states as $state) {
                if (($state['count'] + 1) >= $state['limit']) {
                    $newRetryAfter = max($newRetryAfter, max(1, self::WINDOW_SECONDS - $state['elapsed']));
                }
            }
            if ($newRetryAfter > 0) {
                return ['status' => 'limited', 'user' => null, 'retry_after' => $newRetryAfter];
            }
            return ['status' => 'invalid', 'user' => null, 'retry_after' => 0];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // Fail-closed: login tidak boleh diterima jika penyimpanan pembatasan gagal.
            throw $e;
        }
    }
}
