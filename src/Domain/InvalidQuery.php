<?php

declare(strict_types=1);

namespace Rates\Domain;

/** The message is safe to show to the caller. */
final class InvalidQuery extends \InvalidArgumentException
{
}
