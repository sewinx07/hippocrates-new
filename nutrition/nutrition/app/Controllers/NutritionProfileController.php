<?php
/**
 * app/Controllers/NutritionProfileController.php
 * CRUD de l'entité « Profil nutritionnel » (table nutritional_profiles).
 *   - Front Office : chaque utilisateur gère SON profil (créer / modifier / supprimer).
 *   - Back Office  : l'administrateur gère tous les profils.
 *
 * Règles métier :
 *   R1  un seul profil nutritionnel par utilisateur (UNIQUE user_id + contrôle applicatif) ;
 *   R2  objectif et régime restreints aux valeurs autorisées (listes fermées) ;
 *   R3  apport calorique quotidien compris entre 800 et 6000 kcal ;
 *   R4  (avancée) recommandation calorique calculée (Mifflin-St Jeor) à partir du profil santé
 *       (âge, sexe, taille, poids) et ajustée selon l'objectif.
 */
class NutritionProfileController extends Controller
{
    private const PER_PAGE = 10;

    // ==============================================================
    // FRONT OFFICE
    // ==============================================================

    /** Création OU modification du profil de l'utilisateur connecté (un seul profil par utilisateur). */
    public function form(): void
    {
        $uid     = Auth::id();
        $profile = $this->findByUser($uid);
        $errors  = [];
        $old     = $this->defaults($profile);

        if ($this->isPost()) {
            $old = $this->collect($_POST);
            $v   = $this->validate($_POST);

            if (!$v->fails()) {
                $model = $profile ?? new NutritionalProfileModel();
                $model->setUserId($uid);
                $this->hydrate($model, $old);
                $profile ? $this->update($model) : $this->insert($model);

                flash('success', $profile ? 'Votre profil nutritionnel a été mis à jour.' : 'Votre profil nutritionnel a été créé.');
                $this->redirect('nutrition');
            }
            $errors = $v->errors();
        } else {
            // Pré-remplissage depuis la table de recommandations (lien « Utiliser »)
            $obj = (string) ($_GET['objective'] ?? '');
            $cal = filter_var($_GET['calories'] ?? null, FILTER_VALIDATE_INT);
            if (isset(NutritionalProfileModel::OBJECTIVES[$obj]) && $cal !== false) {
                $old['objective']        = $obj;
                $old['calories_per_day'] = (string) $cal;
            }
        }

        $this->render('nutrition/profile_form', [
            'title'           => $profile ? 'Modifier mon profil nutritionnel' : 'Créer mon profil nutritionnel',
            'currentPage'     => 'nutrition',
            'profile'         => $profile,
            'errors'          => $errors,
            'old'             => $old,
            'recommendations' => $this->recommendations($uid),
        ]);
    }

    public function delete(): void
    {
        $this->query('DELETE FROM nutritional_profiles WHERE user_id = ?', [Auth::id()]);
        flash('success', 'Votre profil nutritionnel a été supprimé. Votre journal des repas est conservé.');
        $this->redirect('nutrition');
    }

    // ==============================================================
    // BACK OFFICE (administrateur)
    // ==============================================================

    public function adminIndex(): void
    {
        $q         = trim((string) ($_GET['q'] ?? ''));
        $objective = (string) ($_GET['objective'] ?? '');
        $diet      = (string) ($_GET['diet'] ?? '');

        $where  = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[]  = '(u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        if (isset(NutritionalProfileModel::OBJECTIVES[$objective])) {
            $where[]  = 'p.objective = ?';
            $params[] = $objective;
        }
        if (isset(NutritionalProfileModel::DIETS[$diet])) {
            $where[]  = 'p.diet = ?';
            $params[] = $diet;
        }
        $clause = implode(' AND ', $where);

        $total = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM nutritional_profiles p JOIN users u ON u.id = p.user_id WHERE $clause",
            $params
        );
        $pagination = Pagination::make($total, (int) ($_GET['page'] ?? 1), self::PER_PAGE);

        // JOINTURE profil et utilisateur et journal des repas (nombre de repas saisis)
        $rows = $this->fetchRows(
            "SELECT p.*, u.username, COALESCE(NULLIF(u.full_name, ''), u.username) AS display_name, u.email,
                    (SELECT COUNT(*) FROM meal_logs m WHERE m.user_id = p.user_id) AS meals_count
               FROM nutritional_profiles p JOIN users u ON u.id = p.user_id
              WHERE $clause ORDER BY p.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$pagination['perPage'], $pagination['offset']])
        );

        $this->render('nutrition/profiles', [
            'title'       => 'Profils nutritionnels',
            'currentPage' => 'admin.nutrition.profiles',
            'breadcrumb'  => [['Nutrition', null], ['Profils', null]],
            'rows'        => $rows,
            'pagination'  => $pagination,
            'filters'     => ['q' => $q, 'objective' => $objective, 'diet' => $diet],
        ], 'back');
    }

    public function adminCreate(): void
    {
        $errors = [];
        $old    = $this->defaults(null) + ['user_id' => ''];

        if ($this->isPost()) {
            $old = $this->collect($_POST) + ['user_id' => trim((string) ($_POST['user_id'] ?? ''))];
            $v   = $this->validate($_POST);
            $v->field('user_id', 'Utilisateur')->required()->int(1);

            if (!$v->fails()) {
                $uid = (int) $old['user_id'];
                if (!$this->userExists($uid)) {
                    $v->addError('user_id', 'Utilisateur introuvable.');
                } elseif ($this->findByUser($uid)) {                    // R1
                    $v->addError('user_id', 'Cet utilisateur possède déjà un profil nutritionnel.');
                }
            }
            if (!$v->fails()) {
                $model = new NutritionalProfileModel();
                $model->setUserId((int) $old['user_id']);
                $this->hydrate($model, $old);
                $this->insert($model);
                flash('success', 'Profil nutritionnel créé.');
                $this->redirect('admin.nutrition.profiles');
            }
            $errors = $v->errors();
        }

        $this->render('nutrition/profile_form', [
            'title'       => 'Nouveau profil nutritionnel',
            'currentPage' => 'admin.nutrition.profiles',
            'breadcrumb'  => [['Nutrition', null], ['Profils', 'admin.nutrition.profiles'], ['Nouveau', null]],
            'profile'     => null,
            'users'       => $this->usersWithoutProfile(),
            'errors'      => $errors,
            'old'         => $old,
        ], 'back');
    }

    public function adminEdit(): void
    {
        $profile = $this->findById($this->id());
        if (!$profile) {
            $this->notFound();
        }
        $errors = [];
        $old    = $this->defaults($profile);

        if ($this->isPost()) {
            $old = $this->collect($_POST);
            $v   = $this->validate($_POST);
            if (!$v->fails()) {
                $this->hydrate($profile, $old);
                $this->update($profile);
                flash('success', 'Profil nutritionnel mis à jour.');
                $this->redirect('admin.nutrition.profiles');
            }
            $errors = $v->errors();
        }

        $owner = $this->fetchRow("SELECT COALESCE(NULLIF(full_name, ''), username) AS display_name, email FROM users WHERE id = ?", [$profile->getUserId()]);

        $this->render('nutrition/profile_form', [
            'title'       => 'Modifier le profil nutritionnel',
            'currentPage' => 'admin.nutrition.profiles',
            'breadcrumb'  => [['Nutrition', null], ['Profils', 'admin.nutrition.profiles'], ['Modifier', null]],
            'profile'     => $profile,
            'owner'       => $owner,
            'errors'      => $errors,
            'old'         => $old,
        ], 'back');
    }

    public function adminDelete(): void
    {
        $id = $this->id();
        if (!$this->findById($id)) {
            $this->notFound();
        }
        $this->query('DELETE FROM nutritional_profiles WHERE id = ?', [$id]);
        flash('success', 'Profil nutritionnel supprimé.');
        $this->redirect('admin.nutrition.profiles');
    }

    // ==============================================================
    // VALIDATION (PHP) - la même logique est dupliquée côté navigateur (validation.js)
    // ==============================================================

    private function validate(array $data): Validator
    {
        $v = new Validator($data);
        $v->field('objective', 'Objectif')->required()->in(array_keys(NutritionalProfileModel::OBJECTIVES), 'Objectif non autorisé.');
        $v->field('diet', 'Régime alimentaire')->required()->in(array_keys(NutritionalProfileModel::DIETS), 'Régime non autorisé.');
        $v->field('calories_per_day', 'Calories par jour')->required()
          ->int(NutritionalProfileModel::MIN_CALORIES, NutritionalProfileModel::MAX_CALORIES,
                'Les calories par jour doivent être comprises entre ' . NutritionalProfileModel::MIN_CALORIES . ' et ' . NutritionalProfileModel::MAX_CALORIES . ' kcal.');
        return $v;
    }

    private function collect(array $post): array
    {
        return [
            'objective'        => trim((string) ($post['objective'] ?? '')),
            'diet'             => trim((string) ($post['diet'] ?? '')),
            'calories_per_day' => trim((string) ($post['calories_per_day'] ?? '')),
        ];
    }

    private function defaults(?NutritionalProfileModel $p): array
    {
        return [
            'objective'        => $p ? $p->getObjective() : 'maintenance',
            'diet'             => $p ? $p->getDiet() : 'omnivore',
            'calories_per_day' => $p ? (string) $p->getCaloriesPerDay() : '2000',
        ];
    }

    private function hydrate(NutritionalProfileModel $m, array $data): void
    {
        $m->setObjective($data['objective']);
        $m->setDiet($data['diet']);
        $m->setCaloriesPerDay((int) $data['calories_per_day']);
    }

    // ==============================================================
    // RÈGLE AVANCÉE R4 : recommandation calorique
    // ==============================================================

    /**
     * Besoins estimés par objectif (kcal/j), calculés avec l'équation de Mifflin-St Jeor
     * (métabolisme de base) × 1,375 (activité légère), puis ajustés selon l'objectif.
     * Retourne null si le profil santé est incomplet (âge, sexe, taille, poids).
     * Le profil santé est rempli dans le module « Profil santé ». Son absence ne bloque rien.
     */
    private function recommendations(int $userId): ?array
    {
        try {
            $h = $this->fetchRow('SELECT birthdate, genre, height_cm, weight_kg FROM health_profiles WHERE userid = ?', [$userId]);
        } catch (PDOException $e) {
            return null;
        }
        if (!$h || !$h['birthdate'] || !$h['genre'] || !$h['height_cm'] || !$h['weight_kg']) {
            return null;
        }

        $age = (int) date_diff(date_create($h['birthdate']), date_create('today'))->y;
        $bmr = 10 * (float) $h['weight_kg'] + 6.25 * (float) $h['height_cm'] - 5 * $age;
        $bmr += match ($h['genre']) { 'male' => 5, 'female' => -161, default => -78 };
        $tdee = $bmr * 1.375;

        $adjust = [
            'weight_loss' => -500, 'muscle_gain' => 350, 'maintenance' => 0,
            'heart_health' => -100, 'diabetes_control' => -150, 'general_wellbeing' => 0,
        ];
        $result = [];
        foreach ($adjust as $objective => $delta) {
            $kcal = (int) (round(($tdee + $delta) / 50) * 50);
            $result[$objective] = max(1200, min(4000, $kcal));
        }
        return $result;
    }

    // ==============================================================
    // DATA ACCESS (PDO : requêtes préparées uniquement)
    // ==============================================================

    private function findByUser(int $userId): ?NutritionalProfileModel
    {
        $row = $this->fetchRow('SELECT * FROM nutritional_profiles WHERE user_id = ?', [$userId]);
        return $row ? NutritionalProfileModel::fromArray($row) : null;
    }

    private function findById(int $id): ?NutritionalProfileModel
    {
        $row = $id > 0 ? $this->fetchRow('SELECT * FROM nutritional_profiles WHERE id = ?', [$id]) : null;
        return $row ? NutritionalProfileModel::fromArray($row) : null;
    }

    private function userExists(int $id): bool
    {
        return (bool) $this->fetchRow('SELECT id FROM users WHERE id = ?', [$id]);
    }

    private function usersWithoutProfile(): array
    {
        return $this->fetchRows(
            "SELECT u.id, COALESCE(NULLIF(u.full_name, ''), u.username) AS display_name, u.email FROM users u
              WHERE NOT EXISTS (SELECT 1 FROM nutritional_profiles p WHERE p.user_id = u.id)
              ORDER BY display_name"
        );
    }

    private function insert(NutritionalProfileModel $m): void
    {
        $this->query(
            'INSERT INTO nutritional_profiles (user_id, objective, diet, calories_per_day) VALUES (?, ?, ?, ?)',
            [$m->getUserId(), $m->getObjective(), $m->getDiet(), $m->getCaloriesPerDay()]
        );
    }

    private function update(NutritionalProfileModel $m): void
    {
        $this->query(
            'UPDATE nutritional_profiles SET objective = ?, diet = ?, calories_per_day = ?, updated_at = ? WHERE id = ?',
            [$m->getObjective(), $m->getDiet(), $m->getCaloriesPerDay(), $this->now(), $m->getId()]
        );
    }
}
