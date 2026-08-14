<?php

use App\Jobs\DeleteUnusedMediaFiles;

Schedule::job(new DeleteUnusedMediaFiles)->daily();
