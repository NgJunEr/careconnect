<?php

namespace App\Enums;

enum VitalType: string
{
    case BloodPressure = 'blood_pressure';
    case HeartRate = 'heart_rate';
    case BodyWeight = 'body_weight';

    public function label(): string
    {
        return match ($this) {
            self::BloodPressure => 'Blood pressure',
            self::HeartRate => 'Heart rate',
            self::BodyWeight => 'Body weight',
        };
    }

    public function loinc(): string
    {
        return match ($this) {
            self::BloodPressure => '85354-9',
            self::HeartRate => '8867-4',
            self::BodyWeight => '29463-7',
        };
    }

    /** UCUM unit code. */
    public function unit(): string
    {
        return match ($this) {
            self::BloodPressure => 'mm[Hg]',
            self::HeartRate => '/min',
            self::BodyWeight => 'kg',
        };
    }
}