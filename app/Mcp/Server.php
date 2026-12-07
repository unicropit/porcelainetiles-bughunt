<?php

namespace App\Mcp;

use App\Models\User;
use App\Support\AuditLog;
use App\Support\Settings;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Throwable;

/**
 * Model Context Protocol server (JSON-RPC 2.0 over Streamable HTTP, JSON responses only).
 * Lets an AI assistant work the admin panel through the tools in App\Mcp\Tools.
 */
class Server
{
    public const VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    /** @var list<class-string<ToolGroup>> */
    public const GROUPS = [
        Tools\OverviewTools::class,
        Tools\SalesTools::class,
        Tools\CatalogTools::class,
        Tools\ContentTools::class,
        Tools\MarketingTools::class,
        Tools\AdminTools::class,
    ];

    public function __construct(private User $user) {}

    /** @return array<string, Tool> every tool, by name */
    public static function allTools(): array
    {
        static $tools = null;

        return $tools ??= collect(self::GROUPS)->flatMap(fn ($group) => $group::tools())->keyBy('name')->all();
    }

    /** @return array<string, Tool> the tools this team member's role may use */
    public function tools(): array
    {
        return array_filter(self::allTools(), fn (Tool $tool) => $tool->allows($this->user));
    }

    /** Handles one JSON-RPC message; null for notifications (no reply). */
    public function handle(mixed $message): ?array
    {
        if (! is_array($message) || ($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($message['method'] ?? null)) {
            return $this->error($message['id'] ?? null, -32600, 'Invalid request');
        }

        $id = $message['id'] ?? null;
        if (! array_key_exists('id', $message)) {
            return null; // notification (initialized, cancelled …)
        }

        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($message['method']) {
            'initialize' => $this->result($id, $this->initialize($params)),
            'ping' => $this->result($id, (object) []),
            'tools/list' => $this->result($id, ['tools' => array_values(array_map(fn (Tool $t) => $t->definition(), $this->tools()))]),
            'tools/call' => $this->call($id, $params),
            'resources/list' => $this->result($id, ['resources' => []]),
            'resources/templates/list' => $this->result($id, ['resourceTemplates' => []]),
            'prompts/list' => $this->result($id, ['prompts' => []]),
            default => $this->error($id, -32601, 'Method not found: '.$message['method']),
        };
    }

    private function initialize(array $params): array
    {
        $asked = (string) ($params['protocolVersion'] ?? '');
        $site = (string) app(Settings::class)->get('site_name', config('app.name'));

        return [
            'protocolVersion' => in_array($asked, self::VERSIONS, true) ? $asked : self::VERSIONS[0],
            'capabilities' => ['tools' => ['listChanged' => false]],
            'serverInfo' => ['name' => Str::slug($site).'-admin', 'title' => $site.' admin', 'version' => '1.0.0'],
            'instructions' => $this->instructions($site),
        ];
    }

    private function instructions(string $site): string
    {
        return <<<TXT
        Admin panel of {$site} ({$this->url()}): a B2B porcelain-tile website for the Indian market with no cart or online payment.
        Every visitor action ends in an inquiry (lead), so the panel is a catalogue, content and sales CRM in one.
        You act as {$this->user->email} (role: {$this->user->role}); tools that role may not use are not listed.
        Every tool runs the same admin panel code as a person clicking Save, with the same validation and HTML clean-up, and is recorded in Security centre → audit log as the AI assistant.
        Start with whoami and get_dashboard. Read with list_ / get_ tools before changing anything; ids come from them.
        update_ tools change only the fields you send; lists you send (variants, FAQs, lines, product ids …) replace the whole list.
        Files (images, PDFs, CSV) take an https:// link, a data: URI or base64. Photos are resized and saved as WebP like panel uploads.
        Write rich text as clean HTML with H2/H3 sections; the page title is the only H1. Scripts, iframes and forms are removed.
        reply_to_lead, reply_to_ticket, update_ticket (status change), send_customer_sign_in_link and send_quotation reach customers: confirm the wording with the user first.
        Deletes are permanent: confirm with the user first, and prefer hiding (is_active false, draft) when unsure.
        TXT;
    }

    private function call(mixed $id, array $params): array
    {
        $name = (string) ($params['name'] ?? '');
        $args = $params['arguments'] ?? [];
        $tool = self::allTools()[$name] ?? null;

        if (! $tool) {
            return $this->error($id, -32602, "Unknown tool: {$name}");
        }
        if (! is_array($args)) {
            return $this->error($id, -32602, 'Arguments must be an object.');
        }
        if (! $tool->allows($this->user)) {
            return $this->result($id, $this->content(['error' => "Your role ({$this->user->role}) may not use {$name}."], true));
        }

        try {
            $data = ($tool->handler)($args, $this->user);
            if (! $tool->readOnly) {
                AuditLog::record('mcp.'.$name, Str::limit('AI assistant: '.$name.$this->summary($args, $data), 480), ['tool' => $name, 'via' => 'mcp'], $this->user->id);
            }

            return $this->result($id, $this->content($data));
        } catch (ToolError $e) {
            return $this->result($id, $this->content(array_filter(['error' => $e->getMessage(), 'fields' => $e->errors ?: null]), true));
        } catch (ModelNotFoundException $e) {
            return $this->result($id, $this->content(['error' => 'Record not found. Use the list tools to find the id.'], true));
        } catch (Throwable $e) {
            report($e);

            return $this->result($id, $this->content(['error' => 'Something went wrong on the server: '.Str::limit($e->getMessage(), 300)], true));
        } finally {
            Files::cleanUp();
        }
    }

    /** Short description for the audit log: which record, never the content. */
    private function summary(array $args, mixed $data): string
    {
        $refs = collect($args)->filter(fn ($v, $k) => is_scalar($v) && (in_array($k, ['id', 'group', 'channel', 'status'], true) || str_ends_with($k, '_id') || in_array($k, ['product', 'category', 'lead', 'customer', 'ticket', 'quotation', 'post', 'page', 'city', 'campaign', 'banner', 'user', 'author', 'link', 'template'], true)))
            ->map(fn ($v, $k) => "{$k}={$v}")->implode(', ');
        $message = is_array($data) ? ($data['message'] ?? null) : null;

        return ($refs ? " ({$refs})" : '').($message ? ' — '.$message : '');
    }

    private function content(mixed $data, bool $isError = false): array
    {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);

        return ['content' => [['type' => 'text', 'text' => $json]], 'isError' => $isError];
    }

    private function result(mixed $id, mixed $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    private function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    private function url(): string
    {
        return rtrim((string) config('app.url'), '/');
    }
}
