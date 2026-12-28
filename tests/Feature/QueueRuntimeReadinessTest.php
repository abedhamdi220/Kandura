<?php

namespace Tests\Feature;

use App\Events\UserRegistered;
use App\Listeners\Admin\NotifyAdminsOfCouponUsage;
use App\Listeners\Admin\SendAdminNewDesignNotification;
use App\Listeners\Admin\SendAdminNewOrderNotification;
use App\Listeners\Admin\SendAdminNewUserNotification;
use App\Listeners\Admin\SendNewReviewNotification as SendAdminNewReviewNotification;
use App\Listeners\Customer\ProcessInvoiceSending;
use App\Listeners\Customer\SendCouponNotification;
use App\Listeners\Customer\SendInvoiceOnOrderCompletion;
use App\Listeners\Customer\SendNewDesignNotification;
use App\Listeners\Customer\SendNewReviewNotification;
use App\Listeners\Customer\SendOrderUpdateNotification;
use App\Listeners\Customer\SendWalletNotification;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Tests\TestCase;

class QueueRuntimeReadinessTest extends TestCase
{
    public function test_database_queue_waits_for_open_transactions_to_commit(): void
    {
        // The test suite intentionally uses the sync driver; inspect the
        // configured database connection without changing the test runtime.
        $this->assertTrue(config('queue.connections.database.after_commit'));
        $this->assertSame(90, config('queue.connections.database.retry_after'));
    }

    public function test_user_registered_event_is_dispatched_after_the_registration_transaction_commits(): void
    {
        $interfaces = class_implements(UserRegistered::class);

        $this->assertIsArray($interfaces);
        $this->assertContains(ShouldDispatchAfterCommit::class, $interfaces);
    }

    public function test_all_registered_background_listeners_implement_should_queue(): void
    {
        $listeners = [
            NotifyAdminsOfCouponUsage::class,
            SendAdminNewDesignNotification::class,
            SendAdminNewOrderNotification::class,
            SendAdminNewUserNotification::class,
            SendAdminNewReviewNotification::class,
            ProcessInvoiceSending::class,
            SendCouponNotification::class,
            SendInvoiceOnOrderCompletion::class,
            SendNewDesignNotification::class,
            SendNewReviewNotification::class,
            SendOrderUpdateNotification::class,
            SendWalletNotification::class,
        ];

        foreach ($listeners as $listener) {
            $interfaces = class_implements($listener);

            $this->assertIsArray($interfaces, "{$listener} must be autoloadable.");
            $this->assertContains(
                ShouldQueue::class,
                $interfaces,
                "{$listener} must remain a queued listener."
            );
        }
    }
}
