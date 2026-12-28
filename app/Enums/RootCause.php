<?php

namespace App\Enums;

enum RootCause: string
{
    case MissingConfig = 'missing_config';
    case MissingIndex = 'missing_index';
    case LockContention = 'lock_contention';
    case ConnectionExhaustion = 'connection_exhaustion';
    case ExpiredCertificate = 'expired_certificate';
    case CodeBug = 'code_bug';
    case MemoryLeak = 'memory_leak';
    case DiskFull = 'disk_full';
    case TrafficSpike = 'traffic_spike';
    case ProviderOutage = 'provider_outage';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
