<?php

declare(strict_types=1);

namespace Rates\Application;

enum Feed: string
{
    case Current = 'current';
    case Recent = '90';
    case History = 'history';
}
