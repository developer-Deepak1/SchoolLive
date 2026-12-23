<?php
namespace SchoolLive\Modules\Schools\Services;

final class SchoolLookupException extends \RuntimeException {
    public const FORBIDDEN = 403;
    public const NOT_FOUND = 404;
}
