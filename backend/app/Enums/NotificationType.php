<?php

namespace App\Enums;

enum NotificationType: int
{
    case TaskDueToday = 1;
    case TaskOverdue = 2;
    case InquiryAssigned = 3;
    case LowStock = 4;
    case InvoiceOverdue = 5;
}
