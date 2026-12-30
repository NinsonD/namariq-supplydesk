<?php

namespace App\Enums;

enum RequestStatus: string
{
    case DRAFT = 'DRAFT';
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case PARTIALLY_APPROVED = 'PARTIALLY_APPROVED';
    case PREPARING = 'PREPARING';
    case PARTIALLY_DISPATCHED = 'PARTIALLY_DISPATCHED';
    case DISPATCHED = 'DISPATCHED';
    case DELIVERY_ISSUE = 'DELIVERY_ISSUE';
    case COMPLETED = 'COMPLETED';
    case REJECTED = 'REJECTED';
    case CANCELLED = 'CANCELLED';

    public const PRIORITIES = ['NORMAL', 'HIGH', 'URGENT'];
}
