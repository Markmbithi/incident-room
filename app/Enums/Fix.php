<?php

namespace App\Enums;

/** Everything an agent can propose. Anything outside this list is refused. */
enum Fix: string
{
    case RollBackChange = 'roll_back_change';
    case RestoreIndex = 'restore_index';
    case StopBlockingJob = 'stop_blocking_job';
    case ReduceWorkers = 'reduce_workers';
    case RenewCertificate = 'renew_certificate';
    case RestartService = 'restart_service';
    case FreeDiskSpace = 'free_disk_space';
    case AddServers = 'add_servers';
    case ContactProvider = 'contact_provider';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
