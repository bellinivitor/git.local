<?php

namespace App\GitHub;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class GitHub
{
    private readonly string $credential;

    public readonly string $stamp;

    public function __construct(private readonly Cli $cli)
    {
        $this->credential = $cli->credential();
        $this->stamp = hash_hmac('sha256', $this->credential, (string) config('app.key'));
    }

    public function verify(?string $stamp, bool $refresh = false): void
    {
        if (! hash_equals($this->stamp, (string) $stamp) ||
            ($refresh && ! hash_equals($this->credential, $this->cli->credential()))) {
            throw new GitHubError('A sessão do gh mudou. O painel anterior foi descartado.', 409);
        }
    }

    public function client(): PendingRequest
    {
        return Http::baseUrl('https://api.github.com')->withToken($this->credential)
            ->accept('application/vnd.github+json')->withoutRedirecting()->connectTimeout(6)->timeout(20);
    }

    /** @param array<string, mixed> $data
     * @return array<mixed>
     */
    public function call(string $path, string $method = 'GET', array $data = []): array
    {
        try {
            $response = $this->client()->send($method, $path, $data ? [$method === 'GET' ? 'query' : 'json' => $data] : []);
        } catch (ConnectionException) {
            throw new GitHubError('O GitHub não respondeu. Atualize antes de repetir a operação.', 503);
        }

        return $this->decode($response);
    }

    /** @return array<mixed> */
    public function decode(Response $response): array
    {
        if ($response->successful() && ! $response->json('errors')) {
            return $response->json() ?? [];
        }
        if ($response->status() === 401) {
            throw new GitHubError('Sessão inválida. Confira o login do GitHub CLI.', 401);
        }
        if ($response->status() === 429 || $response->header('X-RateLimit-Remaining') === '0') {
            throw new GitHubError('Limite de consultas do GitHub atingido. Aguarde antes de atualizar.', 429);
        }
        throw new GitHubError(match ($response->status()) {
            403 => 'A conta não possui permissão para esta ação. Confira os escopos do gh e o SSO da organização.',
            404 => 'Recurso indisponível para esta conta.',
            405,409,412 => 'O estado mudou ou as regras do repositório impedem esta ação. Atualize o painel.',
            422 => 'O GitHub recusou os dados. Confira nomes, branches, mudanças pendentes e duplicatas.',
            default => 'Não foi possível concluir esta consulta ao GitHub.',
        }, 422);
    }

    /** @return array<mixed> */
    public function viewer(): array
    {
        return $this->call('user');
    }
}
