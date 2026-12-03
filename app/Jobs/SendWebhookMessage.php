<?php

/*
 * SendWebhookMessage.php
 * Copyright (c) 2021 james@firefly-iii.org
 *
 * This file is part of Firefly III (https://github.com/firefly-iii).
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

declare(strict_types=1);

namespace FireflyIII\Jobs;

use FireflyIII\Models\WebhookMessage;
use FireflyIII\Services\Webhook\WebhookSenderInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Class SendWebhookMessage
 */
final class SendWebhookMessage implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Store the persisted webhook delivery to send when the queue runs this job.
     *
     * Create a new job instance.
     *
     * @param WebhookMessage $message Webhook message record to pass to the sender.
     */
    public function __construct(
        private WebhookMessage $message
    ) {}

    /**
     * Hand the queued webhook message to the configured webhook sender.
     *
     * Execute the job.
     *
     * @return void No value; any delivery work is performed by the sender.
     */
    public function handle(): void
    {
        Log::debug(sprintf('Now handling webhook message #%d', $this->message->id));
        // send job!
        $sender = app(WebhookSenderInterface::class);
        $sender->setMessage($this->message);
        $sender->send();
    }
}
