<?php

namespace ArchiPro\Silverstripe\SmartEnum\Tests\Fixtures;

/**
 * Int-backed enum with a zero case, which must stay distinct from "no value".
 */
enum TestLevel: int
{
    case None = 0;
    case Low = 1;
    case High = 3;
}
