<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/api.php';

function chessWalletEnsureAccount(mysqli $database, array $config, int $userId): int
{
    $openingBonus = max(0, (int) ($config['opening_bonus_coins'] ?? 1000));

    $database->begin_transaction();
    try {
        $statement = $database->prepare(
            'SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE'
        );
        $statement->bind_param('i', $userId);
        $statement->execute();
        $row = $statement->get_result()->fetch_assoc();
        $statement->close();

        if ($row !== null) {
            $database->commit();
            return max(0, (int) $row['balance']);
        }

        $statement = $database->prepare(
            'INSERT INTO chess_coin_accounts (user_id, balance, lifetime_earned) VALUES (?, ?, ?)'
        );
        $statement->bind_param('iii', $userId, $openingBonus, $openingBonus);
        $statement->execute();
        $statement->close();

        if ($openingBonus > 0) {
            $transactionType = 'opening_bonus';
            $referenceKey = 'opening_bonus:user:' . $userId;
            $notes = 'Opening bonus issued while initializing the permanent wallet';
            $statement = $database->prepare(
                'INSERT INTO chess_coin_transactions '
                . '(user_id, transaction_type, amount, balance_after, reference_key, notes) '
                . 'VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->bind_param(
                'isiiss',
                $userId,
                $transactionType,
                $openingBonus,
                $openingBonus,
                $referenceKey,
                $notes
            );
            $statement->execute();
            $statement->close();
        }

        $database->commit();
        return $openingBonus;
    } catch (Throwable $error) {
        try {
            $database->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }
}

function chessWalletSpinCountToday(mysqli $database, int $userId): int
{
    $transactionType = 'lucky_wheel';
    $statement = $database->prepare(
        'SELECT COUNT(*) AS total FROM chess_coin_transactions '
        . 'WHERE user_id = ? AND transaction_type = ? AND created_at >= UTC_DATE() '
        . 'AND created_at < DATE_ADD(UTC_DATE(), INTERVAL 1 DAY)'
    );
    $statement->bind_param('is', $userId, $transactionType);
    $statement->execute();
    $count = (int) ($statement->get_result()->fetch_assoc()['total'] ?? 0);
    $statement->close();
    return $count;
}

try {
    $config = chessApiLoadConfig();
    chessApiStartSession($config);
    require dirname(__DIR__, 2) . '/includes/db.php';
    require_once dirname(__DIR__, 2) . '/includes/auth.php';

    $method = chessApiRequireMethod('GET', 'POST');
    $player = chessResolvePlayer($chessDb, $config);
    $userId = (int) ($_SESSION['chess_user_id'] ?? 0);
    if ($userId < 1 || $player === null) {
        chessApiError('authentication_required', 'Please sign in to access your chess wallet.', 401);
    }

    $balance = chessWalletEnsureAccount($chessDb, $config, $userId);

    if ($method === 'GET') {
        $used = chessWalletSpinCountToday($chessDb, $userId);
        chessApiSuccess([
            'balance' => $balance,
            'spinsUsed' => min(3, $used),
            'spinsRemaining' => max(0, 3 - $used),
            'csrfToken' => chessApiCsrfToken(),
        ]);
    }

    chessApiRequireCsrf();
    chessRoomRateLimit('wallet_reward', 1);
    $payload = chessApiJsonBody();
    $action = strtolower(trim((string) ($payload['action'] ?? '')));
    if ($action !== 'spin') {
        chessApiError('invalid_wallet_action', 'Unsupported wallet action.', 422);
    }

    $rewards = [50, 100, 200, 500, 1000, 2500, 500, 100];

    $chessDb->begin_transaction();
    try {
        $used = chessWalletSpinCountToday($chessDb, $userId);
        if ($used >= 3) {
            chessApiError('spin_limit_reached', 'All 3 Lucky Wheel spins have been used today.', 409, [
                'spinsUsed' => $used,
                'spinsRemaining' => 0,
            ]);
        }

        $wallet = $chessDb->prepare(
            'SELECT balance FROM chess_coin_accounts WHERE user_id = ? LIMIT 1 FOR UPDATE'
        );
        $wallet->bind_param('i', $userId);
        $wallet->execute();
        $currentBalance = (int) ($wallet->get_result()->fetch_assoc()['balance'] ?? 0);
        $wallet->close();

        $rewardIndex = random_int(0, count($rewards) - 1);
        $reward = $rewards[$rewardIndex];
        $newBalance = $currentBalance + $reward;

        $update = $chessDb->prepare(
            'UPDATE chess_coin_accounts SET balance = ?, lifetime_earned = lifetime_earned + ?, updated_at = UTC_TIMESTAMP() '
            . 'WHERE user_id = ?'
        );
        $update->bind_param('iii', $newBalance, $reward, $userId);
        $update->execute();
        $update->close();

        $transactionType = 'lucky_wheel';
        $referenceKey = 'lucky_wheel:' . $userId . ':' . gmdate('Ymd') . ':' . ($used + 1);
        $notes = 'Lucky Wheel reward';
        $transaction = $chessDb->prepare(
            'INSERT INTO chess_coin_transactions '
            . '(user_id, transaction_type, amount, balance_after, reference_key, notes) '
            . 'VALUES (?, ?, ?, ?, ?, ?)'
        );
        $transaction->bind_param(
            'isiiss',
            $userId,
            $transactionType,
            $reward,
            $newBalance,
            $referenceKey,
            $notes
        );
        $transaction->execute();
        $transaction->close();

        $chessDb->commit();
    } catch (Throwable $error) {
        try {
            $chessDb->rollback();
        } catch (Throwable) {
        }
        throw $error;
    }

    chessApiSuccess([
        'balance' => $newBalance,
        'reward' => $reward,
        'rewardIndex' => $rewardIndex,
        'spinsUsed' => $used + 1,
        'spinsRemaining' => max(0, 2 - $used),
        'csrfToken' => chessApiCsrfToken(),
    ]);
} catch (Throwable $error) {
    chessApiHandleThrowable($error);
}
