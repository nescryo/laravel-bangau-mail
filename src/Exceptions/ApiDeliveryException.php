<?php

namespace Bangau\LaravelMail\Exceptions;

use Symfony\Component\Mailer\Exception\TransportException;

final class ApiDeliveryException extends TransportException
{
}
