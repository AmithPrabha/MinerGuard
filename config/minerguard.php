<?php

return ['limits' => [
    'pool-update' => (int) env('POOL_UPDATE_LIMIT', 5),
    'miner-create' => (int) env('MINER_CREATE_LIMIT', 10),
    'avatar-upload' => (int) env('AVATAR_UPLOAD_LIMIT', 5),
]];
