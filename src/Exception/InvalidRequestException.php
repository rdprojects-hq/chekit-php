<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 400, 415 or 422: the request itself is wrong; getErrors() lists the fields. Do not retry it unchanged. */
class InvalidRequestException extends ApiException
{
}
