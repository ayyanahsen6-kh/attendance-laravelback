<?php

namespace App\Enums;

enum AttendanceAction: string
{
    case SignIn = 'SIGN_IN';
    case SignOut = 'SIGN_OUT';
    case BreakStart = 'BREAK_START';
    case BreakEnd = 'BREAK_END';
}