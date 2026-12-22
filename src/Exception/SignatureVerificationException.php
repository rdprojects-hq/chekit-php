<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** A webhook's X-Chekit-Signature is missing, malformed, too old, or does not match. Answer 400. */
class SignatureVerificationException extends ChekitException
{
}
