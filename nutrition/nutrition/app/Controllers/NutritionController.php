<?php
/**
 * app/Controllers/NutritionController.php - Tableau de bord nutrition (Front Office).
 * Il croise les DEUX entités du module par jointure sur user_id :
 *   profil nutritionnel (objectif, régime, calories visées)  et  journal des repas.
 *
 * Règles avancées calculées ici :
 *   A1  bilan du jour : calories consommées, restantes, % de l'objectif ;
 *   A2  courbe des 7 derniers jours comparée à l'objectif ;
 *   A3  répartition par type d'aliment sur 7 jours ;
 *   A4  conseils personnalisés (dépassement, excès de fast-food/sucreries - plus strict si objectif
 *       « santé cardiaque » ou « perte de poids », absence de fruits/légumes, journal inactif).
 * Ces conseils sont des règles de prévention, pas un diagnostic médical.
 */
class NutritionController extends Controller
{
    public function index(): void
    {
        $uid     = Auth::id();
        $profile = $this->fetchRow('SELECT * FROM nutritional_profiles WHERE user_id = ?', [$uid]);
        $target  = $profile ? (int) $profile['calories_per_day'] : null;

        $today = date('Y-m-d');

        // --- A1 : bilan du jour ---
        $todayTotal = (int) $this->fetchValue(
            'SELECT COALESCE(SUM(total_calories), 0) FROM meal_logs WHERE user_id = ? AND eaten_at >= ? AND eaten_at < ?',
            [$uid, $today . ' 00:00:00', date('Y-m-d 00:00:00', strtotime('+1 day'))]
        );
        $todayByType = $this->fetchRows(
            'SELECT meal_type, SUM(total_calories) AS kcal FROM meal_logs
              WHERE user_id = ? AND eaten_at >= ? AND eaten_at < ? GROUP BY meal_type',
            [$uid, $today . ' 00:00:00', date('Y-m-d 00:00:00', strtotime('+1 day'))]
        );

        // --- A2 : 7 derniers jours (les jours sans repas valent 0) ---
        $weekStart = date('Y-m-d', strtotime('-6 days'));
        $perDay    = [];
        for ($i = 6; $i >= 0; $i--) {
            $perDay[date('Y-m-d', strtotime("-$i days"))] = 0;
        }
        $rows = $this->fetchRows(
            'SELECT SUBSTR(eaten_at, 1, 10) AS d, SUM(total_calories) AS kcal FROM meal_logs
              WHERE user_id = ? AND eaten_at >= ? GROUP BY d',
            [$uid, $weekStart . ' 00:00:00']
        );
        foreach ($rows as $r) {
            if (isset($perDay[$r['d']])) {
                $perDay[$r['d']] = (int) $r['kcal'];
            }
        }

        // --- A3 : répartition par type d'aliment (7 jours) ---
        $byFood = $this->fetchRows(
            'SELECT food_type, SUM(total_calories) AS kcal FROM meal_logs
              WHERE user_id = ? AND eaten_at >= ? GROUP BY food_type ORDER BY kcal DESC',
            [$uid, $weekStart . ' 00:00:00']
        );

        $recent = $this->fetchRows(
            'SELECT * FROM meal_logs WHERE user_id = ? ORDER BY eaten_at DESC, id DESC LIMIT 5',
            [$uid]
        );

        $this->render('nutrition/index', [
            'title'       => 'Ma nutrition',
            'currentPage' => 'nutrition',
            'profile'     => $profile,
            'target'      => $target,
            'todayTotal'  => $todayTotal,
            'todayByType' => $todayByType,
            'perDay'      => $perDay,
            'byFood'      => $byFood,
            'recent'      => $recent,
            'advice'      => $this->advice($profile, $todayTotal, $perDay, $byFood, $uid),
            'water'       => $this->waterOfToday($uid),
        ]);
    }

    /** Accueil du module : espace adapté au rôle, ou connexion. */
    public function home(): void
    {
        if (!Auth::isAuthenticated()) {
            header('Location: ' . Hippo::urlConnexion('login'));
            exit;
        }
        $this->redirect(Auth::homeAction());
    }

    // ==============================================================
    // A5 : HYDRATATION (table water_logs, verres de 250 ml)
    // ==============================================================

    /** Ajoute ou retire un verre pour la journée en cours (entre 0 et 20). */
    public function water(): void
    {
        $delta = ($_POST['delta'] ?? '') === '-1' ? -1 : 1;
        $this->query(
            'INSERT INTO water_logs (user_id, log_date, glasses) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE glasses = LEAST(20, GREATEST(0, CAST(glasses AS SIGNED) + ?))',
            [Auth::id(), date('Y-m-d'), max(0, $delta), $delta]
        );
        $this->redirect('nutrition');
    }

    /**
     * Verres bus aujourd'hui et repère du jour : 35 ml par kg de poids (profil santé), sinon 8 verres.
     * @return array{glasses:int, goal:int, personal:bool}
     */
    private function waterOfToday(int $uid): array
    {
        $weight = (float) $this->fetchValue('SELECT weight_kg FROM health_profiles WHERE userid = ?', [$uid]);
        return [
            'glasses'  => (int) $this->fetchValue('SELECT glasses FROM water_logs WHERE user_id = ? AND log_date = ?', [$uid, date('Y-m-d')]),
            'goal'     => $weight > 0 ? max(6, min(12, (int) round($weight * 35 / 250))) : 8,
            'personal' => $weight > 0,
        ];
    }

    // ==============================================================
    // BACK OFFICE : vue d'ensemble (administrateur)
    // ==============================================================
    public function admin(): void
    {
        $week   = date('Y-m-d 00:00:00', strtotime('-6 days'));
        $perDay = [];
        for ($i = 13; $i >= 0; $i--) {
            $perDay[date('Y-m-d', strtotime("-$i days"))] = 0;
        }
        foreach ($this->fetchRows('SELECT SUBSTR(eaten_at, 1, 10) AS d, COUNT(*) AS n FROM meal_logs WHERE eaten_at >= ? GROUP BY d', [array_key_first($perDay) . ' 00:00:00']) as $r) {
            if (isset($perDay[$r['d']])) {
                $perDay[$r['d']] = (int) $r['n'];
            }
        }
        $avg = $this->fetchValue('SELECT AVG(total_calories) FROM meal_logs WHERE eaten_at >= ?', [$week]);
        $this->render('nutrition/dashboard', [
            'title'       => 'Tableau de bord',
            'currentPage' => 'admin.nutrition',
            'stats'       => [
                'Profils nutritionnels'               => (int) $this->fetchValue('SELECT COUNT(*) FROM nutritional_profiles'),
                'Repas sur 7 jours'                   => (int) $this->fetchValue('SELECT COUNT(*) FROM meal_logs WHERE eaten_at >= ?', [$week]),
                'Utilisateurs actifs sur 7 jours'     => (int) $this->fetchValue('SELECT COUNT(DISTINCT user_id) FROM meal_logs WHERE eaten_at >= ?', [$week]),
                'Calories par repas (moyenne 7 jours)' => $avg === null ? 'Aucune' : round((float) $avg) . ' kcal',
            ],
            'perDay'      => $perDay,
            'byObjective' => $this->fetchRows('SELECT objective AS k, COUNT(*) AS n FROM nutritional_profiles GROUP BY objective ORDER BY n DESC'),
            'byDiet'      => $this->fetchRows('SELECT diet AS k, COUNT(*) AS n FROM nutritional_profiles GROUP BY diet ORDER BY n DESC'),
        ], 'back');
    }

    /** A4 : conseils personnalisés issus du croisement profil et journal. */
    private function advice(?array $profile, int $todayTotal, array $perDay, array $byFood, int $uid): array
    {
        $tips = [];
        if (!$profile) {
            return [['info', 'Créez votre profil nutritionnel pour comparer vos repas à un objectif calorique.']];
        }

        $target = (int) $profile['calories_per_day'];
        if ($todayTotal > $target) {
            $tips[] = ['danger', sprintf("Vous avez dépassé votre objectif du jour de %d kcal.", $todayTotal - $target)];
        } elseif ($todayTotal > 0 && (int) date('G') >= 20 && $todayTotal < $target * 0.6) {
            $tips[] = ['warning', "Vous êtes à moins de 60 % de votre objectif ce soir : pensez à bien vous alimenter."];
        }

        // Part des aliments « à limiter » sur la semaine
        $weekTotal = array_sum(array_map(fn($r) => (int) $r['kcal'], $byFood));
        $junk      = 0;
        foreach ($byFood as $r) {
            if (in_array($r['food_type'], ['fast_food', 'sweets'], true)) {
                $junk += (int) $r['kcal'];
            }
        }
        $strict    = in_array($profile['objective'], ['heart_health', 'weight_loss', 'diabetes_control'], true);
        $threshold = $strict ? 0.20 : 0.30;
        if ($weekTotal > 0 && $junk / $weekTotal > $threshold) {
            $tips[] = ['warning', sprintf(
                'Fast-food et sucreries représentent %d %% de vos calories cette semaine (seuil conseillé : %d %%).',
                (int) round($junk / $weekTotal * 100), (int) ($threshold * 100)
            )];
        }

        // Fruits et légumes sur 3 jours
        $fv = (int) $this->fetchValue(
            "SELECT COUNT(*) FROM meal_logs WHERE user_id = ? AND eaten_at >= ? AND food_type IN ('fruits', 'vegetables')",
            [$uid, date('Y-m-d 00:00:00', strtotime('-2 days'))]
        );
        if ($fv === 0 && $weekTotal > 0) {
            $tips[] = ['info', "Aucun fruit ni légume enregistré ces 3 derniers jours : essayez d'en ajouter à vos repas."];
        }

        // Journal inactif
        $lastDays = array_slice($perDay, -2, 2, true);
        if (array_sum($lastDays) === 0) {
            $tips[] = ['info', "Aucun repas saisi depuis 2 jours : un journal régulier rend le suivi plus fiable."];
        }

        if (!$tips) {
            $tips[] = ['success', 'Bravo, votre alimentation est cohérente avec votre objectif. Continuez ainsi !'];
        }
        return $tips;
    }
}
