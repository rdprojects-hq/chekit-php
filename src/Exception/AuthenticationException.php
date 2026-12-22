<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 401: no API key, or an invalid, revoked or expired one. */
class AuthenticationException extends ApiException
{
}
