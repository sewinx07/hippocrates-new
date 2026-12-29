<?php
declare(strict_types=1);

require_once __DIR__ . '/SmsService.php';
require_once __DIR__ . '/../models/ArticleModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/SubscriptionModel.php';

/**
 * Qui reçoit quel SMS, selon le changement de statut d'un article :
 *  - soumis (pending)  -> les administrateurs
 *  - publié            -> l'auteur + les abonnés de la catégorie
 *  - rejeté            -> l'auteur
 * La personne qui fait l'action ne reçoit pas de SMS pour sa propre action.
 */
class NotificationService
{
    private SmsService $sms;

    public function __construct()
    {
        $this->sms = new SmsService();
    }

    public function onStatusChange(ArticleModel $article, string $previousStatus, int $actorId): void
    {
        $status = $article->getStatus();
        if ($status === $previousStatus) {
            return;
        }
        try {
            $title = '"' . mb_substr($article->getTitle(), 0, 60) . '"';
            if ($status === 'pending') {
                foreach (UserModel::findAdminsWithPhone() as $admin) {
                    if ($admin['id'] !== $actorId) {
                        $this->sms->send($admin['id'], $admin['phone'], 'Hippocrates : un article attend votre validation ' . $title . '.');
                    }
                }
            } elseif ($status === 'published') {
                $author = UserModel::findById($article->getAuthorId());
                if ($author !== null && $author->getPhone() !== null && $author->getId() !== $actorId) {
                    $this->sms->send($author->getId(), $author->getPhone(), 'Hippocrates : votre article ' . $title . ' est publié.');
                }
                foreach (SubscriptionModel::subscribersWithPhone($article->getCategoryId()) as $subscriber) {
                    if ($subscriber['id'] !== $article->getAuthorId()) {
                        $this->sms->send($subscriber['id'], $subscriber['phone'],
                            'Hippocrates : nouvel article en ' . $article->getCategoryName() . ' ' . $title . '.');
                    }
                }
            } elseif ($status === 'rejected') {
                $author = UserModel::findById($article->getAuthorId());
                if ($author !== null && $author->getPhone() !== null && $author->getId() !== $actorId) {
                    $this->sms->send($author->getId(), $author->getPhone(), 'Hippocrates : votre article ' . $title . ' a été rejeté.');
                }
            }
        } catch (Throwable $e) {
            // Une notification ne doit jamais faire échouer l'action principale.
        }
    }
}
