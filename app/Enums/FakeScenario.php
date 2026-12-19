<?php

namespace App\Enums;

/**
 * What the fake OnlyFans answers for a username.
 */
enum FakeScenario: string
{
    // HTTP 200, likes at the top level, revision 10.
    case OldFormat = 'old_format';

    // HTTP 200, likes inside a "profile" object, revision 11.
    case NewFormat = 'new_format';

    // HTTP 200, a full answer saved from the real site: 87 fields, likes in "favoritedCount", no revision.
    case RealFormat = 'real_format';

    // HTTP 429, with no Retry-After header.
    case RateLimited = 'rate_limited';

    // HTTP 500, with an empty body.
    case ServerError = 'server_error';

    // No answer before the timeout of the client.
    case Timeout = 'timeout';

    // HTTP 404: the profile does not exist.
    case NotFound = 'not_found';
}
