<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

enum TidalStatus: string
{
    case Starting = 'starting';
    case Running = 'running';
    case Stopping = 'stopping';
    case Stopped = 'stopped';
}
