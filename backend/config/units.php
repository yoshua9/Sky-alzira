<?php

return [
    /*
     * How long a LockUnit lock holds before it's lazily treated as expired
     * (docs/spec.md — lazy TTL resolution, no scheduled job).
     */
    'lock_ttl_minutes' => (int) env('UNIT_LOCK_TTL_MINUTES', 15),
];
