<?php

namespace Pivel\Hydro2Email\Services\Email;

use Pivel\Hydro2Email\Models\Email\EmailMessage;
use Pivel\Hydro2Email\Models\Email\OutboundEmailProfile;

interface IOutboundEmailProvider
{
    public function __construct(OutboundEmailProfile $profile);
    
    public function SendEmail(EmailMessage $message, bool $throwExceptions=false) : bool;
}