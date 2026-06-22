<?php

namespace App\Http\Controllers;

use App\Http\Resources\DealDocumentResource;
use App\Services\Deals\GenerateContractDraftService;
use App\Services\Deals\GenerateFinalContractService;
use App\Services\Deals\IssueReceiptOrInvoiceService;

/**
 * Separate from DealController on purpose: that one drives the deal's state
 * machine forward step by step, this one generates documents — a distinct
 * concern, even though contract-final also happens to flip deal/unit status.
 */
class DealDocumentController extends Controller
{
    public function __construct(
        private readonly GenerateContractDraftService $generateContractDraftService,
        private readonly GenerateFinalContractService $generateFinalContractService,
        private readonly IssueReceiptOrInvoiceService $issueReceiptOrInvoiceService,
    ) {
    }

    public function contractDraft(int $id): DealDocumentResource
    {
        return DealDocumentResource::make($this->generateContractDraftService->generate($id));
    }

    public function contractFinal(int $id): DealDocumentResource
    {
        return DealDocumentResource::make($this->generateFinalContractService->generate($id));
    }

    public function receipt(int $id): DealDocumentResource
    {
        return DealDocumentResource::make($this->issueReceiptOrInvoiceService->generate($id));
    }
}
