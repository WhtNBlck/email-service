<?php

namespace Tests\Unit;

use App\Support\Email\EmailStatus;
use PHPUnit\Framework\TestCase;

class EmailStatusTest extends TestCase
{
    public function test_submitted_is_not_terminal_and_is_distinct_from_delivered(): void
    {
        $this->assertFalse(EmailStatus::Submitted->isTerminal());
        $this->assertTrue(EmailStatus::Delivered->isTerminal());
        $this->assertTrue(EmailStatus::Bounced->isTerminal());
        $this->assertTrue(EmailStatus::Failed->isTerminal());
    }

    public function test_delivered_cannot_be_reached_directly_from_pending(): void
    {
        $this->assertFalse(EmailStatus::Pending->canTransitionTo(EmailStatus::Delivered));
        $this->assertFalse(EmailStatus::Pending->canTransitionTo(EmailStatus::Bounced));
        $this->assertFalse(EmailStatus::Processing->canTransitionTo(EmailStatus::Delivered));
    }

    public function test_delivered_and_bounced_are_reachable_from_submitted(): void
    {
        $this->assertTrue(EmailStatus::Submitted->canTransitionTo(EmailStatus::Delivered));
        $this->assertTrue(EmailStatus::Submitted->canTransitionTo(EmailStatus::Bounced));
        $this->assertTrue(EmailStatus::Submitted->canTransitionTo(EmailStatus::Failed));
    }

    public function test_processing_can_return_to_pending_for_stale_reset(): void
    {
        $this->assertTrue(EmailStatus::Processing->canTransitionTo(EmailStatus::Pending));
    }

    public function test_status_values_are_the_documented_six(): void
    {
        $this->assertSame(
            ['pending', 'processing', 'submitted', 'delivered', 'bounced', 'failed'],
            EmailStatus::values()
        );
    }
}
