<?php

namespace App\Message;

final readonly class SendVerificationEmailMessage
{
    public function __construct(
        public int $userId,
    )
    {
    }
}
