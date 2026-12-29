<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../models/FavoriteModel.php';
require_once __DIR__ . '/../models/SubscriptionModel.php';
require_once __DIR__ . '/../services/SmsService.php';

/** Profil de l'utilisateur : numéro de téléphone et catégories suivies (alertes SMS). */
class UserController extends BaseController
{
    public function showProfile(array $errors = [], ?string $oldPhone = null): void
    {
        AuthController::requireAuth();
        $user = UserModel::findById($this->currentUserId());
        if ($user === null) {
            $this->redirect('articles');
        }
        $this->render('front/profile', [
            'user'          => $user,
            'phoneValue'    => $oldPhone ?? (string) $user->getPhone(),
            'errors'        => $errors,
            'categories'    => CategoryModel::findAll(true),
            'subscribedIds' => SubscriptionModel::categoryIdsForUser($user->getId()),
            'favoriteCount' => FavoriteModel::countForUser($user->getId()),
            'pageTitle'     => 'Mes alertes',
        ]);
    }

    public function saveProfile(): void
    {
        AuthController::requireAuth();
        $this->requirePost();
        $this->requireCsrfOrDie();

        $raw = trim((string) ($_POST['phone'] ?? ''));
        $phone = null;
        $errors = [];
        if ($raw !== '') {
            $phone = SmsService::normalizePhone($raw);
            if ($phone === null) {
                $errors[] = 'Numéro de téléphone invalide (ex. 20 123 456 ou +216 20 123 456).';
            }
        }

        $chosen = array_map('intval', (array) ($_POST['categories'] ?? []));
        $valid = [];
        foreach ($chosen as $categoryId) {
            if (CategoryModel::findById($categoryId) !== null) {
                $valid[] = $categoryId;
            }
        }
        if ($valid && $phone === null && !$errors) {
            $errors[] = 'Renseignez un numéro de téléphone pour recevoir les alertes SMS.';
        }

        if ($errors) {
            $this->showProfile($errors, $raw);
            return;
        }
        UserModel::updatePhone($this->currentUserId(), $phone);
        SubscriptionModel::saveForUser($this->currentUserId(), $valid);
        $this->redirect('profile', ['notice' => 'profile_saved']);
    }
}
