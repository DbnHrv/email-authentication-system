<?php
// Core helper file for Google OAuth. This file previously attempted to
// read client parameters from `$_GET` (and used incorrect keys with a
// leading dollar-sign). That produced confusing behavior.
//
// Keep this file minimal and correctly reference project files if
// included. The real OAuth callback is handled by `/oauthcallback.php`.

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/user.php';

// No further action here — the configured callback endpoint is
// `GOOGLE_OAUTH_REDIRECT_URI` (handled by oauthcallback.php).
return;
?>