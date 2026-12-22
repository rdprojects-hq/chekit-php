<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 403: the API key lacks the scope this call needs (see getProblem()['required_scope']). */
class PermissionException extends ApiException
{
}
