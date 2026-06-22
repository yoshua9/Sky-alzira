<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A deal/unit isn't in the state a transactional endpoint requires (e.g. LockUnit
 * called on a non-draft deal, or on a unit that isn't effectively available).
 * Shared across every endpoint that enforces docs/spec.md's forced step order —
 * not just LockUnit — so each precondition violation renders as a consistent 409.
 */
class TransactionalPreconditionException extends RuntimeException
{
    public function __construct(string $message, private readonly string $errorCode)
    {
        parent::__construct($message);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'errorCode' => $this->errorCode,
        ], 409);
    }
}
