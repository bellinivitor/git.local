<?php

namespace App\GitHub;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;

final class GitHubError extends RuntimeException implements ShouldntReport
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->getCode(), ['Cache-Control' => 'private, no-store']);
    }
}
