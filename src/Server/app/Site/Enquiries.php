<?php

namespace App\Site;

use App\Ledger\Ledger;
use App\Ledger\LedgerDraft;
use App\Models\Item;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * A visitor's message to a Market listing, sent from its contact form. The listing's email address is
 * never shown; the message is emailed to it with the visitor as reply-to, and recorded in the RegalCms
 * Ledger (kind "enquiry") so the listing's managers can see what came in.
 */
class Enquiries
{
    public const CATEGORIES = [
        'General question',
        'Request a quote',
        'Book an appointment',
        'Product or service enquiry',
        'Feedback or complaint',
        'Other',
    ];

    public function __construct(private readonly Ledger $ledger) {}

    /** @param  array{name:string,email:string,category:string,message:string}  $enquiry  @return bool sent */
    public function send(Item $listing, array $enquiry, string $pageUrl): bool
    {
        $this->ledger->append(new LedgerDraft(
            kind: 'enquiry',
            subjectItemId: $listing->id,
            key: $listing->id,
            text: $enquiry['category'],
            data: [...$enquiry, 'page' => $pageUrl],
            actorId: 'contact-form',
        ));

        $to = (string) ($listing->metadata['contactEmail'] ?? '');
        if ($to === '') {
            return false;
        }

        try {
            Mail::raw(
                "{$enquiry['name']} <{$enquiry['email']}> sent this through your Pinoy Central profile ({$pageUrl}).\n\n"
                ."Category: {$enquiry['category']}\n\n{$enquiry['message']}\n",
                fn ($mail) => $mail->to($to)->replyTo($enquiry['email'], $enquiry['name'])
                    ->subject("Pinoy Central enquiry for {$listing->title}: {$enquiry['category']}"),
            );

            return true;
        } catch (Throwable $e) {
            Log::warning("Enquiry email to listing {$listing->id} failed", ['exception' => $e]);

            return false;
        }
    }
}
