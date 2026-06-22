<?php

namespace App\Http\Controllers;

use App\Http\Requests\CopilotConfirmRequest;
use App\Http\Requests\CopilotMessageRequest;
use App\Services\Copilot\CopilotConversationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CopilotController extends Controller
{
    public function __construct(
        private readonly CopilotConversationService $copilotConversationService,
    ) {
    }

    /**
     * Read-only — rebuilds the panel's transcript on page reload (no
     * localStorage caching of conversational state, same as deal state).
     * No X-Session-Token, or no session_token found for it, isn't an error:
     * it's just a visitor with no copilot history yet.
     */
    public function messages(Request $request): JsonResponse
    {
        if ($disabled = $this->disabledResponse()) {
            return $disabled;
        }

        $sessionToken = $request->header('X-Session-Token');

        $entries = $sessionToken ? $this->copilotConversationService->getHistory($sessionToken) : [];

        return response()->json(['entries' => $entries]);
    }

    public function message(CopilotMessageRequest $request): JsonResponse
    {
        if ($disabled = $this->disabledResponse()) {
            return $disabled;
        }

        $sessionToken = $request->header('X-Session-Token') ?: (string) Str::uuid();

        $result = $this->copilotConversationService->handle($sessionToken, $request->validated('message'));

        return response()->json($result)->header('X-Session-Token', $sessionToken);
    }

    /**
     * Resumes a paused conversation after the frontend's confirmation card is
     * answered (review-mode gate — docs/agent-logbook.md milestone 5, decision
     * 58/its follow-up). Requires an existing session: there is nothing to
     * confirm for a session that was never paused.
     */
    public function confirm(CopilotConfirmRequest $request): JsonResponse
    {
        if ($disabled = $this->disabledResponse()) {
            return $disabled;
        }

        $sessionToken = $request->header('X-Session-Token');

        if (! $sessionToken) {
            return response()->json([
                'message' => 'Falta la cabecera X-Session-Token.',
                'errorCode' => 'missing_session_token',
            ], 422);
        }

        $result = $this->copilotConversationService->confirm($sessionToken, $request->validated('confirmed'));

        return response()->json($result);
    }

    private function disabledResponse(): ?JsonResponse
    {
        if (config('copilot.enabled')) {
            return null;
        }

        return response()->json([
            'message' => 'El copiloto no está habilitado en este entorno.',
            'errorCode' => 'copilot_disabled',
        ], 503);
    }
}
