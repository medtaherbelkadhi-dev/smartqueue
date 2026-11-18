<?php

namespace App\Twig;

use App\Entity\Notification;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Security $security
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'unread_notifications_count',
                [$this, 'getUnreadCount']
            ),
        ];
    }

    public function getUnreadCount(): int
    {
        $user = $this->security->getUser();

        if (!$user) {
            return 0;
        }

        return $this->entityManager
            ->getRepository(Notification::class)
            ->count([
                'user' => $user,
                'isRead' => false,
            ]);
    }
}
