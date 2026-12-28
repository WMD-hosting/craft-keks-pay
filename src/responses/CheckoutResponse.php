<?php

namespace wmd\craftkekspay\responses;

use Craft;
use craft\commerce\base\RequestResponseInterface;
use craft\commerce\models\Transaction;
use wmd\craftkekspay\KeksPay;

/**
 * On purchase: a GET redirect to the payment page, or into the KEKS Pay app
 * when no payment page is configured. On completion: processing when the
 * bank callback has already recorded the payment, failed otherwise.
 */
class CheckoutResponse implements RequestResponseInterface
{
    public const STATUS_REDIRECT = 'redirect';
    public const STATUS_SUCCESSFUL = 'successful';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_FAILED = 'failed';

    public function __construct(private Transaction $transaction, private string $status = self::STATUS_REDIRECT, private string $message = '')
    {
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isSuccessful(): bool
    {
        return $this->status === self::STATUS_SUCCESSFUL;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isRedirect(): bool
    {
        return $this->status === self::STATUS_REDIRECT;
    }

    public function getRedirectMethod(): string
    {
        return 'GET';
    }

    public function getRedirectData(): array
    {
        return [];
    }

    public function getRedirectUrl(): string
    {
        return KeksPay::getInstance()->keksService->checkoutUrl($this->transaction);
    }

    public function getTransactionReference(): string
    {
        return (string)$this->transaction->hash;
    }

    public function getCode(): string
    {
        return '';
    }

    public function getData(): array
    {
        return KeksPay::getInstance()->keksService->paymentData($this->transaction);
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function redirect(): void
    {
        Craft::$app->getResponse()->redirect($this->getRedirectUrl())->send();
        Craft::$app->end();
    }
}
