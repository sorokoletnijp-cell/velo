#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/public"
php -S 127.0.0.1:8000 router.php
