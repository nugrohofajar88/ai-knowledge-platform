<?php

namespace App\Domain\Enums;

enum WorkspaceRole: string
{
    case Owner = 'owner';
    case Member = 'member';
}
