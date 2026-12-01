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
}
