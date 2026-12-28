<?php

namespace wmd\craftkekspay\helpers;

use Closure;
use craft\commerce\records\Transaction as TransactionRecord;
use yii\mutex\Mutex;

/**
 * The guards every write of a payment result goes through: one request per
 * order at a time, and no second success for an order this gateway already
 * settled. Craft-free, so the rules are unit tested without an install.
 */
final class Settlement
{
    /** Seconds a second request waits for the first one to finish. */
    public const LOCK_TIMEOUT = 15;

    /**
     * Runs $fn holding the order's settle lock. Returns null when another
     * request still holds it after the timeout; $fn has not run then.
     *
     * @template T
     * @param Closure(): T $fn
     * @return T|null
     */
    public static function withLock(Mutex $mutex, int $orderId, Closure $fn, int $timeout = self::LOCK_TIMEOUT): mixed
    {
        $lock = 'keks-pay-settle-' . $orderId;
        if (!$mutex->acquire($lock, $timeout)) {
            return null;
        }
        try {
            return $fn();
        } finally {
            $mutex->release($lock);
        }
    }

    /**
     * Whether a successful purchase from one of these gateways is already
     * recorded on the order. Pass freshly read transactions, not the order's
     * cached ones.
     *
     * @param iterable<object> $transactions objects with type, status and gatewayId
     * @param int[] $gatewayIds
     */
    public static function isSettled(iterable $transactions, array $gatewayIds): bool
    {
        foreach ($transactions as $transaction) {
            if (
                $transaction->status === TransactionRecord::STATUS_SUCCESS
                && in_array($transaction->type, [TransactionRecord::TYPE_PURCHASE, TransactionRecord::TYPE_CAPTURE], true)
                && in_array((int)$transaction->gatewayId, $gatewayIds, true)
            ) {
                return true;
            }
        }

        return false;
    }
}
