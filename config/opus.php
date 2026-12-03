<?php

return [
    // Explicitly opt in only on the isolated demonstration installation.
    // Normal academic/local installations retain their existing behaviour.
    'demo_read_only' => env('OPUS_DEMO_READ_ONLY', false),
];
