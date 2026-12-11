<?php

namespace App\Enums;

enum AccessLevel: int
{
    case NONE = 0;
    case VIEW = 1;
    case EDIT = 2;
}
