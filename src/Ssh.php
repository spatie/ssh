<?php

namespace Spatie\Ssh;

use Closure;
use Exception;
use Symfony\Component\Process\Process;

class Ssh
{
    protected ?string $user = null;

    protected string $host;

    protected array $extraOptions = [];

    protected bool $addBash;

    protected bool $onWindows;

    protected Closure $processConfigurationClosure;

    protected Closure $onOutput;

    private int $timeout = 0;

    protected ?string $password = null;

    public function __construct(?string $user, string $host, ?int $port = null, ?string $password = null)
    {
        $this->user = $user;

        $this->host = $host;

        if ($port !== null) {
            $this->usePort($port);
        }

        $this->password = $password;

        $this->addBash = true;

        $this->onWindows = false;

        $this->processConfigurationClosure = fn (Process $process) => null;

        $this->onOutput = fn ($type, $line) => null;
    }

    public static function create(...$args): self
    {
        return new static(...$args);
    }

    public function usePrivateKey(string $pathToPrivateKey): self
    {
        $this->extraOptions['private_key'] = '-i ' . $pathToPrivateKey;

        return $this;
    }

    public function useJumpHost(string $jumpHost): self
    {
        $this->extraOptions['jump_host'] = '-J ' . $jumpHost;

        return $this;
    }

    public function usePort(int $port): self
    {
        if ($port < 0) {
            throw new Exception('Port must be a positive integer.');
        }
        $this->extraOptions['port'] = '-p ' . $port;

        return $this;
    }

    public function usePassword(?string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function useMultiplexing(string $controlPath, string $controlPersist = '10m'): self
    {
        $this->extraOptions['control_master'] = '-o ControlMaster=auto -o ControlPath=' . $controlPath . ' -o ControlPersist=' . $controlPersist;

        return $this;
    }

    public function configureProcess(Closure $processConfigurationClosure): self
    {
        $this->processConfigurationClosure = $processConfigurationClosure;

        return $this;
    }

    public function onOutput(Closure $onOutput): self
    {
        $this->onOutput = $onOutput;

        return $this;
    }

    public function enableStrictHostKeyChecking(): self
    {
        unset($this->extraOptions['enable_strict_check']);

        return $this;
    }

    public function setTimeout(int $timeout): self
    {
        $this->timeout = $timeout;

        return $this;
    }

    public function disableStrictHostKeyChecking(): self
    {
        $this->extraOptions['enable_strict_check'] = '-o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null';

        return $this;
    }

    public function enableQuietMode(): self
    {
        $this->extraOptions['quiet'] = '-q';

        return $this;
    }

    public function disableQuietMode(): self
    {
        unset($this->extraOptions['quiet']);

        return $this;
    }

    public function disablePasswordAuthentication(): self
    {
        $this->extraOptions['password_authentication'] = '-o PasswordAuthentication=no';

        return $this;
    }

    public function enablePasswordAuthentication(): self
    {
        unset($this->extraOptions['password_authentication']);

        return $this;
    }

    public function addExtraOption(string $option): self
    {
        $this->extraOptions[] = $option;

        return $this;
    }

    public function removeBash(): self
    {
        $this->addBash = false;

        return $this;
    }

    public function onWindows(): self
    {
        $this->onWindows = true;

        return $this;
    }

    protected function getPasswordCommand(): string
    {
        if ($this->password !== null) {
            return "sshpass -p {$this->quoteForLocalShell($this->password)} ";
        }

        return '';
    }

    /**
     * @param string|array $command
     *
     * @return string
     */
    public function getExecuteCommand($command): string
    {
        $commands = $this->wrapArray($command);

        if ($this->onWindows) {
            return $this->getWindowsExecuteCommand($commands);
        }

        return $this->getBashExecuteCommand($commands);
    }

    /**
     * @param array<int, string> $commands
     */
    protected function getBashExecuteCommand(array $commands): string
    {
        $commandString = implode(PHP_EOL, $commands);

        if ($this->isLocalHost()) {
            return $commandString;
        }

        $passwordCommand = $this->getPasswordCommand();
        $extraOptions = implode(' ', $this->getExtraOptions());
        $target = $this->getTargetForSsh();
        $bash = $this->addBash ? "'bash -se'" : '';
        $delimiter = $this->getHeredocDelimiter($commandString);

        return "{$passwordCommand}ssh {$extraOptions} {$target} {$bash} << \\{$delimiter}".PHP_EOL
            .$commandString.PHP_EOL
            .$delimiter;
    }

    protected function getHeredocDelimiter(string $commandString): string
    {
        $delimiter = 'EOF-SPATIE-SSH';

        while (strpos($commandString, $delimiter) !== false) {
            $delimiter = 'EOF-SPATIE-SSH-' . bin2hex(random_bytes(8));
        }

        return $delimiter;
    }

    /**
     * On Windows the remote shell is cmd.exe, which cannot read commands from stdin the way
     * `bash -se` does. Passing the commands as an ssh argument runs them through `cmd.exe /c`,
     * which returns the real exit code instead of always reporting success.
     *
     * @param array<int, string> $commands
     */
    protected function getWindowsExecuteCommand(array $commands): string
    {
        $commandString = implode(' && ', $commands);

        if ($this->isLocalHost()) {
            return $commandString;
        }

        $passwordCommand = $this->getPasswordCommand();
        $extraOptions = implode(' ', $this->getExtraOptions());
        $target = $this->getTargetForSsh();

        return "{$passwordCommand}ssh {$extraOptions} {$target} {$this->quoteWindowsCommand($commandString)}";
    }

    /**
     * Inside double quotes, a POSIX shell only changes a command containing `$`, a backtick, a
     * double quote, or a backslash followed by another backslash, a newline or the closing quote.
     */
    protected function quoteWindowsCommand(string $commandString): string
    {
        if (preg_match('/[$`"]|\\\\(?:[\\\\\n]|\z)/', $commandString)) {
            return $this->quoteForLocalShell($commandString);
        }

        return "\"{$commandString}\"";
    }

    protected function isLocalHost(): bool
    {
        return in_array($this->host, ['local', 'localhost', '127.0.0.1']);
    }

    /**
     * @param string|array $command
     *
     * @return \Symfony\Component\Process\Process
     **/
    public function execute($command): Process
    {
        $sshCommand = $this->getExecuteCommand($command);

        return $this->run($sshCommand);
    }

    /**
     * @param string|array $command
     *
     * @return \Symfony\Component\Process\Process
     */
    public function executeAsync($command): Process
    {
        $sshCommand = $this->getExecuteCommand($command);

        return $this->run($sshCommand, 'start');
    }

    public function getDownloadCommand(string $sourcePath, string $destinationPath): string
    {
        $passwordCommand = $this->getPasswordCommand();

        return "{$passwordCommand}scp {$this->getExtraScpOptions()} {$this->getTargetForScp()}:$sourcePath $destinationPath";
    }

    public function download(string $sourcePath, string $destinationPath): Process
    {
        $downloadCommand = $this->getDownloadCommand($sourcePath, $destinationPath);

        return $this->run($downloadCommand);
    }

    public function getUploadCommand(string $sourcePath, string $destinationPath): string
    {
        $passwordCommand = $this->getPasswordCommand();

        return "{$passwordCommand}scp {$this->getExtraScpOptions()} $sourcePath {$this->getTargetForScp()}:$destinationPath";
    }

    public function upload(string $sourcePath, string $destinationPath): Process
    {
        $uploadCommand = $this->getUploadCommand($sourcePath, $destinationPath);

        return $this->run($uploadCommand);
    }

    protected function getExtraScpOptions(): string
    {
        $extraOptions = $this->extraOptions;

        if (isset($extraOptions['port'])) {
            $extraOptions['port'] = str_replace('-p', '-P', $extraOptions['port']);
        }

        $extraOptions[] = '-r';

        return implode(' ', array_values($extraOptions));
    }

    protected function getExtraOptions(): array
    {
        return array_values($this->extraOptions);
    }

    protected function wrapArray($arrayOrString): array
    {
        return (array) $arrayOrString;
    }

    protected function run(string $command, string $method = 'run'): Process
    {
        $process = $this->createProcess($command);

        $process->setTimeout($this->timeout);

        ($this->processConfigurationClosure)($process);

        $process->{$method}($this->onOutput);

        return $process;
    }

    /**
     * Symfony replaces `"${:NAME}"` placeholders anywhere in a shell command line, but leaves the
     * arguments of an array command alone.
     */
    protected function createProcess(string $command): Process
    {
        if (DIRECTORY_SEPARATOR === '\\' || strpos($command, '"${:') === false) {
            return Process::fromShellCommandline($command);
        }

        return new Process(['/bin/sh', '-c', $command]);
    }

    protected function getTargetForScp(): string
    {
        $host = $this->quoteTargetPart($this->host);

        if (filter_var($this->host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $host = "[{$host}]";
        }

        return $this->addUserToHost($host);
    }

    protected function getTargetForSsh(): string
    {
        return $this->addUserToHost($this->quoteTargetPart($this->host));
    }

    protected function addUserToHost(string $host): string
    {
        if ($this->user === null) {
            return $host;
        }

        return "{$this->quoteTargetPart($this->user)}@{$host}";
    }

    protected function quoteTargetPart(string $value): string
    {
        if (strpos($value, '-') === 0) {
            throw new Exception('The user and host may not start with a dash.');
        }

        if (preg_match('#^[A-Za-z0-9_.:/@%+=,-]+$#D', $value)) {
            return $value;
        }

        return $this->quoteForLocalShell($value);
    }

    /**
     * When PHP runs on Windows, the local shell is cmd.exe, which only knows double quotes.
     */
    protected function quoteForLocalShell(string $value): string
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            return "\"{$value}\"";
        }

        return "'" . str_replace("'", "'\\''", $value) . "'";
    }
}
