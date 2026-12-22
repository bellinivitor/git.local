<?php

return [
    'gh' => env('GIT_LOCAL_GH_BINARY', env('BRANCH_GH_BINARY')),
    'config_dir' => env('GIT_LOCAL_GH_CONFIG_DIR', env('BRANCH_GH_CONFIG_DIR')),
];
