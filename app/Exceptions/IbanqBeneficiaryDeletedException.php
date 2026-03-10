<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when IBANQ returns HTTP 410 "Beneficiary was already deleted".
 * Signals that the beneficiary must be re-created on the bank side.
 */
class IbanqBeneficiaryDeletedException extends RuntimeException {}
