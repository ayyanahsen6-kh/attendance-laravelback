<?php

namespace App\Enums;

enum Role: string
{
    case Employee = 'employee';
    case Admin = 'admin';
}