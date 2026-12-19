<?php

namespace App\Enums;

/**
 * Which handler reads the upstream's answers.
 */
enum HandlerMode: string
{
    // The handler with the fix. The default.
    case Fixed = 'fixed';

    // The handler behind the incident, kept to reproduce it.
    case Broken = 'broken';
}
