<?php

namespace App\Services\Admin;

/** A business rule refused an admin action; the message is shown to the admin as is. */
class AdminActionException extends \RuntimeException
{
}
