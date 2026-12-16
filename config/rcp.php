<?php

return [
    'cache_ttl' => (int) env('RCP_CACHE_TTL', 120),
    'running_preview_cache_ttl' => (int) env('RCP_RUNNING_PREVIEW_CACHE_TTL', 10),
    'cache_max_entry_bytes' => (int) env('RCP_CACHE_MAX_ENTRY_BYTES', 1500000),
];
