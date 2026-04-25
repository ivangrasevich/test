<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a bank reports that a previously synced beneficiary
 * no longer exists on their side and must be re-created.
 *
 * This is a domain-level exception — any provider can throw it.
 * PreparePaymentUseCase catches this and handles the re-creation flow.
 *
 * Provider-specific signals (e.g. IBANQ HTTP 410) must be wrapped
 * into this exception inside the provider layer, not propagated outward.
 */
class BeneficiaryNoLongerExistsException extends RuntimeException {}
