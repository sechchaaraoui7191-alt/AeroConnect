<?php

namespace App\Enums;

enum UserRole: string
{
    case Voyageur = 'voyageur';
    case Personnel = 'personnel';
    case Administrateur = 'administrateur';
}
