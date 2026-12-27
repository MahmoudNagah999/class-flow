<?php

namespace App\Enums;

enum MaterialType: string
{
    case File = 'file';
    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::File => __('app.enums.material_type.file'),
            self::Link => __('app.enums.material_type.link'),
        };
    }
}
