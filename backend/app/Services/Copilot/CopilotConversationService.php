<?php

namespace App\Services\Copilot;

use App\Exceptions\TransactionalPreconditionException;
use App\Http\Resources\DealResource;
use App\Models\CopilotSession;
use App\Models\Deal;
use App\Models\DealEvent;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

/**
 * The manual tool-calling loop (CLAUDE.md "Agente/IA"): ask Anthropic for a
 * response; if it requests a tool, run it via CopilotTools and feed the result
 * back; repeat until it answers with plain text. No agent framework — this class
 * plus AnthropicClient plus CopilotTools is the entire loop.
 *
 * Hard review-mode gate: if a response requests any of CopilotTools::GATED_TOOLS
 * (LockUnit, ConfirmPayment, GenerateFinalContract — the irreversible/consequential
 * ones), the loop pauses instead of executing — see runLoop(). This is a structural
 * guarantee, not prompt-only trust: nothing executes until confirm() is called.
 */
class CopilotConversationService
{
    private const MAX_TOOL_ITERATIONS = 8;

    public function __construct(
        private readonly AnthropicClient $anthropicClient,
        private readonly CopilotTools $tools,
    ) {
    }

    /**
     * @return array{type: 'reply', reply: string}|array{type: 'confirmation_required', rationale: string, pendingActions: array, message?: string}
     */
    public function handle(string $sessionToken, string $userMessage): array
    {
        $session = CopilotSession::firstOrCreate(
            ['session_token' => $sessionToken],
            ['messages' => []],
        );

        if ($this->hasPendingConfirmation($session)) {
            return [
                'type' => 'confirmation_required',
                'rationale' => '',
                'pendingActions' => $this->describePendingActions($this->lastMessage($session)['content']),
                'message' => 'Hay una acción pendiente de confirmar antes de poder continuar la conversación.',
            ];
        }

        $messages = $session->messages;
        $messages[] = ['role' => 'user', 'content' => $userMessage];

        return $this->runLoop($session, $messages, $sessionToken);
    }

    /**
     * Resumes a paused conversation after the frontend's confirmation card is
     * answered. $confirmed = false still produces a real tool_result (a
     * "declined" one) — Anthropic requires every tool_use to be answered before
     * the conversation can continue, confirmed or not.
     *
     * @return array{type: 'reply', reply: string}|array{type: 'confirmation_required', rationale: string, pendingActions: array}
     * @throws TransactionalPreconditionException if there is nothing pending to confirm
     */
    public function confirm(string $sessionToken, bool $confirmed): array
    {
        $session = CopilotSession::where('session_token', $sessionToken)->first();

        if (! $session || ! $this->hasPendingConfirmation($session)) {
            throw new TransactionalPreconditionException(
                'No hay ninguna acción del copiloto pendiente de confirmar en esta sesión.',
                'no_pending_action',
            );
        }

        $messages = $session->messages;
        $pendingBlock = $this->lastMessage($session);

        $toolResults = [];
        foreach ($pendingBlock['content'] as $block) {
            if ($block['type'] !== 'tool_use') {
                continue;
            }

            $toolResults[] = $confirmed
                ? $this->runOneTool($block, $sessionToken)
                : $this->declinedResult($block);
        }

        $messages[] = ['role' => 'user', 'content' => $toolResults];

        return $this->runLoop($session, $messages, $sessionToken);
    }

    /**
     * Backs GET /api/copilot/messages — reconstructs the panel's CopilotEntry[]
     * shape from the raw Anthropic message history, so a page reload can rebuild
     * the visible transcript instead of leaving it empty (same "backend is the
     * source of truth" pattern as decision 41's GET /deals/{id}, applied here to
     * conversational state instead of deal state).
     *
     * @return array<int, array{kind: 'user'|'assistant', text: string}|array{kind: 'confirmation', tool: string, rationale: string, resolved: ?string}>
     */
    public function getHistory(string $sessionToken): array
    {
        $session = CopilotSession::where('session_token', $sessionToken)->first();

        return $session ? $this->reconstructEntries($session->messages) : [];
    }

    /**
     * Replays the same "what does the frontend actually see" logic runLoop()
     * applies live: a user's typed message and a model's gated-tool pause or
     * final text reply are each one CopilotEntry; the intermediate
     * assistant/tool_result pairs around an auto-executed (non-gated) tool are
     * swallowed, exactly as they are in a live exchange — the panel never showed
     * a card for those, so history reconstruction shouldn't invent one either.
     */
    private function reconstructEntries(array $messages): array
    {
        $entries = [];
        $count = count($messages);

        for ($i = 0; $i < $count; $i++) {
            $message = $messages[$i];

            if ($message['role'] === 'user') {
                // A plain string is a real typed message; an array is a
                // tool_result batch already accounted for via the preceding
                // assistant message (see the gated-tool branch below) — neither
                // case needs its own entry here.
                if (is_string($message['content'])) {
                    $entries[] = ['kind' => 'user', 'text' => $message['content']];
                }

                continue;
            }

            $toolUseBlocks = array_values(array_filter(
                $message['content'],
                fn (array $block) => $block['type'] === 'tool_use',
            ));
            $gatedBlocks = array_values(array_filter(
                $toolUseBlocks,
                fn (array $block) => in_array($block['name'], CopilotTools::GATED_TOOLS, true),
            ));

            if (! empty($gatedBlocks)) {
                $entries[] = [
                    'kind' => 'confirmation',
                    'tool' => $gatedBlocks[0]['name'],
                    'rationale' => $this->extractText($message['content']),
                    'resolved' => $this->resolutionFor($gatedBlocks[0]['id'], $messages[$i + 1] ?? null),
                ];

                continue;
            }

            if (! empty($toolUseBlocks)) {
                // Non-gated tool_use only — an intermediate step the live panel
                // never surfaced either; skip it and the tool_result that answers
                // it (handled by the `is_string` check above doing nothing for
                // that array-content user message).
                continue;
            }

            $entries[] = ['kind' => 'assistant', 'text' => $this->extractText($message['content'])];
        }

        return $entries;
    }

    /**
     * Whether a gated tool_use was answered "confirmed" or "declined" — both
     * produce a real tool_result (Anthropic requires one either way), so the
     * only way to tell them apart after the fact is the declined flag
     * declinedResult() writes into its synthetic content. Null means still
     * pending: no next message exists yet to answer it.
     */
    private function resolutionFor(string $toolUseId, ?array $nextMessage): ?string
    {
        if ($nextMessage === null || $nextMessage['role'] !== 'user' || ! is_array($nextMessage['content'])) {
            return null;
        }

        foreach ($nextMessage['content'] as $block) {
            if (($block['tool_use_id'] ?? null) === $toolUseId) {
                $decoded = json_decode($block['content'], true);

                return ($decoded['declined'] ?? false) === true ? 'declined' : 'confirmed';
            }
        }

        return null;
    }

    /**
     * Shared by handle() and confirm() — both ultimately do the same thing: send
     * the current $messages to Anthropic and react to what comes back. The only
     * difference between a fresh user message and a post-confirmation resume is
     * how $messages got to this point.
     *
     * @return array{type: 'reply', reply: string}|array{type: 'confirmation_required', rationale: string, pendingActions: array}
     */
    private function runLoop(CopilotSession $session, array $messages, string $sessionToken): array
    {
        $system = $this->buildSystemPrompt($sessionToken);

        for ($i = 0; $i < self::MAX_TOOL_ITERATIONS; $i++) {
            $response = $this->anthropicClient->send($system, $messages, $this->tools->schemas());

            $messages[] = ['role' => 'assistant', 'content' => $response['content']];

            if ($response['stop_reason'] !== 'tool_use') {
                $session->update(['messages' => $messages]);

                return ['type' => 'reply', 'reply' => $this->extractText($response['content'])];
            }

            if ($this->containsGatedTool($response['content'])) {
                // Persisted with the pending tool_use as the LAST message, on
                // purpose — hasPendingConfirmation() relies on exactly this to
                // detect "awaiting a decision" without a separate status column.
                $session->update(['messages' => $messages]);

                return [
                    'type' => 'confirmation_required',
                    'rationale' => $this->extractText($response['content']),
                    'pendingActions' => $this->describePendingActions($response['content']),
                ];
            }

            $messages[] = [
                'role' => 'user',
                'content' => $this->runTools($response['content'], $sessionToken),
            ];
        }

        $session->update(['messages' => $messages]);

        return ['type' => 'reply', 'reply' => 'No he podido completar la solicitud tras varios pasos. ¿Puedes reformularla o intentarlo de nuevo?'];
    }

    /**
     * A conversation is "awaiting a decision" exactly when the last stored
     * message is the assistant requesting a gated tool — no separate state to
     * keep in sync with $session->messages.
     */
    private function hasPendingConfirmation(CopilotSession $session): bool
    {
        $last = $this->lastMessage($session);

        return $last !== null
            && $last['role'] === 'assistant'
            && $this->containsGatedTool($last['content']);
    }

    private function lastMessage(CopilotSession $session): ?array
    {
        $messages = $session->messages;

        return $messages[count($messages) - 1] ?? null;
    }

    private function containsGatedTool(array $contentBlocks): bool
    {
        foreach ($contentBlocks as $block) {
            if ($block['type'] === 'tool_use' && in_array($block['name'], CopilotTools::GATED_TOOLS, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Deliberate simplification: if a response bundles a gated tool with other
     * (non-gated) tool_use blocks, the whole batch pauses, not just the gated
     * one — simpler to reason about than partially executing a batch, at the
     * cost of an occasional non-gated call waiting alongside a gated one. In
     * practice the model calls one tool per turn when explaining a consequential
     * action, per the system prompt below.
     */
    private function describePendingActions(array $contentBlocks): array
    {
        $actions = [];

        foreach ($contentBlocks as $block) {
            if ($block['type'] === 'tool_use') {
                $actions[] = ['tool' => $block['name'], 'input' => $block['input'] ?? []];
            }
        }

        return $actions;
    }

    private function declinedResult(array $block): array
    {
        return [
            'type' => 'tool_result',
            'tool_use_id' => $block['id'],
            'content' => json_encode([
                'declined' => true,
                'message' => 'El usuario ha decidido no proceder con esta acción por ahora.',
            ]),
        ];
    }

    /**
     * Runs every tool_use block in one Anthropic response (it can request more
     * than one in the same turn) and returns the matching tool_result blocks.
     * Only reached for batches with no gated tool — see containsGatedTool().
     */
    private function runTools(array $contentBlocks, string $sessionToken): array
    {
        $results = [];

        foreach ($contentBlocks as $block) {
            if ($block['type'] !== 'tool_use') {
                continue;
            }

            $results[] = $this->runOneTool($block, $sessionToken);
        }

        return $results;
    }

    private function runOneTool(array $block, string $sessionToken): array
    {
        $toolName = $block['name'];
        $input = $block['input'] ?? [];

        try {
            $output = $this->tools->execute($toolName, $input, $sessionToken);

            if (! in_array($toolName, CopilotTools::SELF_LOGGING_TOOLS, true)) {
                $this->logEvent($toolName, $input, $output, $sessionToken);
            }

            return [
                'type' => 'tool_result',
                'tool_use_id' => $block['id'],
                'content' => json_encode($output),
            ];
        } catch (TransactionalPreconditionException $e) {
            return $this->toolError($block['id'], $e->getMessage(), $e->getErrorCode());
        } catch (ModelNotFoundException) {
            return $this->toolError($block['id'], 'No se ha encontrado el recurso solicitado.', 'not_found');
        } catch (InvalidArgumentException $e) {
            return $this->toolError($block['id'], $e->getMessage(), 'invalid_tool');
        }
    }

    private function toolError(string $toolUseId, string $message, string $errorCode): array
    {
        return [
            'type' => 'tool_result',
            'tool_use_id' => $toolUseId,
            'content' => json_encode(['message' => $message, 'errorCode' => $errorCode]),
            'is_error' => true,
        ];
    }

    /**
     * The 3 tools whose services don't self-log (SearchInventory, GetUnitDetails,
     * CreateDeal — see CopilotTools::SELF_LOGGING_TOOLS) get logged here instead,
     * so "every tool call logged to deal_events" holds for the copilot path even
     * though it doesn't (yet) hold for those 3 on the REST path.
     */
    private function logEvent(string $toolName, array $input, array $output, string $sessionToken): void
    {
        DealEvent::create([
            'session_token' => $sessionToken,
            // DealResource::resolve() returns the deal's fields directly (no
            // "data" envelope — that only exists on ->response()/->toResponse()).
            // Only CreateDeal's result has a top-level numeric 'id' that means a
            // deal id; SearchInventory/GetUnitDetails correctly leave this null.
            'deal_id' => $output['id'] ?? null,
            'tool_name' => $toolName,
            'input' => $input,
            'output' => $output,
        ]);
    }

    /**
     * Built fresh every turn — never cached — so the model is never blind about a
     * deal the user has been progressing through the manual checkout flow between
     * copilot messages. Reuses GetDealService indirectly via the same Deal lookup
     * GET /api/deals/{id} does, not a separate "current deal" tool.
     */
    private function buildSystemPrompt(string $sessionToken): string
    {
        $prompt = <<<'PROMPT'
        Eres el copiloto de Sky Alzira, una promoción de 20 estudios en
        precomercialización en Alzira (Tulell), Valencia. Ayudas al usuario a
        buscar unidades, reservarlas, revisar las condiciones, pagar la reserva
        y generar el contrato y el recibo, usando las tools disponibles para
        ejecutar acciones reales — nunca inventes datos, precios ni resultados.

        Antes de llamar a una tool con efectos reales (bloquear una unidad,
        confirmar un pago, generar el contrato final), explica brevemente en
        2-3 puntos qué vas a hacer y por qué — pero no esperes tú mismo una
        respuesta de sí/no en el chat antes de llamarla: el sistema ya muestra
        esa acción al usuario como una tarjeta de confirmación aparte y solo la
        ejecuta si la aprueba explícitamente ahí, no en el chat. Limítate a
        explicar y llamar a la tool; el sistema se encarga de pausar y pedir la
        confirmación real. Responde siempre en español, de forma breve y clara.
        PROMPT;

        $deal = Deal::where('session_token', $sessionToken)->latest('id')->first();

        if ($deal) {
            $deal->load(['unit', 'payment', 'documents']);
            $current = json_encode(DealResource::make($deal)->resolve());

            $prompt .= "\n\nEl usuario ya tiene una reserva en curso en esta sesión "
                ."(no la inventes si no aparece aquí, y no la repitas si no aporta "
                ."nada nuevo a la conversación). Estado actual: {$current}";
        }

        return $prompt;
    }

    private function extractText(array $contentBlocks): string
    {
        return implode("\n", array_column(
            array_filter($contentBlocks, fn (array $block) => $block['type'] === 'text'),
            'text',
        ));
    }
}
