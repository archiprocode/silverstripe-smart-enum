<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

/**
 * Visibility enum whose cases are the only values a reader is allowed to treat as non-public.
 */
enum TestPublication: string
{
    case Draft = 'draft';
    case Private = 'private';
}
