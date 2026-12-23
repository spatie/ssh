<?php

use function Spatie\Snapshots\assertMatchesSnapshot;
use Spatie\Ssh\Ssh;

use Symfony\Component\Process\Process;

uses(PHPUnit\Framework\TestCase::class);

beforeEach(function () {
    $this->ssh = (new Ssh('user', 'example.com'));
});

it('can run a single command', function () {
    $command = $this->ssh->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can run multiple commands', function () {
    $command = $this->ssh->getExecuteCommand(['whoami', 'cd /var/log']);

    assertMatchesSnapshot($command);
});

it('can use a specific private key', function () {
    $command = $this->ssh->usePrivateKey('/home/user/.ssh/id_rsa')->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can set the port via the constructor', function () {
    $command = (new Ssh('user', 'example.com', 123))->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can set the port via the dedicated function', function () {
    $command = (new Ssh('user', 'example.com'))->usePort(123)->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can set the multiplex path via the dedicated function', function () {
    $command = (new Ssh('user', 'example.com'))->useMultiplexing('/home/test/control_masters/%C', '15m')->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can instantiate via the create method')
    ->expect(Ssh::create('user', 'example.com'))
    ->toBeInstanceOf(Ssh::class);

it('can enable strict host checking', function () {
    $command = (new Ssh('user', 'example.com'))->enableStrictHostKeyChecking()->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can enable quiet mode', function () {
    $command = (new Ssh('user', 'example.com'))->enableQuietMode()->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can disable password authentication', function () {
    $command = (new Ssh('user', 'example.com'))->disablePasswordAuthentication()->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('it can enable password authentication', function () {
    $command = (new Ssh('user', 'example.com'))->enablePasswordAuthentication()->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

test('zero is a valid port number', function () {
    $command = (new Ssh('user', 'example.com'))->usePort(0)->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('throws an exception if a port is negative', function () {
    (new Ssh('user', 'example.com'))->usePort(-45)->getExecuteCommand('whoami');
})->throws(Exception::class, 'Port must be a positive integer.');

it('can download a file', function () {
    $command = $this->ssh->getDownloadCommand('spatie.be/current/.env', '.env');

    assertMatchesSnapshot($command);
});

it('can upload a file', function () {
    $command = $this->ssh->getUploadCommand('.env', 'spatie.be/current/.env');

    assertMatchesSnapshot($command);
});

it('can run a command locally', function () {
    $local = new Ssh('user', '127.0.0.1');
    $command = $local->execute('whoami');

    expect(get_current_user())->toEqual(trim($command->getOutput()));
});

it('can configure the used process', function () {
    $command = $this->ssh->configureProcess(function (Process $process) {
        $process->setTimeout(0);
    })->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can handle ipv4 addresses on execute', function () {
    $local = new Ssh('user', '127.0.0.2');
    $command = $local->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can handle ipv4 addresses on upload', function () {
    $local = new Ssh('user', '127.0.0.2');
    $command = $local->getUploadCommand('.env', 'spatie.be/current/.env');

    assertMatchesSnapshot($command);
});

it('can handle ipv6 addresses on execute', function () {
    $local = new Ssh('user', '::1');
    $command = $local->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can handle ipv6 addresses on upload', function () {
    $local = new Ssh('user', '::1');
    $command = $local->getUploadCommand('.env', 'spatie.be/current/.env');

    assertMatchesSnapshot($command);
});

it('can handle ipv6 addresses with a zone id', function (?string $user, string $host, string $target) {
    $ssh = new Ssh($user, $host);

    expect($ssh->getUploadCommand('.env', 'current/.env'))->toBe("scp -r .env {$target}:current/.env");
    expect($ssh->getDownloadCommand('current/.env', '.env'))->toBe("scp -r {$target}:current/.env .env");
})->with([
    'interface name' => ['user', 'fe80::1%eth0', 'user@[fe80::1%eth0]'],
    'numeric zone' => ['user', 'fe80::1%3', 'user@[fe80::1%3]'],
    'quoted user and zone' => ['some user', 'fe80::1%a b', "'some user'@['fe80::1%a b']"],
    'apostrophe in zone' => ['user', "fe80::1%a'b", "user@['fe80::1%a'\\''b']"],
    'without user' => [null, 'fe80::1%eth0', '[fe80::1%eth0]'],
    'quoted zone without user' => [null, 'fe80::1%a b', "['fe80::1%a b']"],
]);

it('can remove bash command', function () {
    $command = $this->ssh->removeBash()->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can run a single command on windows', function () {
    $command = $this->ssh->onWindows()->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can run multiple commands on windows', function () {
    $command = $this->ssh->onWindows()->getExecuteCommand(['whoami', 'cd C:\\Windows']);

    assertMatchesSnapshot($command);
});

it('does not alter ssh command when setting timeout', function () {
    $command = $this->ssh->setTimeout(10)->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('does not alter scp command when setting timeout', function () {
    $command = $this->ssh->setTimeout(10)->getUploadCommand('.env', 'spatie.be/current/.env');

    assertMatchesSnapshot($command);
});

it('can login without user', function () {
    $ssh = new Ssh(null, 'example.com');
    $command = $ssh->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can login with a password', function () {
    $ssh = new Ssh('user', 'example.com', 22, 'password');
    $command = $ssh->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('can login with a password failed', function () {
    $ssh = new Ssh('user', 'example.com', 22, 'wrong_password');
    $command = $ssh->getExecuteCommand('whoami');

    assertMatchesSnapshot($command);
});

it('passes the password unchanged to sshpass', function (string $password) {
    $locale = setlocale(LC_CTYPE, 0);
    setlocale(LC_CTYPE, 'C');

    try {
        $ssh = new Ssh('user', 'example.com', 22, $password);
        $commands = [
            $ssh->getExecuteCommand('whoami'),
            $ssh->getExecuteCommand('whoami'),
            $ssh->usePassword($password)->getUploadCommand('source', 'destination'),
            $ssh->getDownloadCommand('source', 'destination'),
            $ssh->onWindows()->getExecuteCommand('whoami'),
        ];

        foreach ($commands as $command) {
            $process = Process::fromShellCommandline('sshpass() { printf "%s" "$2"; }'.PHP_EOL.$command);
            $process->run();

            expect($process->isSuccessful())->toBeTrue();
            expect($process->getErrorOutput())->toBe('');
            expect($process->getOutput())->toBe($password);
        }
    } finally {
        setlocale(LC_CTYPE, $locale);
    }
})->with([
    'plain' => 'password',
    'empty' => '',
    'spaces and tabs' => " leading\tand trailing ",
    'quotes and backslashes' => "it's a \\\"secret\\\"\\",
    'shell expansion' => '$HOME $(printf injected) `printf injected` ; & | < > * ? !',
    'quote injection' => "'; printf injected; #",
    'option-like' => '-n',
    'non-ASCII' => 'pässwörd-秘密',
]);

it('passes a command containing the heredoc delimiter unchanged', function () {
    $commands = ['echo first', 'EOF-SPATIE-SSH', 'echo last'];

    $process = Process::fromShellCommandline('ssh() { cat; }'.PHP_EOL.$this->ssh->getExecuteCommand($commands));
    $process->run();

    expect($process->getErrorOutput())->toBe('');
    expect($process->getOutput())->toBe(implode(PHP_EOL, $commands).PHP_EOL);
});

it('passes a windows command unchanged to ssh', function (string $command) {
    $process = Process::fromShellCommandline('ssh() { printf "%s|" "$@"; }'.PHP_EOL.$this->ssh->onWindows()->getExecuteCommand($command));
    $process->run();

    expect($process->getErrorOutput())->toBe('');
    expect($process->getOutput())->toBe("user@example.com|{$command}|");
})->with([
    'double quotes' => 'dir "C:\Program Files"',
    'single quotes' => "echo it's",
    'single backslashes' => 'dir C:\Windows\System32',
    'double backslash' => 'dir \\\\server\share',
    'trailing backslash' => 'dir C:\\',
    'backslash before a newline' => "dir C:\\\ncd",
    'dollar signs and backticks' => 'echo $HOME `hostname`',
]);

it('passes an unusual user and host unchanged', function (string $user, string $host) {
    $commands = [
        (new Ssh($user, $host))->getExecuteCommand('whoami'),
        (new Ssh($user, $host))->onWindows()->getExecuteCommand('whoami'),
        (new Ssh($user, $host))->getDownloadCommand('source', 'destination'),
        (new Ssh($user, $host))->getUploadCommand('source', 'destination'),
    ];

    $expectedOutputs = [
        "{$user}@{$host}|bash -se|",
        "{$user}@{$host}|whoami|",
        "-r|{$user}@{$host}:source|destination|",
        "-r|source|{$user}@{$host}:destination|",
    ];

    foreach ($commands as $index => $command) {
        $process = Process::fromShellCommandline('ssh() { printf "%s|" "$@"; }; scp() { ssh "$@"; }'.PHP_EOL.$command);
        $process->run();

        expect($process->getErrorOutput())->toBe('');
        expect($process->getOutput())->toBe($expectedOutputs[$index]);
    }
})->with([
    'windows domain user' => ['DOMAIN\user', 'example.com'],
    'spaces' => ['some user', 'example host'],
    'quotes' => ["o'brien", 'exa"mple'],
    'special characters' => ['$user', 'example(1).com'],
    'trailing newline' => ['user', "example.com\n"],
]);

it('does not quote a regular user and host', function (string $user, string $host) {
    expect((new Ssh($user, $host))->getExecuteCommand('whoami'))->toStartWith("ssh  {$user}@{$host} 'bash -se' <<");
})->with([
    'punctuation' => ['first.last_name-1+tag', 'my-host_1.example.com'],
    'email address' => ['user@domain.com', 'example.com'],
    'ipv6 zone id' => ['user', 'fe80::1%eth0'],
]);

it('rejects a user or host starting with a dash', function (?string $user, string $host) {
    $ssh = new Ssh($user, $host);

    expect(fn () => $ssh->getExecuteCommand('whoami'))->toThrow(Exception::class, 'may not start with a dash');
    expect(fn () => $ssh->getUploadCommand('source', 'destination'))->toThrow(Exception::class, 'may not start with a dash');
    expect(fn () => $ssh->getDownloadCommand('source', 'destination'))->toThrow(Exception::class, 'may not start with a dash');
    expect(fn () => $ssh->onWindows()->getExecuteCommand('whoami'))->toThrow(Exception::class, 'may not start with a dash');
})->with([
    'host without user' => [null, '-v'],
    'host with user' => ['user', '-v'],
    'user' => ['-v', 'example.com'],
]);

it('does not replace symfony placeholders in a command', function (array $environment) {
    $process = (new Ssh('user', '127.0.0.1'))
        ->configureProcess(fn (Process $process) => $process->setEnv($environment))
        ->execute("printf '%s' '\"\${:NAME}\"'");

    expect($process->getErrorOutput())->toBe('');
    expect($process->getOutput())->toBe('"${:NAME}"');
})->with([
    'missing variable' => [[]],
    'existing variable' => [['NAME' => 'value']],
]);
