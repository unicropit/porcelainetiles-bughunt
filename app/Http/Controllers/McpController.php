<?php

namespace App\Http\Controllers;

use App\Mcp\Server;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as BaseResponse;

/**
 * AI assistant connector (Model Context Protocol) at /mcp. Off until MCP_TOKEN is set in .env.
 * Claude and other MCP clients send the token as "Authorization: Bearer …" or as the last part of
 * the address (/mcp/{token}), for apps whose connector form only takes a URL.
 */
class McpController extends Controller
{
    public function __invoke(Request $request, ?string $token = null): BaseResponse
    {
        $secret = (string) config('unicrop.mcp.token');
        abort_if(strlen($secret) < 32, 404);

        $given = $token ?? (string) $request->bearerToken();
        if (! hash_equals(hash('sha256', $secret), hash('sha256', $given))) {
            return $this->rpcError(401, 'Missing or wrong connector token.')->header('WWW-Authenticate', 'Bearer');
        }

        // Browsers may not call the connector from other websites (DNS-rebinding protection).
        $origin = $request->headers->get('Origin');
        if ($origin && parse_url($origin, PHP_URL_HOST) !== $request->getHost()) {
            return $this->rpcError(403, 'Requests from other websites are not allowed.');
        }

        // Stateless server: no server-to-client stream and no sessions to end.
        if (! $request->isMethod('POST')) {
            return response('', 405, ['Allow' => 'POST']);
        }

        $user = $this->actor();
        if (! $user) {
            return $this->rpcError(503, 'No active admin account to act as. Set MCP_USER_EMAIL in .env to an active team member.');
        }
        Auth::setUser($user);

        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload)) {
            return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Parse error']], 400);
        }

        $server = new Server($user);
        $replies = array_is_list($payload) && $payload !== []
            ? array_values(array_filter(array_map(fn ($message) => $server->handle($message), $payload)))
            : $server->handle($payload);

        if (! $replies) {
            return response('', 202);
        }

        return response()->json($replies, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** The team member the connector works as: MCP_USER_EMAIL, else the first active admin. */
    private function actor(): ?User
    {
        $email = config('unicrop.mcp.user');

        return User::where('is_active', true)
            ->when($email, fn ($q) => $q->where('email', strtolower((string) $email)), fn ($q) => $q->where('role', User::ROLE_ADMIN)->orderBy('id'))
            ->first();
    }

    private function rpcError(int $status, string $message): JsonResponse|Response
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32001, 'message' => $message]], $status);
    }
}
