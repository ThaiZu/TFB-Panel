<?php
namespace App\User\Models\Invoice\CreditNote;
use JsonSerializable;

class CreditNoteCreatorModel implements JsonSerializable
{
    private int $revision;
    private ?CreditNoteInvoiceModel $invoice = null;

    /** @var CreditNoteLineModel[] */
    private array $lines = [];

    /** @var VatSummaryItemModel[] keyed by rate string e.g. "6.00" */
    private array $vat_summary = [];

    public function __construct(array $data = [])
    {
        $this->revision = (int)($data['revision'] ?? 0);
        // invoice
        if (!empty($data['invoice']) && is_array($data['invoice'])) {
            $this->invoice = new CreditNoteInvoiceModel($data['invoice']);
        }

        // lines
        if (!empty($data['lines']) && is_array($data['lines'])) {
            foreach ($data['lines'] as $line) {
                if (is_array($line)) {
                    $this->lines[] = new CreditNoteLineModel($line);
                }
            }
        }

        // vat_summary
        // API format: { "6.00": {rate, net, vat, gross}, "12.00": {...} }
        if (!empty($data['vat_summary']) && is_array($data['vat_summary'])) {
            foreach ($data['vat_summary'] as $rateKey => $row) {
                if (is_array($row)) {
                    // preserve the key (helpful in twig)
                    $item = new VatSummaryItemModel($row);
                    $this->vat_summary[(string)$rateKey] = $item;
                }
            }
        }
    }

    public function jsonSerialize(): array
    {
        return [
            'revision' => $this->revision,
            'invoice' => $this->invoice,
            'lines' => $this->lines,
            'vat_summary' => $this->vat_summary,
        ];
    }

    // =========
    // GETTERS
    // =========

    public function getInvoice(): ?CreditNoteInvoiceModel
    {
        return $this->invoice;
    }

    /** @return CreditNoteLineModel[] */
    public function getLines(): array
    {
        return $this->lines;
    }

    /** alias pod stare nazewnictwo w twig (jeśli chcesz) */
    public function getAfterCorrectionsProducts(): array
    {
        return $this->lines;
    }

    /** @return VatSummaryItemModel[] keyed by rate string */
    public function getVatSummary(): array
    {
        return $this->vat_summary;
    }

    public function getCurrentTotalGross(): float
    {
        $sum = 0.0;
        foreach ($this->lines as $l) {
            $sum += (float)$l->getGross();
        }
        return round($sum, 2);
    }
}