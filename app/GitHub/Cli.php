<?php

namespace App\GitHub;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class Cli
{
    public function credential(): string
    {
        $exe = config('branch.gh') ?: (new ExecutableFinder)->find('gh', null, ['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin']);
        if (! $exe || ! is_executable($exe)) {
            throw new GitHubError('GitHub CLI não encontrado. Instale o gh ou configure GIT_LOCAL_GH_BINARY.', 401);
        }
        // Use only the credential selected in gh, never an inherited automation token.
        $env = [
            'GH_TOKEN' => false, 'GITHUB_TOKEN' => false, 'GH_HOST' => false,
            'GH_ENTERPRISE_TOKEN' => false, 'GITHUB_ENTERPRISE_TOKEN' => false,
            'GH_DEBUG' => false, 'GH_PROMPT_DISABLED' => '1', 'GH_NO_UPDATE_NOTIFIER' => '1',
        ];
        if (config('branch.config_dir')) {
            $env['GH_CONFIG_DIR'] = config('branch.config_dir');
        }
        if (! getenv('HOME') && function_exists('posix_getpwuid')) {
            $env['HOME'] = posix_getpwuid(posix_geteuid())['dir'] ?? '';
        }
        $process = new Process([$exe, 'auth', 'token', '--hostname', 'github.com'], base_path(), $env, null, 8);
        try {
            $process->run();
        } catch (ExceptionInterface) {
            throw new GitHubError('Não foi possível consultar o GitHub CLI local.', 401);
        }
        $value = trim($process->getOutput());
        if (! $process->isSuccessful() || $value === '' || preg_match('/\s/', $value)) {
            throw new GitHubError('O gh não encontrou uma sessão ativa para github.com neste usuário do sistema.', 401);
        }

        return $value;
    }
}
