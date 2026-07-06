<?php

namespace App\Domain\Enums;

enum MessageRole: string
{
    case User = 'user';
    case Assistant = 'assistant';
}
