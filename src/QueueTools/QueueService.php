<?php

/**
 * QueueService.php
 *
 * @date      29.11.2021
 * @author    Pascal Paulis <pascal.paulis@baywa-re.com>
 * @file      QueueService.php
 * @copyright Copyright (c) BayWa r.e. - All rights reserved
 * @license   Unauthorized copying of this source code, via any medium is strictly
 *            prohibited, proprietary and confidential.
 */

namespace BayWaReLusy\QueueTools;

use BayWaReLusy\QueueTools\Adapter\PollingQueueAdapterInterface;
use BayWaReLusy\QueueTools\Adapter\QueueAdapterInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class QueueService
 *
 * @package     BayWaReLusy
 * @subpackage  Tools
 * @author      Pascal Paulis <pascal.paulis@baywa-re.com>
 * @copyright   Copyright (c) BayWa r.e. - All rights reserved
 * @license     Unauthorized copying of this source code, via any medium is strictly
 *              prohibited, proprietary and confidential.
 */
class QueueService
{
    /**
     * @param QueueAdapterInterface $adapter
     */
    public function __construct(
        protected QueueAdapterInterface $adapter
    ) {
    }

    protected ?OutputInterface $output = null;

    /**
     * Set the adapter.
     *
     * @param QueueAdapterInterface $adapter The adapter.
     * @return $this Provides a fluent interface.
     */
    public function setAdapter(QueueAdapterInterface $adapter): static
    {
        $this->adapter = $adapter;
        return $this;
    }

    /**
     * Return the adapter.
     *
     * @return QueueAdapterInterface The adapter.
     */
    public function getAdapter(): QueueAdapterInterface
    {
        return $this->adapter;
    }

    /**
     * @param OutputInterface $output
     * @return QueueService
     */
    public function setOutput(OutputInterface $output): QueueService
    {
        $this->output = $output;
        return $this;
    }

    /**
     * Send a message.
     *
     * @param string $queueUrl
     * @param string $messageBody
     * @param string|null $messageGroupId In case of a FIFO queue, messages can be grouped
     * @param string|null $messageDeduplicationId In case of a FIFO queue, a deduplication ID can be provided
     * @param int|null $delaySeconds
     * @return QueueService Fluent interface
     * @throws QueueException
     */
    public function sendMessage(
        string $queueUrl,
        string $messageBody,
        ?string $messageGroupId = null,
        ?string $messageDeduplicationId = null,
        ?int $delaySeconds = null,
    ): static {
        // Check first if we are running in a console
        $this->output?->writeln((new \DateTime())->format('[c] ') . "Sending a message on $queueUrl ...");

        $this->getAdapter()->sendMessage(
            $queueUrl,
            $messageBody,
            $messageGroupId,
            $messageDeduplicationId,
            $delaySeconds
        );

        return $this;
    }

    /**
     * Send multiple messages in a batch request.
     *
     * @param string $queueUrl
     * @param string[] $messageBodies
     * @param string|null $messageGroupId In case of a FIFO queue, messages can be grouped
     * @param string|null $messageDeduplicationId In case of a FIFO queue, a deduplication ID can be provided
     * @param int|null $delaySeconds
     * @return QueueService Fluent interface
     * @throws QueueException
     */
    public function sendMessages(
        string $queueUrl,
        array $messageBodies,
        ?string $messageGroupId = null,
        ?string $messageDeduplicationId = null,
        ?int $delaySeconds = null,
    ): static {
        // Check first if we are running in a console
        $this->output?->writeln((new \DateTime())->format('[c] ') . "Sending messages on $queueUrl ...");

        $this->getAdapter()->sendMessages(
            $queueUrl,
            $messageBodies,
            $messageGroupId,
            $messageDeduplicationId,
            $delaySeconds
        );

        return $this;
    }

    /**
     * Receive a message from the given queue.
     *
     * @param string $queueUrl
     * @return Message|null
     * @throws \Exception
     */
    public function receiveMessage(string $queueUrl): ?Message
    {
        // Check first if we are running in a console
        $this->output?->writeln((new \DateTime())->format('[c] ') . "Checking queue for messages on $queueUrl ...");

        $adapter = $this->getAdapter();

        if ($adapter instanceof PollingQueueAdapterInterface) {
            return $adapter->receiveMessage($queueUrl);
        }

        throw new \Exception(sprintf("The queue '%s' is not a polling-type queue.", $queueUrl));
    }

    /**
     * Delete the given message.
     *
     * @param string $queueUrl
     * @param Message $message
     * @return QueueService Fluent interface
     */
    public function deleteMessage(string $queueUrl, Message $message): static
    {
        // Check first if we are running in a console
        $this->output?->writeln(
            sprintf(
                "[%s] Deleting message %s on queue %s ...",
                (new \DateTime())->format('c'),
                $message->getReceiptHandle(),
                $queueUrl
            )
        );

        $this->getAdapter()->deleteMessage($queueUrl, $message);

        return $this;
    }

    /**
     * Set the visibility timeout of a message to $visibilityTimeout seconds starting this call
     * @param string $queueUrl
     * @param Message $message
     * @param int $visibilityTimeout
     * @return $this
     */
    public function changeMessageVisibility(
        string $queueUrl,
        Message $message,
        int $visibilityTimeout
    ): static {
        if ($this->output) {
            $this->output->writeln(
                sprintf(
                    "[%s] Change message %s visibility on queue %s for %s seconds",
                    (new \DateTime())->format('c'),
                    $message->getReceiptHandle(),
                    $queueUrl,
                    $visibilityTimeout
                )
            );
        }

        $this->getAdapter()->changeMessageVisibility($queueUrl, $message, $visibilityTimeout);

        return $this;
    }
}
