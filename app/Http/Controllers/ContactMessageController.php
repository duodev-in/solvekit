<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use App\Services\Submissions\SubmissionOutbox;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function __construct(private SubmissionOutbox $outbox) {}

    public function create(): View
    {
        return view('contact.create');
    }

    public function store(StoreContactMessageRequest $request): RedirectResponse
    {
        $message = ContactMessage::create($request->safe()->only(['name', 'email', 'subject', 'message']) + $this->outbox->visitorContext($request));

        $this->outbox->queue($message);

        return redirect()->route('contact.create')->with('toast', ['type' => 'success', 'message' => 'Thank you. Your message was received and we will reply by email.']);
    }
}
