<?php

declare(strict_types=1);

namespace App\Domain\Shared;

use RuntimeException;

/**
 * Base class for every rule violation raised by the domain.
 *
 * The Presentation layer maps these exceptions to HTTP responses, so the domain
 * never needs to know about HTTP.
 */
abstract class DomainException extends RuntimeException {}
