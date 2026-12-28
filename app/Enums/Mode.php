<?php

namespace App\Enums;

enum Mode: string
{
    /** A lead that delegates to four specialists. */
    case Team = 'team';

    /** One agent with every tool. The baseline the team is measured against. */
    case Solo = 'solo';
}
