<?php

namespace App\Enums;

enum ControlType: string
{
    case TEXTBOX = 'textbox';
    case TEXTAREA = 'textarea';
    case NUMBER = 'number';
    case DATE = 'date';
    case DATETIME = 'datetime';
    case DROPDOWN = 'dropdown';
    case RADIO = 'radio';
    case CHECKBOX = 'checkbox';

    public function label(): string
    {
        return match ($this) {
            self::TEXTBOX => __('Textbox'),
            self::TEXTAREA => __('Textarea'),
            self::NUMBER => __('Number'),
            self::DATE => __('Date'),
            self::DATETIME => __('Datetime'),
            self::DROPDOWN => __('Dropdown'),
            self::RADIO => __('Radio buttons'),
            self::CHECKBOX => __('Checkbox'),
        };
    }
}
