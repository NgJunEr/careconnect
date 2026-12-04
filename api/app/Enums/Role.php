<?php

namespace App\Enums;

enum Role: string
{
    case Receptionist = 'receptionist';
    case Clinician = 'clinician';
    case Administrator = 'administrator';
}