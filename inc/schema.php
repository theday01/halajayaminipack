<?php
declare(strict_types=1);

/**
 * بنية قاعدة بيانات MySQL (MariaDB) والبيانات الافتراضية.
 * يستخدمها install.php فقط (والاختبارات).
 */

function db_statements(): array
{
    return [
        'CREATE TABLE IF NOT EXISTS settings (
            `key`   VARCHAR(190) NOT NULL,
            `value` LONGTEXT NOT NULL,
            PRIMARY KEY (`key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS bookings (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name       VARCHAR(190) NOT NULL,
            phone      VARCHAR(32) NOT NULL,
            cin        VARCHAR(16) NOT NULL,
            bdate      DATE NOT NULL,
            btime      VARCHAR(8) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY bookings_slot_unique (bdate, btime),
            KEY bookings_cin_idx (cin),
            KEY bookings_date_idx (bdate)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS holidays (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `key`      VARCHAR(190) NOT NULL DEFAULT \'\',
            year       SMALLINT NULL,
            name       VARCHAR(190) NOT NULL,
            start_date DATE NOT NULL,
            days       TINYINT UNSIGNED NOT NULL DEFAULT 1,
            recurring  TINYINT(1) NOT NULL DEFAULT 0,
            kind       VARCHAR(20) NOT NULL DEFAULT \'national\',
            active     TINYINT(1) NOT NULL DEFAULT 1,
            note       VARCHAR(255) NOT NULL DEFAULT \'\',
            PRIMARY KEY (id),
            UNIQUE KEY holidays_year_key_uniq (year, `key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS faq (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            sort_order INT NOT NULL DEFAULT 0,
            q_ar TEXT NOT NULL, a_ar TEXT NOT NULL,
            q_fr TEXT NOT NULL, a_fr TEXT NOT NULL,
            q_da TEXT NOT NULL, a_da TEXT NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        'CREATE TABLE IF NOT EXISTS services (
            id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
            sort_order INT NOT NULL DEFAULT 0,
            icon       VARCHAR(40) NOT NULL DEFAULT \'heart\',
            minutes    SMALLINT NOT NULL DEFAULT 60,
            price      INT NOT NULL DEFAULT 300,
            title_ar TEXT NOT NULL, desc_ar TEXT NOT NULL, tag_ar TEXT NOT NULL,
            title_fr TEXT NOT NULL, desc_fr TEXT NOT NULL, tag_fr TEXT NOT NULL,
            title_da TEXT NOT NULL, desc_da TEXT NOT NULL, tag_da TEXT NOT NULL,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    ];
}

function seed_settings(PDO $pdo, string $adminName, string $adminPass): void
{
    $count = (int) $pdo->query('SELECT count(*) FROM settings')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $hours = [];
    for ($d = 0; $d < 7; $d++) {
        $hours[$d] = [
            'open' => $d !== 0,
            'from' => '09:00',
            'to'   => '18:00',
        ];
    }

    $defaults = [
        'admin' => [
            'name'          => $adminName,
            'pass'          => password_hash($adminPass, PASSWORD_DEFAULT),
            'totp_secret'   => '',
            'setup_done'    => false,
            'totp_enabled'  => false,
            'recovery'      => [],
        ],
        'media' => [
            'doctor' => 'assets/hala-web.png',
            'logo'   => 'assets/logo-mark.png',
        ],
        'hours'           => $hours,
        'holidays_schema_v' => 2,
        'holidays_synced'   => [],
        'session_minutes' => SESSION_MINUTES_DEFAULT,
        'break_minutes'   => BREAK_MINUTES_DEFAULT,
        'horizon_days'    => HORIZON_DAYS_DEFAULT,
        'auth_lock'       => ['fails' => 0, 'until' => 0],
    ];

    $st = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?)');
    foreach ($defaults as $key => $value) {
        $st->execute([$key, json_encode($value, JSON_UNESCAPED_UNICODE)]);
    }
}

function seed_faq(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT count(*) FROM faq')->fetchColumn() > 0) {
        return;
    }

    $items = [
        [
            'q_ar' => 'هل الجلسات سرّية؟',
            'a_ar' => 'نعم، كل ما يُقال داخل الجلسة يبقى بينك وبين الطبيبة.',
            'q_fr' => 'Les séances sont-elles confidentielles ?',
            'a_fr' => 'Oui, tout ce qui est dit en séance reste entre vous et la praticienne.',
            'q_da' => 'واش الجلسات سرية؟',
            'a_da' => 'اه، كلشي كيتقال فالجلسة كيبقى بينك وبين الطبيبة.',
        ],
        [
            'q_ar' => 'هل يمكنني الحضور عن بُعد؟',
            'a_ar' => 'نعم، تُجرى الجلسات حضوريًا في المركز أو عبر مكالمة فيديو.',
            'q_fr' => 'Puis-je consulter à distance ?',
            'a_fr' => 'Oui, les séances ont lieu au centre ou en visioconférence.',
            'q_da' => 'واش نقدر نحضر عن بعد؟',
            'a_da' => 'اه، الجلسات كتكون حضورية فالمركز ولا بمكالمة فيديو.',
        ],
        [
            'q_ar' => 'كيف أحجز؟',
            'a_ar' => 'اختر اليوم والوقت في الأعلى، ثم أدخل اسمك ورقمك. سيفتح واتساب برسالة جاهزة لتأكيد الموعد.',
            'q_fr' => 'Comment réserver ?',
            'a_fr' => 'Choisissez le jour et l’heure ci-dessus, puis saisissez votre nom et votre numéro. WhatsApp s’ouvre avec un message prêt à envoyer.',
            'q_da' => 'كيفاش نحجز؟',
            'a_da' => 'اختار النهار والوقت لفوق، ومن بعد دخل السمية والرقم ديالك. غادي يتحل واتساب برسالة واجدة.',
        ],
        [
            'q_ar' => 'كم تدوم الجلسة وكم عدد الجلسات اللازمة؟',
            'a_ar' => 'تختلف مدة الجلسة حسب الخدمة وهي مبيّنة في بطاقة كل خدمة. أما عدد الجلسات فيتحدد بعد الجلسة الأولى بحسب حالتك وأهدافك وبإيقاع يناسبك.',
            'q_fr' => 'Combien dure une séance et combien en faut-il ?',
            'a_fr' => 'La durée varie selon le service et figure sur chaque carte. Le nombre de séances se précise après la première, selon votre situation et vos objectifs.',
            'q_da' => 'شحال كتدوم الجلسة وشحال من جلسة خاصني؟',
            'a_da' => 'مدة الجلسة كتختلف حسب الخدمة وهي مكتوبة فبطاقة كل خدمة. وعدد الجلسات كيتحدد من بعد الجلسة الأولى على حسب حالتك والأهداف ديالك.',
        ],
        [
            'q_ar' => 'ماذا يحدث في الجلسة الأولى؟',
            'a_ar' => 'تبدأ بالتعارف والاستماع إلى ما يشغلك دون استعجال. بعدها يُحدَّد معك الهدف من المرافقة والمقاربة الأنسب، ويمكنك طرح أي سؤال حول سير الجلسات.',
            'q_fr' => 'Que se passe-t-il lors de la première séance ?',
            'a_fr' => 'On commence par faire connaissance et par vous écouter, sans précipitation. Ensuite, nous définissons avec vous l’objectif et l’approche la plus adaptée, et vous pouvez poser toutes vos questions.',
            'q_da' => 'شنو كيوقع فالجلسة الأولى؟',
            'a_da' => 'كنبداو بالتعارف وكنسمعو ليك على اللي كيشغلك بلا استعجال. من بعد كنحددو معاك الهدف والمقاربة الأنسب، وتقدر تسول على أي حاجة.',
        ],
        [
            'q_ar' => 'هل تصف الطبيبة أدوية؟',
            'a_ar' => 'العمل هنا قائم على المواكبة النفسية والعلاج بالكلام. وإذا تبيّن أن حالتك تحتاج تقييمًا طبيًا أو علاجًا دوائيًا، تُوجَّه إلى طبيب نفسي مختص.',
            'q_fr' => 'La praticienne prescrit-elle des médicaments ?',
            'a_fr' => 'L’accompagnement repose sur la psychothérapie et la parole. Si votre situation nécessite une évaluation médicale ou un traitement médicamenteux, une orientation vers un psychiatre vous sera proposée.',
            'q_da' => 'واش الطبيبة كتكتب أدوية؟',
            'a_da' => 'الخدمة هنا مبنية على المواكبة النفسية والعلاج بالكلام. وإلا بان بلي حالتك محتاجة تقييم طبي ولا علاج بالدوا، كتوجه لطبيب نفسي مختص.',
        ],
        [
            'q_ar' => 'هل يمكنني الحضور مع طفلي أو أحد أفراد أسرتي؟',
            'a_ar' => 'نعم، تتوفر جلسات للأزواج والأسرة وخدمة للأطفال والمراهقين، بمشاركة الأسرة عند الحاجة. يكفي أن تذكر ذلك عند الحجز عبر واتساب.',
            'q_fr' => 'Puis-je venir avec mon enfant ou un proche ?',
            'a_fr' => 'Oui, nous proposons des séances de couple et de famille ainsi qu’un suivi pour enfants et adolescents, avec la famille si nécessaire. Précisez-le lors de votre réservation sur WhatsApp.',
            'q_da' => 'واش نقدر نجي مع ولدي ولا مع واحد من الأسرة؟',
            'a_da' => 'اه، كاين علاج الأزواج والأسرة وخدمة للأطفال والمراهقين، بمشاركة الأسرة ملي كتكون الحاجة. قول لينا هادشي ملي كتحجز فواتساب.',
        ],
        [
            'q_ar' => 'كيف أعدّل موعدي أو ألغيه؟',
            'a_ar' => 'راسلنا عبر واتساب قبل الموعد بوقت كافٍ، وسنقترح عليك وقتًا آخر يناسبك.',
            'q_fr' => 'Comment modifier ou annuler mon rendez-vous ?',
            'a_fr' => 'Écrivez-nous sur WhatsApp suffisamment à l’avance et nous vous proposerons un autre créneau.',
            'q_da' => 'كيفاش نبدل الموعد ولا نلغيه؟',
            'a_da' => 'كتب لينا فواتساب قبل الموعد بوقت كافي، وغادي نقترحو عليك وقت آخر كيناسبك.',
        ],
    ];

    $st = $pdo->prepare(
        'INSERT INTO faq (sort_order, q_ar, a_ar, q_fr, a_fr, q_da, a_da)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($items as $i => $item) {
        $st->execute([
            $i + 1,
            $item['q_ar'], $item['a_ar'],
            $item['q_fr'], $item['a_fr'],
            $item['q_da'], $item['a_da'],
        ]);
    }
}

function seed_services(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT count(*) FROM services')->fetchColumn() > 0) {
        return;
    }

    $items = [
        [
            'icon' => 'user', 'minutes' => 60, 'price' => 300,
            'title_ar' => 'العلاج الفردي', 'desc_ar' => 'جلسات خاصة للتعامل مع الضغوط والمشاعر والتحديات الشخصية.', 'tag_ar' => 'علاج نفسي',
            'title_fr' => 'Thérapie individuelle', 'desc_fr' => 'Séances privées pour traverser le stress, les émotions et les défis personnels.', 'tag_fr' => 'Psychothérapie',
            'title_da' => 'العلاج الفردي', 'desc_da' => 'جلسات خاصة نتعاملو فيها مع الضغوط والمشاعر والتحديات الشخصية.', 'tag_da' => 'علاج نفسي',
        ],
        [
            'icon' => 'people', 'minutes' => 60, 'price' => 450,
            'title_ar' => 'علاج الأزواج والأسرة', 'desc_ar' => 'مساحة للحوار وتحسين التواصل وحل الخلافات بهدوء.', 'tag_ar' => 'علاج أسري',
            'title_fr' => 'Thérapie de couple et de famille', 'desc_fr' => 'Un espace de dialogue pour mieux communiquer et apaiser les conflits.', 'tag_fr' => 'Thérapie familiale',
            'title_da' => 'علاج الأزواج والأسرة', 'desc_da' => 'بلاصة للحوار وتحسين التواصل وحل الخلافات بهدوء.', 'tag_da' => 'علاج أسري',
        ],
        [
            'icon' => 'smile', 'minutes' => 60, 'price' => 350,
            'title_ar' => 'الأطفال والمراهقون', 'desc_ar' => 'مرافقة نفسية متكاملة للنمو والسلوك، بمشاركة الأسرة عند الحاجة.', 'tag_ar' => 'علاج نفسي',
            'title_fr' => 'Enfants et adolescents', 'desc_fr' => 'Un accompagnement global du développement et du comportement, avec la famille si nécessaire.', 'tag_fr' => 'Psychothérapie',
            'title_da' => 'الأطفال والمراهقين', 'desc_da' => 'مرافقة نفسية متكاملة للنمو والسلوك، بمشاركة الأسرة ملي كتكون الحاجة.', 'tag_da' => 'علاج نفسي',
        ],
        [
            'icon' => 'wind', 'minutes' => 60, 'price' => 300,
            'title_ar' => 'القلق والتوتر', 'desc_ar' => 'تقنيات عملية لتهدئة الجسد والأفكار والتخفيف من نوبات القلق.', 'tag_ar' => 'علاج نفسي',
            'title_fr' => 'Anxiété et stress', 'desc_fr' => 'Des techniques concrètes pour apaiser le corps et l’esprit et réduire les crises d’anxiété.', 'tag_fr' => 'Psychothérapie',
            'title_da' => 'القلق والتوتر', 'desc_da' => 'تقنيات عملية باش يهدا الجسم والأفكار وتخف نوبات القلق.', 'tag_da' => 'علاج نفسي',
        ],
        [
            'icon' => 'refresh', 'minutes' => 60, 'price' => 400,
            'title_ar' => 'العلاج المعرفي السلوكي (CBT)', 'desc_ar' => 'العمل على الأفكار والسلوكيات التي تغذي القلق والاكتئاب بأسلوب منظم وتدريجي.', 'tag_ar' => 'علاج معرفي',
            'title_fr' => 'Thérapie cognitivo-comportementale (TCC)', 'desc_fr' => 'Travailler sur les pensées et comportements qui entretiennent l’anxiété et la dépression, de façon structurée et progressive.', 'tag_fr' => 'Approche cognitive',
            'title_da' => 'العلاج المعرفي السلوكي (CBT)', 'desc_da' => 'خدمة على الأفكار والسلوكيات اللي كتغذي القلق والاكتئاب بطريقة منظمة وشوية بشوية.', 'tag_da' => 'علاج معرفي',
        ],
        [
            'icon' => 'eye', 'minutes' => 60, 'price' => 500,
            'title_ar' => 'علاج الصدمات (EMDR)', 'desc_ar' => 'معالجة الذكريات المؤلمة بأسلوب آمن يخفف أثرها تدريجيًا.', 'tag_ar' => 'علاج الصدمات',
            'title_fr' => 'Traitement des traumatismes (EMDR)', 'desc_fr' => 'Retraiter les souvenirs douloureux en toute sécurité pour en atténuer l’impact.', 'tag_fr' => 'Traumatismes',
            'title_da' => 'علاج الصدمات (EMDR)', 'desc_da' => 'معالجة الذكريات المؤلمة بطريقة آمنة كتخفف أثرها شوية بشوية.', 'tag_da' => 'علاج الصدمات',
        ],
        [
            'icon' => 'flame', 'minutes' => 60, 'price' => 300,
            'title_ar' => 'إدارة الغضب', 'desc_ar' => 'التعرف على المحفزات وتعلّم تقنيات للتحكم في نوبات الغضب.', 'tag_ar' => 'علاج سلوكي',
            'title_fr' => 'Gestion de la colère', 'desc_fr' => 'Repérer les déclencheurs et maîtriser les accès de colère grâce à des techniques adaptées.', 'tag_fr' => 'Approche comportementale',
            'title_da' => 'التحكم فالغضب', 'desc_da' => 'نعرفو المحفزات ونتعلمو تقنيات للتحكم فنوبات الغضب.', 'tag_da' => 'علاج سلوكي',
        ],
        [
            'icon' => 'moon', 'minutes' => 60, 'price' => 350,
            'title_ar' => 'الأرق واضطرابات النوم', 'desc_ar' => 'برنامج معرفي سلوكي للأرق لاستعادة نوم مستقر وتقليل الحاجة إلى المنومات.', 'tag_ar' => 'علاج معرفي',
            'title_fr' => 'Insomnie et troubles du sommeil', 'desc_fr' => 'Un programme cognitivo-comportemental pour retrouver un sommeil stable et limiter les somnifères.', 'tag_fr' => 'Approche cognitive',
            'title_da' => 'الأرق واضطرابات النوم', 'desc_da' => 'برنامج معرفي سلوكي للأرق باش يرجع ليك نوم مستقر وتنقص الحاجة للمنومات.', 'tag_da' => 'علاج معرفي',
        ],
        [
            'icon' => 'zap', 'minutes' => 60, 'price' => 600,
            'title_ar' => 'فرط الحركة وتشتت الانتباه', 'desc_ar' => 'تقييم شامل للانتباه والتركيز وخطة لتنظيم الروتين والدعم عند الحاجة.', 'tag_ar' => 'تقييم وعلاج',
            'title_fr' => 'TDAH : hyperactivité et attention', 'desc_fr' => 'Évaluation complète de l’attention et de la concentration, avec un plan d’organisation et de soutien.', 'tag_fr' => 'Évaluation et suivi',
            'title_da' => 'فرط الحركة وتشتت الانتباه', 'desc_da' => 'تقييم شامل للانتباه والتركيز وخطة لتنظيم الروتين والدعم ملي كتكون الحاجة.', 'tag_da' => 'تقييم وعلاج',
        ],
        [
            'icon' => 'compass', 'minutes' => 60, 'price' => 400,
            'title_ar' => 'العلاج بالقبول والالتزام (ACT)', 'desc_ar' => 'مهارات القبول والالتزام للتعامل مع الأفكار المؤلمة وبناء حياة ذات معنى.', 'tag_ar' => 'علاج حديث',
            'title_fr' => 'Thérapie d’acceptation et d’engagement (ACT)', 'desc_fr' => 'Des compétences d’acceptation et d’engagement pour apprivoiser les pensées douloureuses et bâtir une vie qui a du sens.', 'tag_fr' => 'Approche moderne',
            'title_da' => 'العلاج بالقبول والالتزام (ACT)', 'desc_da' => 'مهارات القبول والالتزام للتعامل مع الأفكار المؤلمة وبناء حياة بمعنى.', 'tag_da' => 'علاج حديث',
        ],
        [
            'icon' => 'heart', 'minutes' => 60, 'price' => 300,
            'title_ar' => 'الأزمات والتحولات الحياتية', 'desc_ar' => 'مرافقة في الفقد والانفصال وفقدان العمل والانتقال بين مراحل الحياة.', 'tag_ar' => 'دعم نفسي',
            'title_fr' => 'Crises et transitions de vie', 'desc_fr' => 'Un accompagnement face au deuil, à la séparation, à la perte d’emploi et aux changements de vie.', 'tag_fr' => 'Soutien psychologique',
            'title_da' => 'الأزمات والتحولات فالحياة', 'desc_da' => 'مرافقة فالفقد والانفصال وضياع الخدمة والانتقال بين مراحل الحياة.', 'tag_da' => 'دعم نفسي',
        ],
    ];

    $st = $pdo->prepare(
        'INSERT INTO services
            (sort_order, icon, minutes, price,
             title_ar, desc_ar, tag_ar, title_fr, desc_fr, tag_fr, title_da, desc_da, tag_da)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($items as $i => $it) {
        $st->execute([
            $i + 1, $it['icon'], $it['minutes'], $it['price'],
            $it['title_ar'], $it['desc_ar'], $it['tag_ar'],
            $it['title_fr'], $it['desc_fr'], $it['tag_fr'],
            $it['title_da'], $it['desc_da'], $it['tag_da'],
        ]);
    }
}
