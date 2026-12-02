<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Refunded = 'refunded';
    case RefundPending = 'refund_pending'; // paid online, order cancelled: admin must refund in the provider portal
    case Cancelled = 'cancelled';
}
