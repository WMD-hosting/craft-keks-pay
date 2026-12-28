<?php
declare(strict_types=1);

namespace wmd\craftkekspay\tests\unit\helpers;

use craft\commerce\records\Transaction as TransactionRecord;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use wmd\craftkekspay\helpers\Settlement;
use wmd\craftkekspay\tests\Support\MemoryMutex;

final class SettlementTest extends TestCase
{
    private const GATEWAY = 3;

    protected function setUp(): void
    {
        MemoryMutex::reset();
    }

    public function testRunsTheCallbackAndReleasesTheLock(): void
    {
        $mutex = new MemoryMutex();

        self::assertSame('done', Settlement::withLock($mutex, 42, fn() => 'done', 0));
        self::assertSame('again', Settlement::withLock($mutex, 42, fn() => 'again', 0));
    }

    public function testASecondRequestDoesNotRunWhileTheFirstHoldsTheLock(): void
    {
        $first = new MemoryMutex();
        $second = new MemoryMutex();
        $ran = false;

        $result = Settlement::withLock($first, 42, fn() => Settlement::withLock($second, 42, function() use (&$ran) {
            $ran = true;
            return 'second';
        }, 0), 0);

        self::assertNull($result);
        self::assertFalse($ran);
    }

    public function testOtherOrdersAreNotBlocked(): void
    {
        $first = new MemoryMutex();
        $second = new MemoryMutex();

        $result = Settlement::withLock($first, 42, fn() => Settlement::withLock($second, 43, fn() => 'other order', 0), 0);

        self::assertSame('other order', $result);
    }

    public function testTheLockIsReleasedWhenTheCallbackThrows(): void
    {
        $mutex = new MemoryMutex();

        try {
            Settlement::withLock($mutex, 42, fn() => throw new RuntimeException('gateway down'), 0);
            self::fail('The exception should propagate.');
        } catch (RuntimeException) {
        }

        self::assertSame('free', Settlement::withLock(new MemoryMutex(), 42, fn() => 'free', 0));
    }

    public function testASuccessfulPurchaseFromThisGatewaySettlesTheOrder(): void
    {
        self::assertTrue(Settlement::isSettled([
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_REDIRECT),
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_SUCCESS),
        ], [self::GATEWAY]));
    }

    public function testGatewayIdsFromTheDatabaseMayBeStrings(): void
    {
        self::assertTrue(Settlement::isSettled([
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_SUCCESS, '3'),
        ], [self::GATEWAY]));
    }

    public function testNothingElseSettlesTheOrder(): void
    {
        self::assertFalse(Settlement::isSettled([], [self::GATEWAY]));
        self::assertFalse(Settlement::isSettled([
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_REDIRECT),
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_FAILED),
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_PROCESSING),
            $this->transaction(TransactionRecord::TYPE_REFUND, TransactionRecord::STATUS_SUCCESS),
            $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_SUCCESS, 7),
        ], [self::GATEWAY]));
    }

    /**
     * The shape every write path follows: lock, re-read, skip when settled,
     * record. Delivering the same success twice records it once.
     */
    public function testARepeatedSuccessIsRecordedOnce(): void
    {
        $transactions = [$this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_REDIRECT)];
        $deliver = function() use (&$transactions): bool {
            return (bool)Settlement::withLock(new MemoryMutex(), 42, function() use (&$transactions): bool {
                if (Settlement::isSettled($transactions, [self::GATEWAY])) {
                    return false;
                }
                $transactions[] = $this->transaction(TransactionRecord::TYPE_PURCHASE, TransactionRecord::STATUS_SUCCESS);
                return true;
            }, 0);
        };

        self::assertTrue($deliver());
        self::assertFalse($deliver());

        $successes = array_filter($transactions, fn(object $t) => $t->status === TransactionRecord::STATUS_SUCCESS);
        self::assertCount(1, $successes);
    }

    private function transaction(string $type, string $status, int|string $gatewayId = self::GATEWAY): object
    {
        return (object)['type' => $type, 'status' => $status, 'gatewayId' => $gatewayId];
    }
}
