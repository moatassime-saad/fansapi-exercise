<?php

namespace App\Enums;

/**
 * How one attempt to refresh a profile ended.
 */
enum RefreshOutcome: string
{
    // Valid data was saved.
    case Success = 'success';

    // The revision of the answer is missing, invalid or older than the stored one: ignored.
    case Stale = 'stale';

    // HTTP 429.
    case RateLimited = 'rate_limited';

    // No answer in time.
    case Timeout = 'timeout';

    // HTTP 5xx.
    case ServerError = 'server_error';

    // An answer came, but its data is missing or malformed.
    case InvalidResponse = 'invalid_response';

    // It will never work, for example the profile does not exist.
    case PermanentFailure = 'permanent_failure';
}
