<?php

namespace App\Cycle;

enum DayKind: string
{
    case Period = 'period';
    case Predicted = 'predicted';
    case Fertile = 'fertile';
    case Plain = 'plain';
}
