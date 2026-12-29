<?php
/**
 * app/Controllers/MealLogController.php
 * CRUD de l'entité « Journal des repas » (table meal_logs).
 *   - Front Office : l'utilisateur gère SON journal (jamais celui des autres : filtre user_id partout).
 *   - Back Office  : l'administrateur gère tous les repas.
 *
 * La liste est construite par JOINTURE avec le profil nutritionnel (même user_id) afin d'afficher
 * la part de l'objectif calorique journalier que représente chaque repas.
 *
 * Règles métier simples :
 *   R1  date/heure valide, non future et pas plus ancienne que 30 jours ;
 *   R2  calories entre 0 et 3000 kcal par repas ;
 *   R3  au plus 1 petit-déjeuner, 1 déjeuner et 1 dîner par jour (4 collations maximum) ;
 *   R4  types de repas et d'aliments restreints aux listes autorisées.
 * Règles avancées (avertissements après l'enregistrement, sans bloquer la saisie) :
 *   R5  aliment incompatible avec le régime du profil (ex. viande pour un végétarien) ;
 *   R6  total de la journée supérieur à l'objectif calorique.
 */
class MealLogController extends Controller
{
    private const PER_PAGE = 10;
    private const MAX_AGE_DAYS = 30;
    private const MAX_SNACKS = 4;

    /** Aliments incompatibles par régime (règle avancée R5). */
    private const DIET_CONFLICTS = [
        'vegetarian' => ['meat', 'fish'],
        'vegan'      => ['meat', 'fish', 'eggs', 'dairy'],
        'gluten_free' => ['cereals'],
        'lactose_free' => ['dairy'],
        'keto'       => ['cereals', 'sweets'],
    ];

    // ==============================================================
    // FRONT OFFICE
    // ==============================================================

    public function index(): void
    {
        $uid  = Auth::id();
        $date = $this->validDate($_GET['date'] ?? '');
        $type = isset(MealLogModel::MEAL_TYPES[$_GET['meal_type'] ?? '']) ? $_GET['meal_type'] : '';

        $where  = ['m.user_id = ?'];
        $params = [$uid];
        if ($date !== '') {
            $where[]  = 'm.eaten_at >= ? AND m.eaten_at < ?';
            $params[] = $date . ' 00:00:00';
            $params[] = date('Y-m-d 00:00:00', strtotime($date . ' +1 day'));
        }
        if ($type !== '') {
            $where[]  = 'm.meal_type = ?';
            $params[] = $type;
        }
        $clause = implode(' AND ', $where);

        $total      = (int) $this->fetchValue("SELECT COUNT(*) FROM meal_logs m WHERE $clause", $params);
        $pagination = Pagination::make($total, (int) ($_GET['page'] ?? 1), self::PER_PAGE);

        // JOINTURE meal_logs et nutritional_profiles (objectif calorique de l'utilisateur)
        $rows = $this->fetchRows(
            "SELECT m.*, p.calories_per_day
               FROM meal_logs m LEFT JOIN nutritional_profiles p ON p.user_id = m.user_id
              WHERE $clause ORDER BY m.eaten_at DESC, m.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$pagination['perPage'], $pagination['offset']])
        );

        $this->render('nutrition/meals', [
            'title'       => 'Mon journal des repas',
            'currentPage' => 'nutrition.meals',
            'rows'        => $rows,
            'pagination'  => $pagination,
            'filters'     => ['date' => $date, 'meal_type' => $type],
            'dayTotal'    => $date !== '' ? $this->dayTotal($uid, $date) : null,
        ]);
    }

    /** Export du journal personnel, ouvrable dans Excel. */
    public function export(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mes-repas-' . date('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        // Une cellule qui commence par = + - @ serait lue comme une formule par Excel.
        $safe = static fn (?string $v): string => preg_match('/^[=+\\-@]/', (string) $v) ? "'" . $v : (string) $v;
        $out  = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Date', 'Repas', 'Aliment', 'Type', 'Calories', 'Notes'], ';', '"', '');
        foreach ($this->fetchRows('SELECT * FROM meal_logs WHERE user_id = ? ORDER BY eaten_at DESC, id DESC', [Auth::id()]) as $m) {
            fputcsv($out, [date('d/m/Y H:i', strtotime($m['eaten_at'])), MealLogModel::MEAL_TYPES[$m['meal_type']] ?? '', $safe($m['food_name']),
                MealLogModel::FOOD_TYPES[$m['food_type']] ?? '', $m['total_calories'], $safe($m['notes'])], ';', '"', '');
        }
        exit;
    }

    public function create(): void
    {
        $uid    = Auth::id();
        $errors = [];
        $old    = $this->defaults(null);

        if ($this->isPost()) {
            $old = $this->collect($_POST);
            $v   = $this->validate($_POST, $uid, 0);
            if (!$v->fails()) {
                $meal = new MealLogModel();
                $meal->setUserId($uid);
                $this->hydrate($meal, $old);
                $this->insert($meal);
                $this->flashWarnings($meal);
                flash('success', 'Repas ajouté à votre journal.');
                $this->redirect('nutrition.meals');
            }
            $errors = $v->errors();
        }

        $this->render('nutrition/meal_form', [
            'title' => 'Ajouter un repas', 'currentPage' => 'nutrition.meals',
            'meal' => null, 'errors' => $errors, 'old' => $old,
        ]);
    }

    public function edit(): void
    {
        $uid  = Auth::id();
        $meal = $this->findById($this->id(), $uid);   // ← un utilisateur ne peut modifier que SES repas
        if (!$meal) {
            $this->notFound();
        }
        $errors = [];
        $old    = $this->defaults($meal);

        if ($this->isPost()) {
            $old = $this->collect($_POST);
            $v   = $this->validate($_POST, $uid, $meal->getId());
            if (!$v->fails()) {
                $this->hydrate($meal, $old);
                $this->update($meal);
                $this->flashWarnings($meal);
                flash('success', 'Repas mis à jour.');
                $this->redirect('nutrition.meals');
            }
            $errors = $v->errors();
        }

        $this->render('nutrition/meal_form', [
            'title' => 'Modifier le repas', 'currentPage' => 'nutrition.meals',
            'meal' => $meal, 'errors' => $errors, 'old' => $old,
        ]);
    }

    public function delete(): void
    {
        $meal = $this->findById($this->id(), Auth::id());
        if (!$meal) {
            $this->notFound();
        }
        $this->query('DELETE FROM meal_logs WHERE id = ? AND user_id = ?', [$meal->getId(), Auth::id()]);
        flash('success', 'Repas supprimé.');
        $this->redirect('nutrition.meals');
    }

    // ==============================================================
    // BACK OFFICE (administrateur)
    // ==============================================================

    public function adminIndex(): void
    {
        $q    = trim((string) ($_GET['q'] ?? ''));
        $date = $this->validDate($_GET['date'] ?? '');
        $type = isset(MealLogModel::MEAL_TYPES[$_GET['meal_type'] ?? '']) ? $_GET['meal_type'] : '';

        $where  = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[]  = '(u.username LIKE ? OR u.full_name LIKE ? OR m.food_name LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        if ($date !== '') {
            $where[]  = 'm.eaten_at >= ? AND m.eaten_at < ?';
            $params[] = $date . ' 00:00:00';
            $params[] = date('Y-m-d 00:00:00', strtotime($date . ' +1 day'));
        }
        if ($type !== '') {
            $where[]  = 'm.meal_type = ?';
            $params[] = $type;
        }
        $clause = implode(' AND ', $where);

        $total      = (int) $this->fetchValue("SELECT COUNT(*) FROM meal_logs m JOIN users u ON u.id = m.user_id WHERE $clause", $params);
        $pagination = Pagination::make($total, (int) ($_GET['page'] ?? 1), self::PER_PAGE);

        $rows = $this->fetchRows(
            "SELECT m.*, u.username, COALESCE(NULLIF(u.full_name, ''), u.username) AS display_name, p.calories_per_day, p.diet
               FROM meal_logs m
               JOIN users u ON u.id = m.user_id
               LEFT JOIN nutritional_profiles p ON p.user_id = m.user_id
              WHERE $clause ORDER BY m.eaten_at DESC, m.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$pagination['perPage'], $pagination['offset']])
        );

        $this->render('nutrition/meals', [
            'title'       => 'Journal des repas',
            'currentPage' => 'admin.nutrition.meals',
            'breadcrumb'  => [['Nutrition', null], ['Journal des repas', null]],
            'rows'        => $rows,
            'pagination'  => $pagination,
            'filters'     => ['q' => $q, 'date' => $date, 'meal_type' => $type],
        ], 'back');
    }

    public function adminCreate(): void
    {
        $errors = [];
        $old    = $this->defaults(null) + ['user_id' => ''];

        if ($this->isPost()) {
            $old = $this->collect($_POST) + ['user_id' => trim((string) ($_POST['user_id'] ?? ''))];
            $uid = (int) $old['user_id'];
            $v   = $this->validate($_POST, $uid, 0);
            $v->field('user_id', 'Utilisateur')->required()->int(1);
            if (!$v->fails() && !$this->fetchRow('SELECT id FROM users WHERE id = ?', [$uid])) {
                $v->addError('user_id', 'Utilisateur introuvable.');
            }
            if (!$v->fails()) {
                $meal = new MealLogModel();
                $meal->setUserId($uid);
                $this->hydrate($meal, $old);
                $this->insert($meal);
                flash('success', 'Repas ajouté.');
                $this->redirect('admin.nutrition.meals');
            }
            $errors = $v->errors();
        }

        $this->render('nutrition/meal_form', [
            'title' => 'Nouveau repas', 'currentPage' => 'admin.nutrition.meals',
            'breadcrumb' => [['Nutrition', null], ['Journal des repas', 'admin.nutrition.meals'], ['Nouveau', null]],
            'meal' => null, 'users' => $this->allUsers(), 'errors' => $errors, 'old' => $old,
        ], 'back');
    }

    public function adminEdit(): void
    {
        $meal = $this->findById($this->id());
        if (!$meal) {
            $this->notFound();
        }
        $errors = [];
        $old    = $this->defaults($meal);

        if ($this->isPost()) {
            $old = $this->collect($_POST);
            $v   = $this->validate($_POST, $meal->getUserId(), $meal->getId());
            if (!$v->fails()) {
                $this->hydrate($meal, $old);
                $this->update($meal);
                flash('success', 'Repas mis à jour.');
                $this->redirect('admin.nutrition.meals');
            }
            $errors = $v->errors();
        }

        $this->render('nutrition/meal_form', [
            'title' => 'Modifier le repas', 'currentPage' => 'admin.nutrition.meals',
            'breadcrumb' => [['Nutrition', null], ['Journal des repas', 'admin.nutrition.meals'], ['Modifier', null]],
            'meal' => $meal,
            'owner' => $this->fetchRow("SELECT COALESCE(NULLIF(full_name, ''), username) AS display_name FROM users WHERE id = ?", [$meal->getUserId()]),
            'errors' => $errors, 'old' => $old,
        ], 'back');
    }

    public function adminDelete(): void
    {
        $meal = $this->findById($this->id());
        if (!$meal) {
            $this->notFound();
        }
        $this->query('DELETE FROM meal_logs WHERE id = ?', [$meal->getId()]);
        flash('success', 'Repas supprimé.');
        $this->redirect('admin.nutrition.meals');
    }

    // ==============================================================
    // VALIDATION + RÈGLES MÉTIER SIMPLES
    // ==============================================================

    private function validate(array $data, int $userId, int $excludeId): Validator
    {
        $v = new Validator($data);
        $v->field('eaten_at', 'Date et heure')->required()
          ->date('Y-m-d\TH:i', 'Date et heure invalides.')
          ->notFuture('Y-m-d\TH:i', 'La date du repas ne peut pas être dans le futur.');                   // R1
        $v->field('meal_type', 'Type de repas')->required()->in(array_keys(MealLogModel::MEAL_TYPES), 'Type de repas non autorisé.');   // R4
        $v->field('food_type', "Type d'aliment")->required()->in(array_keys(MealLogModel::FOOD_TYPES), "Type d'aliment non autorisé."); // R4
        $v->field('food_name', 'Aliment consommé')->required()->min(2)->max(120);
        $v->field('total_calories', 'Total de calories')->required()
          ->int(0, MealLogModel::MAX_CALORIES_PER_MEAL, 'Les calories d\'un repas doivent être comprises entre 0 et ' . MealLogModel::MAX_CALORIES_PER_MEAL . ' kcal.'); // R2
        $v->field('notes', 'Notes')->optional()->max(500);

        // R1 : pas plus de 30 jours dans le passé
        if (!isset($v->errors()['eaten_at'])) {
            $ts = strtotime(str_replace('T', ' ', $v->value('eaten_at')));
            if ($ts < strtotime('-' . self::MAX_AGE_DAYS . ' days')) {
                $v->addError('eaten_at', 'Vous ne pouvez saisir que les ' . self::MAX_AGE_DAYS . ' derniers jours.');
            }
        }

        // R3 : un seul petit-déjeuner / déjeuner / dîner par jour, 4 collations maximum
        if (!$v->fails() && $userId > 0) {
            $day   = date('Y-m-d', strtotime(str_replace('T', ' ', $v->value('eaten_at'))));
            $count = $this->countSameTypeThatDay($userId, $day, $v->value('meal_type'), $excludeId);
            $limit = $v->value('meal_type') === 'snack' ? self::MAX_SNACKS : 1;
            if ($count >= $limit) {
                $v->addError('meal_type', $limit === 1
                    ? 'Un « ' . MealLogModel::MEAL_TYPES[$v->value('meal_type')] . ' » est déjà enregistré pour cette journée.'
                    : 'Maximum ' . $limit . ' collations par jour.');
            }
        }
        return $v;
    }

    private function collect(array $post): array
    {
        $keys = ['eaten_at', 'meal_type', 'food_type', 'food_name', 'total_calories', 'notes'];
        $out  = [];
        foreach ($keys as $k) {
            $out[$k] = trim((string) ($post[$k] ?? ''));
        }
        return $out;
    }

    private function defaults(?MealLogModel $m): array
    {
        if (!$m) {
            return ['eaten_at' => date('Y-m-d\TH:i'), 'meal_type' => 'lunch', 'food_type' => 'other',
                    'food_name' => '', 'total_calories' => '', 'notes' => ''];
        }
        return [
            'eaten_at'       => date('Y-m-d\TH:i', strtotime($m->getEatenAt())),
            'meal_type'      => $m->getMealType(),
            'food_type'      => $m->getFoodType(),
            'food_name'      => $m->getFoodName(),
            'total_calories' => (string) $m->getTotalCalories(),
            'notes'          => (string) $m->getNotes(),
        ];
    }

    private function hydrate(MealLogModel $m, array $d): void
    {
        $m->setEatenAt(date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $d['eaten_at']))));
        $m->setMealType($d['meal_type']);
        $m->setFoodType($d['food_type']);
        $m->setFoodName($d['food_name']);
        $m->setTotalCalories((int) $d['total_calories']);
        $m->setNotes($d['notes'] !== '' ? $d['notes'] : null);
    }

    // ==============================================================
    // RÈGLES AVANCÉES : avertissements R5 et R6 (profil et journal)
    // ==============================================================

    private function flashWarnings(MealLogModel $meal): void
    {
        $profile = $this->fetchRow('SELECT diet, calories_per_day FROM nutritional_profiles WHERE user_id = ?', [$meal->getUserId()]);
        if (!$profile) {
            return;
        }

        // R5 : compatibilité aliment / régime
        if (in_array($meal->getFoodType(), self::DIET_CONFLICTS[$profile['diet']] ?? [], true)) {
            flash('warning', sprintf(
                '« %s » (%s) n\'est pas compatible avec votre régime « %s ».',
                $meal->getFoodName(),
                MealLogModel::FOOD_TYPES[$meal->getFoodType()],
                NutritionalProfileModel::DIETS[$profile['diet']] ?? $profile['diet']
            ));
        }

        // R6 : dépassement de l'objectif calorique de la journée
        $day   = date('Y-m-d', strtotime($meal->getEatenAt()));
        $total = $this->dayTotal($meal->getUserId(), $day);
        if ($total > (int) $profile['calories_per_day']) {
            flash('warning', sprintf(
                'Objectif dépassé pour le %s : %d kcal consommées pour un objectif de %d kcal (+%d).',
                date('d/m/Y', strtotime($day)), $total, $profile['calories_per_day'], $total - (int) $profile['calories_per_day']
            ));
        }
    }

    // ==============================================================
    // DATA ACCESS (PDO : requêtes préparées uniquement)
    // ==============================================================

    private function findById(int $id, ?int $userId = null): ?MealLogModel
    {
        if ($id <= 0) {
            return null;
        }
        $row = $userId === null
            ? $this->fetchRow('SELECT * FROM meal_logs WHERE id = ?', [$id])
            : $this->fetchRow('SELECT * FROM meal_logs WHERE id = ? AND user_id = ?', [$id, $userId]);
        return $row ? MealLogModel::fromArray($row) : null;
    }

    private function insert(MealLogModel $m): void
    {
        $this->query(
            'INSERT INTO meal_logs (user_id, eaten_at, meal_type, food_type, food_name, total_calories, notes) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$m->getUserId(), $m->getEatenAt(), $m->getMealType(), $m->getFoodType(), $m->getFoodName(), $m->getTotalCalories(), $m->getNotes()]
        );
    }

    private function update(MealLogModel $m): void
    {
        $this->query(
            'UPDATE meal_logs SET eaten_at = ?, meal_type = ?, food_type = ?, food_name = ?, total_calories = ?, notes = ? WHERE id = ?',
            [$m->getEatenAt(), $m->getMealType(), $m->getFoodType(), $m->getFoodName(), $m->getTotalCalories(), $m->getNotes(), $m->getId()]
        );
    }

    private function countSameTypeThatDay(int $userId, string $day, string $mealType, int $excludeId): int
    {
        return (int) $this->fetchValue(
            'SELECT COUNT(*) FROM meal_logs WHERE user_id = ? AND meal_type = ? AND eaten_at >= ? AND eaten_at < ? AND id <> ?',
            [$userId, $mealType, $day . ' 00:00:00', date('Y-m-d 00:00:00', strtotime($day . ' +1 day')), $excludeId]
        );
    }

    private function dayTotal(int $userId, string $day): int
    {
        return (int) $this->fetchValue(
            'SELECT COALESCE(SUM(total_calories), 0) FROM meal_logs WHERE user_id = ? AND eaten_at >= ? AND eaten_at < ?',
            [$userId, $day . ' 00:00:00', date('Y-m-d 00:00:00', strtotime($day . ' +1 day'))]
        );
    }

    private function allUsers(): array
    {
        return $this->fetchRows("SELECT id, COALESCE(NULLIF(full_name, ''), username) AS display_name, email FROM users ORDER BY display_name");
    }

    /** Date Y-m-d valide ou chaîne vide (filtre GET). */
    private function validDate($value): string
    {
        $value = (string) $value;
        $d = DateTime::createFromFormat('Y-m-d', $value);
        return ($d && $d->format('Y-m-d') === $value) ? $value : '';
    }
}
