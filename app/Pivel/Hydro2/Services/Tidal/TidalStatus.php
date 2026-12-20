<?php

namespace Pivel\Hydro2\Services\Tidal;

enum TidalStatus: string
{
    case Starting = 'starting';
    case Running = 'running';
    case Stopping = 'stopping';
    case Stopped = 'stopped';
}
