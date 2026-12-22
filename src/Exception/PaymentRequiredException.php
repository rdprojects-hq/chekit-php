<?php

declare(strict_types=1);

namespace Chekit\Exception;

/** 402: the plan or an add-on does not include this (plan_upgrade_required, addon_required). */
class PaymentRequiredException extends ApiException
{
}
