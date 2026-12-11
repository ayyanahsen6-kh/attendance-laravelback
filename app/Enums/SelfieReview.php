<?php

namespace App\Enums;

enum SelfieReview: string
{
    case Pending = 'Pending';
    case Approved = 'Approved';
    case Flagged = 'Flagged';
}