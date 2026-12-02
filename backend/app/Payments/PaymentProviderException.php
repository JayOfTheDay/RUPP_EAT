<?php

namespace App\Payments;

use RuntimeException;

/** The payment provider refused or could not be reached. The message is safe to show to customers. */
class PaymentProviderException extends RuntimeException {}
