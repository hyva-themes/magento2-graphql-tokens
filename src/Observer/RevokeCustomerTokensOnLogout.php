<?php
/**
 * Hyvä Themes - https://hyva.io
 * Copyright © Hyvä Themes. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Hyva\GraphqlTokens\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Integration\Model\ResourceModel\Oauth\Token\CollectionFactory as TokenCollectionFactory;
use Psr\Log\LoggerInterface;

/**
 * Revokes the customer API tokens when the customer logs out.
 *
 * The customer section data contains a customer token (signin_token), which is stored in localStorage.
 * Logging out clears the section data, but not the token itself, so a copy of it would keep working
 * until it expires. The token service revokes all tokens of the customer, so this also revokes tokens
 * that are used in other browsers or by other API clients of the customer.
 */
class RevokeCustomerTokensOnLogout implements ObserverInterface
{
    /**
     * @var CustomerTokenServiceInterface
     */
    private $customerTokenService;

    /**
     * @var TokenCollectionFactory
     */
    private $tokenCollectionFactory;

    /**
     * @var LoggerInterface
     */
    private $logger;

    public function __construct(
        CustomerTokenServiceInterface $customerTokenService,
        TokenCollectionFactory $tokenCollectionFactory,
        LoggerInterface $logger
    ) {
        $this->customerTokenService = $customerTokenService;
        $this->tokenCollectionFactory = $tokenCollectionFactory;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        // Core passes the customer model, which doesn't implement CustomerInterface. Other code can dispatch the
        // event with any payload, and that must not break the logout.
        $customer = $observer->getEvent()->getData('customer');
        try {
            $customerId = is_callable([$customer, 'getId']) ? (int) $customer->getId() : 0;
        } catch (\Throwable $exception) {
            $customerId = 0;
        }
        if (!$customerId) {
            return;
        }

        try {
            $this->customerTokenService->revokeCustomerAccessToken($customerId);
        } catch (LocalizedException $exception) {
            // Before Magento 2.4.4, the token service throws this exception when there is nothing to revoke.
            if ($exception->getRawMessage() !== 'This customer has no tokens.') {
                $this->logRevocationFailure($customerId, $exception);
            }
        } catch (\Throwable $exception) {
            $this->logRevocationFailure($customerId, $exception);
        }

        try {
            $this->deleteOpaqueTokens($customerId);
        } catch (\Throwable $exception) {
            $message = 'Hyva_GraphqlTokens: the stored tokens of customer %d could not be deleted on logout';
            $this->logger->error(sprintf($message, $customerId), ['exception' => $exception]);
        }
    }

    /**
     * Delete the opaque tokens that are stored for the customer.
     *
     * With JWT tokens, revoking doesn't delete stored opaque tokens, for example the ones stored before an
     * upgrade to Magento 2.4.4. They are rejected after the revocation, but the section data plugin would keep
     * reusing them instead of issuing a new token, so the customer would get a token that doesn't work.
     */
    private function deleteOpaqueTokens(int $customerId): void
    {
        $tokenCollection = $this->tokenCollectionFactory->create();
        $tokenCollection->addFilterByCustomerId($customerId);
        foreach ($tokenCollection as $token) {
            $token->delete();
        }
    }

    private function logRevocationFailure(int $customerId, \Throwable $exception): void
    {
        // Don't prevent the logout, but leave a trace that the tokens may still be valid.
        $this->logger->critical(
            sprintf('Hyva_GraphqlTokens: the API tokens of customer %d could not be revoked on logout', $customerId),
            ['exception' => $exception]
        );
    }
}
