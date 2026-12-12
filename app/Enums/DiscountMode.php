<?php

namespace App\Enums;

enum DiscountMode: string
{
    case None = 'none';
    case Line = 'line';
    case Overall = 'overall';

    public function label(): string
    {
        return match ($this) {
            self::None => __('No Discount'),
            self::Line => __('Individual Product Discount'),
            self::Overall => __('Overall Quotation Discount'),
        };
    }
}
