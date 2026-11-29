<?php

namespace App\Enums;

enum RoleColor: string
{
    case Gray = 'gray';
    case Red = 'red';
    case Blue = 'blue';
    case Green = 'green';
    case Amber = 'amber';
    case Indigo = 'indigo';

    public function label(): string
    {
        return match($this) {
            self::Gray => traduct('fields.color_gray'),
            self::Red => traduct('fields.color_red'),
            self::Blue => traduct('fields.color_blue'),
            self::Green => traduct('fields.color_green'),
            self::Amber => traduct('fields.color_amber'),
            self::Indigo => traduct('fields.color_indigo'),
        };
    }
}