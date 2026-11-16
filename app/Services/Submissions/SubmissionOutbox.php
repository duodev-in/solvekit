<?php

namespace App\Services\Submissions;

use App\Contracts\DeliversToDdManagement;
use App\Jobs\DeliverToDdManagement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Saves a public form submission locally and queues its delivery to DD Management.
 */
class SubmissionOutbox
{
    /**
     * The visitor's context that DD Management uses for spam scoring; it is cleared once sent.
     *
     * @return array{source_url: string|null, client_ip: string|null, client_user_agent: string|null, honeypot: string|null}
     */
    public function visitorContext(Request $request): array
    {
        $referer = (string) $request->headers->get('referer', '');

        return [
            'source_url' => str_starts_with($referer, url('/')) ? Str::limit($referer, 2048, '') : $request->url(),
            'client_ip' => $request->ip(),
            'client_user_agent' => $request->userAgent() !== null ? Str::limit($request->userAgent(), 1000, '') : null,
            'honeypot' => filled($request->input('website')) ? Str::limit((string) $request->input('website'), 255, '') : null,
        ];
    }

    /**
     * Queue the delivery (the queue worker sends it), so the visitor never waits for DD Management.
     */
    public function queue(Model&DeliversToDdManagement $submission): void
    {
        DeliverToDdManagement::dispatch($submission);
    }
}
