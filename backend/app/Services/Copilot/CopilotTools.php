<?php

namespace App\Services\Copilot;

use App\Http\Resources\DealDocumentResource;
use App\Http\Resources\DealResource;
use App\Http\Resources\UnitDetailResource;
use App\Http\Resources\UnitResource;
use App\Services\Deals\ConfirmPaymentService;
use App\Services\Deals\CreateDealService;
use App\Services\Deals\CreatePaymentIntentService;
use App\Services\Deals\GenerateContractDraftService;
use App\Services\Deals\GenerateFinalContractService;
use App\Services\Deals\IssueReceiptOrInvoiceService;
use App\Services\Deals\LockUnitService;
use App\Services\Deals\ReviewConditionsService;
use App\Services\Inventory\GetUnitDetailsService;
use App\Services\Inventory\SearchInventoryService;
use InvalidArgumentException;

/**
 * The 10 copilot tools, each a thin wrapper calling the exact same service its
 * REST counterpart calls (docs/north-star.md) — zero duplicated business logic.
 * Two responsibilities live here on purpose, not split further: the tool schemas
 * Anthropic needs, and the name -> service dispatch. Splitting "what a tool is"
 * from "what it does" across two files would just make this harder to audit.
 */
class CopilotTools
{
    /**
     * Tool names whose underlying service already writes its own deal_events row
     * (milestones 2/4). The other 3 (SearchInventory, GetUnitDetails, CreateDeal)
     * don't log there on the REST path — only the copilot path logs them, added
     * in CopilotConversationService, per the TODO left in
     * frontend/src/lib/dealEventSummaries.ts when the timeline was built.
     */
    public const SELF_LOGGING_TOOLS = [
        'LockUnit', 'ReviewConditions', 'CreatePaymentIntent', 'ConfirmPayment',
        'GenerateContractDraft', 'GenerateFinalContract', 'IssueReceiptOrInvoice',
    ];

    /**
     * Irreversible/consequential tools — CopilotConversationService pauses the
     * loop and requires an explicit POST /api/copilot/confirm before executing
     * any of these, instead of trusting the system prompt alone (the "review
     * mode" gap flagged in docs/agent-logbook.md milestone 5, decision 58).
     */
    public const GATED_TOOLS = [
        'LockUnit', 'ConfirmPayment', 'GenerateFinalContract',
    ];

    public function __construct(
        private readonly SearchInventoryService $searchInventoryService,
        private readonly GetUnitDetailsService $getUnitDetailsService,
        private readonly CreateDealService $createDealService,
        private readonly LockUnitService $lockUnitService,
        private readonly ReviewConditionsService $reviewConditionsService,
        private readonly CreatePaymentIntentService $createPaymentIntentService,
        private readonly ConfirmPaymentService $confirmPaymentService,
        private readonly GenerateContractDraftService $generateContractDraftService,
        private readonly GenerateFinalContractService $generateFinalContractService,
        private readonly IssueReceiptOrInvoiceService $issueReceiptOrInvoiceService,
    ) {
    }

    /**
     * @return array<int, array{name: string, description: string, input_schema: array}>
     */
    public function schemas(): array
    {
        $features = ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['ascensor', 'terraza', 'balcon']]];
        $dealIdProp = ['dealId' => ['type' => 'integer', 'description' => 'The deal id, from a previous CreateDeal/LockUnit/etc. result.']];

        return [
            [
                'name' => 'SearchInventory',
                'description' => 'Search the Sky Alzira unit listing with optional filters. Returns units with their effective status, area, price, and features.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [
                        'floor' => ['type' => 'integer'],
                        'minArea' => ['type' => 'number'],
                        'maxArea' => ['type' => 'number'],
                        'minPrice' => ['type' => 'number'],
                        'maxPrice' => ['type' => 'number'],
                        'parking' => ['type' => 'boolean'],
                        'availableOnly' => ['type' => 'boolean', 'description' => 'Only return units that are effectively available right now.'],
                        'features' => $features,
                    ],
                ],
            ],
            [
                'name' => 'GetUnitDetails',
                'description' => 'Get full details for one unit by its unitId, including the calculated payment plan.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['unitId' => ['type' => 'string']],
                    'required' => ['unitId'],
                ],
            ],
            [
                'name' => 'CreateDeal',
                'description' => 'Start a reservation for a specific unit. Creates a deal in draft status. Does not lock the unit yet.',
                'input_schema' => [
                    'type' => 'object',
                    'properties' => ['unitId' => ['type' => 'string']],
                    'required' => ['unitId'],
                ],
            ],
            [
                'name' => 'LockUnit',
                'description' => 'Lock the unit for a deal, temporarily reserving it (TTL-limited) so no one else can take it. Consequential: explain briefly why before calling this.',
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
            [
                'name' => 'ReviewConditions',
                'description' => "Mark that the user has reviewed and accepted the unit's payment plan and reservation conditions. Required before payment can start. Only call this after actually showing the user the payment plan and getting their explicit agreement in this conversation.",
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
            [
                'name' => 'CreatePaymentIntent',
                'description' => 'Initialize the reservation payment (a fixed 6000 EUR deposit) for a deal that has reviewed conditions.',
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
            [
                'name' => 'ConfirmPayment',
                'description' => 'Confirm and finalize the reservation payment for a deal with a pending payment intent. Irreversible and consequential: explain briefly why before calling this, and only call it once the user has clearly asked to proceed with payment.',
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
            [
                'name' => 'GenerateContractDraft',
                'description' => 'Generate a draft (preview, non-binding) reservation contract for an already-paid deal. Can be called more than once.',
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
            [
                'name' => 'GenerateFinalContract',
                'description' => 'Generate and sign the final reservation contract for a paid deal. This IS the signing event — irreversible. Explain briefly why before calling this.',
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
            [
                'name' => 'IssueReceiptOrInvoice',
                'description' => 'Issue the payment receipt for a paid deal.',
                'input_schema' => ['type' => 'object', 'properties' => $dealIdProp, 'required' => ['dealId']],
            ],
        ];
    }

    /**
     * Executes one tool call and returns its REST-shaped JSON response (the exact
     * same Resource each REST endpoint uses), so the model reads the same shape a
     * human user's frontend would.
     *
     * @param array<string, mixed> $input
     * @throws InvalidArgumentException if the tool name doesn't exist
     */
    public function execute(string $toolName, array $input, string $sessionToken): array
    {
        return match ($toolName) {
            'SearchInventory' => UnitResource::collection(
                $this->searchInventoryService->search($this->mapSearchFilters($input))
            )->resolve(),

            'GetUnitDetails' => (function () use ($input) {
                $result = $this->getUnitDetailsService->get($input['unitId']);

                return UnitDetailResource::make($result['unit'], $result['paymentPlan'])->resolve();
            })(),

            'CreateDeal' => DealResource::make(
                $this->createDealService->create($input['unitId'], $sessionToken)->load('unit')
            )->resolve(),

            'LockUnit' => DealResource::make(
                $this->lockUnitService->lock($input['dealId'])->load('unit')
            )->resolve(),

            'ReviewConditions' => DealResource::make(
                $this->reviewConditionsService->review($input['dealId'])->load('unit')
            )->resolve(),

            'CreatePaymentIntent' => DealResource::make(
                $this->createPaymentIntentService->create($input['dealId'])->load(['unit', 'payment'])
            )->resolve(),

            'ConfirmPayment' => DealResource::make(
                $this->confirmPaymentService
                    ->confirm($input['dealId'], $this->idempotencyKeyFor($sessionToken, $input['dealId']))
                    ->load(['unit', 'payment'])
            )->resolve(),

            'GenerateContractDraft' => DealDocumentResource::make(
                $this->generateContractDraftService->generate($input['dealId'])
            )->resolve(),

            'GenerateFinalContract' => DealDocumentResource::make(
                $this->generateFinalContractService->generate($input['dealId'])
            )->resolve(),

            'IssueReceiptOrInvoice' => DealDocumentResource::make(
                $this->issueReceiptOrInvoiceService->generate($input['dealId'])
            )->resolve(),

            default => throw new InvalidArgumentException("Unknown copilot tool: {$toolName}"),
        };
    }

    /**
     * Mirrors SearchInventoryRequest::filters() — same camelCase-to-snake_case
     * translation, so the model's filter vocabulary matches the REST API's.
     */
    private function mapSearchFilters(array $input): array
    {
        return [
            'floor' => $input['floor'] ?? null,
            'min_area' => $input['minArea'] ?? null,
            'max_area' => $input['maxArea'] ?? null,
            'min_price' => $input['minPrice'] ?? null,
            'max_price' => $input['maxPrice'] ?? null,
            'parking' => $input['parking'] ?? null,
            'available_only' => $input['availableOnly'] ?? false,
            'features' => $input['features'] ?? [],
        ];
    }

    /**
     * Deterministic, not model-generated: an LLM has no persistent local state to
     * reliably reuse the same idempotency key across separate tool calls, so the
     * backend derives one from (session, deal) instead of trusting the model to
     * supply or remember it — same role as the frontend's ensureIdempotencyKey(),
     * just stable by construction instead of by client-side storage.
     */
    private function idempotencyKeyFor(string $sessionToken, int $dealId): string
    {
        return 'copilot-'.hash('sha256', $sessionToken.':'.$dealId);
    }
}
