<?php

declare(strict_types=1);

// Run by SmtpServerProcess: php smtp-server.php <mode> <transcript> [certificate key]

require dirname(__DIR__, 2) . '/vendor/autoload.php';

exit(KaririCode\Email\Tests\Support\FakeSmtpServer::main($argv));
