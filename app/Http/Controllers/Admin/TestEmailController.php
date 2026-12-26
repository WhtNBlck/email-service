<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Email\TestEmailSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class TestEmailController extends Controller
{
    public function __invoke(Request $request, TestEmailSender $sender): RedirectResponse
    {
        $validated = $request->validate([
            'to' => ['nullable', 'email'],
        ]);

        $to = trim((string) ($validated['to'] ?? config('email.test_recipient', '')));

        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return back()->withErrors([
                'to' => 'Enter a recipient or set EMAIL_TEST_RECIPIENT.',
            ]);
        }

        $result = $sender->send($to);

        if (! $result->accepted) {
            return back()->withInput()->withErrors([
                'to' => "Provider rejected the test ({$result->errorCode}): {$result->errorMessage}",
            ]);
        }

        $message = "Test email accepted for {$to}.";
        if ($result->providerMessageId !== null) {
            $message .= " Provider message id: {$result->providerMessageId}.";
        }

        return back()->with('test_email', $message);
    }
}
