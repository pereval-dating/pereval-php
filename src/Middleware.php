<?php
declare(strict_types=1);

namespace Pereval;

interface Middleware
{
    /** Wrap the next transport once, when constructing the client. */
    public function wrap(Transport $next): Transport;
}
