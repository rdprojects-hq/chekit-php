<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 404: no such object in this organization and mode (a test key never sees live data). */
class NotFoundException extends ApiException
{
}
