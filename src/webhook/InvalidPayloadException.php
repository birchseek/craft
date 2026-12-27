<?php

namespace birchseek\craft\webhook;

use DomainException;

/**
 * The body is signed but is not an article. The message is safe to send back.
 */
final class InvalidPayloadException extends DomainException
{
}
