<?php
/**
 * Repositório PDO MySQL para o catálogo ETK Equipamentos, snapshots e auditoria.
 */

class CatalogRepository
{
    public const DEFAULT_CATEGORY_TECH_FIELDS = [
        'Modelo/Referência',
        'Parágrafo sobre o produto',
        'Peso',
        'Peso embalado',
        'Dimensões',
        'Dimensões embalado',
    ];

    public const OFFICIAL_LOGO_URL = 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEg_UN9zolTzhmfvnLqhCPDLwjq2fPHxAY-DvX4R3daWpegzrDXMMJu0nmZL4fLl_yk4sWajeW48GK0NzrOl3peiXIRIfyEHjGQ20rd3FKi2Ti6Qs_gcRYzYl2VJKCL0ve1rywRjtImljlC8cLKyCFrsBMzBq1qWdVA7NESD9iYtdwRF55M0yiA2NODFkVtn/s320/baixados%20(4).png';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function normalizeCategoryTechFields(array $fields): array
    {
        $base = self::DEFAULT_CATEGORY_TECH_FIELDS;
        $baseLower = array_map('mb_strtolower', $base);
        $extras = [];
        foreach ($fields as $f) {
            $clean = trim((string) $f);
            if ($clean !== '' && !in_array(mb_strtolower($clean), $baseLower, true)) {
                $extras[] = $clean;
                $baseLower[] = mb_strtolower($clean);
            }
        }
        return array_merge($base, $extras);
    }

    public function getFullCatalogState(bool $includeInactive = true): array
    {
        $settingsRow = $this->pdo->query('SELECT * FROM site_settings WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        $metricsRows = $this->pdo->query('SELECT * FROM trust_metrics ORDER BY position ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $slidesRows = $this->pdo->query('SELECT * FROM slides ORDER BY position ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $catRows = $this->pdo->query('SELECT * FROM categories ORDER BY sort_order ASC, name ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $prodRows = $this->pdo->query('SELECT * FROM products ORDER BY sort_order ASC, created_at DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $partRows = $this->pdo->query('SELECT * FROM parts ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $clientRows = $this->pdo->query('SELECT * FROM clients ORDER BY position ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $faqRows = $this->pdo->query('SELECT * FROM faqs ORDER BY position ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $categories = [];
        $activeCatMap = [];
        foreach ($catRows as $c) {
            $isActive = (int) $c['active'] === 1;
            if (!$includeInactive && !$isActive) {
                continue;
            }
            $techFields = json_decode((string) $c['tech_fields_json'], true);
            $catItem = [
                'id'          => $c['id'],
                'slug'        => $c['slug'],
                'name'        => $c['name'],
                'description' => $c['description'],
                'techFields'  => self::normalizeCategoryTechFields(is_array($techFields) ? $techFields : []),
                'active'      => $isActive,
                'sortOrder'   => (int) $c['sort_order'],
            ];
            $categories[] = $catItem;
            if ($isActive) {
                $activeCatMap[$c['id']] = true;
            }
        }

        $products = [];
        foreach ($prodRows as $p) {
            $isActive = (int) $p['active'] === 1;
            if (!$includeInactive && (!$isActive || empty($activeCatMap[$p['category_id']]))) {
                continue;
            }
            $specs = json_decode((string) $p['specs_json'], true);
            $sheet = json_decode((string) $p['tech_sheet_json'], true);
            $products[] = [
                'id'                  => $p['id'],
                'slug'                => $p['slug'],
                'code'                => $p['code'],
                'name'                => $p['name'],
                'categoryId'          => $p['category_id'],
                'active'              => $isActive,
                'badge'               => $p['badge'],
                'imageUrl'            => $p['image_url'],
                'shortDescription'    => $p['short_description'],
                'highlightStat1Label' => $p['stat1_label'],
                'highlightStat1Value' => $p['stat1_value'],
                'highlightStat2Label' => $p['stat2_label'],
                'highlightStat2Value' => $p['stat2_value'],
                'specs'               => is_array($specs) ? array_values(array_filter(array_map('strval', $specs))) : [],
                'technicalSheet'      => is_array($sheet) ? $sheet : [],
                'sortOrder'           => (int) $p['sort_order'],
            ];
        }

        $parts = [];
        foreach ($partRows as $pt) {
            $isActive = (int) $pt['active'] === 1;
            if (!$includeInactive && !$isActive) {
                continue;
            }
            $parts[] = [
                'id'        => $pt['id'],
                'productId' => $pt['product_id'],
                'code'      => $pt['code'],
                'name'      => $pt['name'],
                'imageUrl'  => (string) $pt['image_url'],
                'active'    => $isActive,
            ];
        }

        $slides = [];
        foreach ($slidesRows as $s) {
            $isActive = (int) $s['active'] === 1;
            if (!$includeInactive && !$isActive) {
                continue;
            }
            $slides[] = [
                'id'              => $s['id'],
                'position'        => (int) $s['position'],
                'active'          => $isActive,
                'title'           => $s['title'],
                'subtitle'        => $s['subtitle'],
                'ctaLabel'        => $s['cta_label'],
                'linkUrl'         => $s['link_url'],
                'desktopImageUrl' => $s['desktop_image_url'],
                'mobileImageUrl'  => $s['mobile_image_url'],
            ];
        }

        $clients = [];
        foreach ($clientRows as $cl) {
            $isActive = (int) $cl['active'] === 1;
            if (!$includeInactive && !$isActive) {
                continue;
            }
            $clients[] = [
                'id'       => $cl['id'],
                'position' => (int) $cl['position'],
                'name'     => $cl['name'],
                'logoUrl'  => $cl['logo_url'],
                'active'   => $isActive,
            ];
        }

        $metrics = [];
        foreach ($metricsRows as $m) {
            $metrics[] = [
                'id'       => $m['id'],
                'position' => (int) $m['position'],
                'value'    => $m['metric_value'],
                'label'    => $m['metric_label'],
            ];
        }

        $faqs = [];
        for ($i = 0; $i < 5; $i++) {
            $row = $faqRows[$i] ?? null;
            $faqs[] = [
                'id'       => $row['id'] ?? ('faq-' . ($i + 1)),
                'position' => $i + 1,
                'question' => $row['question'] ?? ('Pergunta frequente ' . ($i + 1)),
                'answer'   => $row['answer'] ?? '',
            ];
        }

        return [
            'logoUrl'              => !empty($settingsRow['logo_url']) ? $settingsRow['logo_url'] : self::OFFICIAL_LOGO_URL,
            'featuredProductId'    => $settingsRow['featured_product_id'] ?? 'prod-etkf21',
            'homeFirstCategoryId'  => $settingsRow['home_first_category_id'] ?? 'cat-fritadeiras',
            'homeSecondCategoryId' => $settingsRow['home_second_category_id'] ?? 'cat-gelo',
            'slides'               => $slides,
            'categories'           => $categories,
            'products'             => $products,
            'parts'                => $parts,
            'clients'              => $clients,
            'faqs'                 => $faqs,
            'trustSection'         => [
                'title'       => $settingsRow['trust_title'] ?? 'Por que confiar na ETK',
                'description' => $settingsRow['trust_description'] ?? '',
                'metrics'     => $metrics,
            ],
            'contactInfo'          => [
                'companyName'     => $settingsRow['company_name'] ?? 'ETK Equipamentos',
                'whatsappNumber'  => $settingsRow['whatsapp_number'] ?? '5511999999999',
                'whatsappDisplay' => $settingsRow['whatsapp_display'] ?? '(11) 99999-9999',
                'phoneDisplay'    => $settingsRow['phone_display'] ?? '(11) 4000-0000',
                'email'           => $settingsRow['email'] ?? 'contato@etkequipamentos.com.br',
                'supportEmail'    => $settingsRow['support_email'] ?? 'assistencia@etkequipamentos.com.br',
                'supportHours'    => $settingsRow['support_hours'] ?? 'Segunda a Sexta, das 8h às 18h',
                'regionText'      => $settingsRow['region_text'] ?? 'Atendimento consultivo e entregas em todo o Brasil',
                'instagramUrl'    => $settingsRow['instagram_url'] ?? 'https://www.instagram.com/etkequipamentos/',
                'tagline'         => $settingsRow['tagline'] ?? 'Equipamentos profissionais para cozinhas, bares, hotéis e food service.',
            ],
            'homePopup'            => [
                'active'   => !empty($settingsRow['popup_active']),
                'imageUrl' => (string) ($settingsRow['popup_image_url'] ?? ''),
                'linkUrl'  => (string) ($settingsRow['popup_link_url'] ?? ''),
            ],
        ];
    }

    public function searchActiveCatalog(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return ['categories' => [], 'products' => []];
        }

        $like = '%' . $q . '%';
        $catStmt = $this->pdo->prepare(
            'SELECT id, slug, name FROM categories WHERE active = 1 AND name LIKE :q ORDER BY sort_order ASC, name ASC LIMIT 5'
        );
        $catStmt->execute([':q' => $like]);
        $categories = $catStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $prodStmt = $this->pdo->prepare(
            'SELECT p.id, p.slug, p.code, p.name, p.image_url, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.active = 1 AND c.active = 1
               AND (p.name LIKE :q1 OR p.code LIKE :q2 OR c.name LIKE :q3)
             ORDER BY p.sort_order ASC, p.name ASC
             LIMIT 8'
        );
        $prodStmt->execute([':q1' => $like, ':q2' => $like, ':q3' => $like]);
        $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return [
            'categories' => $categories,
            'products'   => $products,
        ];
    }

    public function hasPreviousSnapshot(): bool
    {
        $cnt = (int) $this->pdo->query('SELECT COUNT(*) FROM catalog_snapshots')->fetchColumn();
        return $cnt > 0;
    }

    public function saveSnapshot(?int $actorId, string $actorUsername, string $summary): void
    {
        $snapshot = $this->getFullCatalogState(true);
        $stmt = $this->pdo->prepare(
            'INSERT INTO catalog_snapshots (admin_user_id, actor_username, summary, snapshot_json)
             VALUES (:uid, :uname, :sum, :json)'
        );
        $stmt->execute([
            ':uid'   => $actorId,
            ':uname' => $actorUsername,
            ':sum'   => substr($summary, 0, 200),
            ':json'  => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        // Mantém os últimos 20 snapshots para não inflar o banco
        $this->pdo->exec(
            'DELETE FROM catalog_snapshots
             WHERE id NOT IN (
               SELECT id FROM (SELECT id FROM catalog_snapshots ORDER BY id DESC LIMIT 20) AS t
             )'
        );
    }

    public function restorePreviousSnapshot(Auth $auth, array $actor): array
    {
        $row = $this->pdo->query('SELECT * FROM catalog_snapshots ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Nenhuma atualização anterior disponível para restaurar.'];
        }

        $data = json_decode((string) $row['snapshot_json'], true);
        if (!is_array($data)) {
            return ['ok' => false, 'status' => 500, 'error' => 'Snapshot corrompido.'];
        }

        $this->pdo->beginTransaction();
        try {
            $c = $data['contactInfo'] ?? [];
            $trust = $data['trustSection'] ?? [];

            $this->pdo->prepare(
                'UPDATE site_settings SET
                   company_name = :company_name,
                   logo_url = :logo_url,
                   tagline = :tagline,
                   whatsapp_number = :wa_num,
                   whatsapp_display = :wa_disp,
                   phone_display = :phone,
                   email = :email,
                   support_email = :sup_email,
                   support_hours = :hours,
                   region_text = :region,
                   instagram_url = :ig,
                   featured_product_id = :feat,
                   home_first_category_id = :c1,
                   home_second_category_id = :c2,
                   trust_title = :ttitle,
                   trust_description = :tdesc,
                   popup_active = :pop_act,
                   popup_image_url = :pop_img,
                   popup_link_url = :pop_link
                 WHERE id = 1'
            )->execute([
                ':company_name' => (string) ($c['companyName'] ?? 'ETK Equipamentos'),
                ':logo_url'     => (string) ($data['logoUrl'] ?? self::OFFICIAL_LOGO_URL),
                ':tagline'      => (string) ($c['tagline'] ?? ''),
                ':wa_num'       => (string) ($c['whatsappNumber'] ?? '5511999999999'),
                ':wa_disp'      => (string) ($c['whatsappDisplay'] ?? ''),
                ':phone'        => (string) ($c['phoneDisplay'] ?? ''),
                ':email'        => (string) ($c['email'] ?? ''),
                ':sup_email'    => (string) ($c['supportEmail'] ?? ''),
                ':hours'        => (string) ($c['supportHours'] ?? ''),
                ':region'       => (string) ($c['regionText'] ?? ''),
                ':ig'           => (string) ($c['instagramUrl'] ?? ''),
                ':feat'         => (string) ($data['featuredProductId'] ?? ''),
                ':c1'           => (string) ($data['homeFirstCategoryId'] ?? ''),
                ':c2'           => (string) ($data['homeSecondCategoryId'] ?? ''),
                ':ttitle'       => (string) ($trust['title'] ?? ''),
                ':tdesc'        => (string) ($trust['description'] ?? ''),
                ':pop_act'      => !empty($data['homePopup']['active']) ? 1 : 0,
                ':pop_img'      => (string) ($data['homePopup']['imageUrl'] ?? ''),
                ':pop_link'     => (string) ($data['homePopup']['linkUrl'] ?? ''),
            ]);

            $this->pdo->exec('DELETE FROM trust_metrics');
            $mStmt = $this->pdo->prepare('INSERT INTO trust_metrics (id, position, metric_value, metric_label) VALUES (:id, :pos, :val, :lbl)');
            foreach (($trust['metrics'] ?? []) as $idx => $m) {
                $mStmt->execute([
                    ':id'  => (string) ($m['id'] ?? ('m-' . ($idx + 1))),
                    ':pos' => $idx + 1,
                    ':val' => (string) ($m['value'] ?? ''),
                    ':lbl' => (string) ($m['label'] ?? ''),
                ]);
            }

            $this->pdo->exec('DELETE FROM slides');
            $sStmt = $this->pdo->prepare(
                'INSERT INTO slides (id, position, active, title, subtitle, cta_label, link_url, desktop_image_url, mobile_image_url)
                 VALUES (:id, :pos, :act, :title, :sub, :cta, :link, :dimg, :mimg)'
            );
            foreach (($data['slides'] ?? []) as $idx => $s) {
                $sStmt->execute([
                    ':id'    => (string) ($s['id'] ?? ('slide-' . ($idx + 1))),
                    ':pos'   => $idx + 1,
                    ':act'   => !empty($s['active']) ? 1 : 0,
                    ':title' => (string) ($s['title'] ?? ''),
                    ':sub'   => (string) ($s['subtitle'] ?? ''),
                    ':cta'   => (string) ($s['ctaLabel'] ?? ''),
                    ':link'  => (string) ($s['linkUrl'] ?? ''),
                    ':dimg'  => (string) ($s['desktopImageUrl'] ?? ''),
                    ':mimg'  => (string) ($s['mobileImageUrl'] ?? ''),
                ]);
            }

            $this->pdo->exec('DELETE FROM parts');
            $this->pdo->exec('DELETE FROM products');
            $this->pdo->exec('DELETE FROM categories');

            $catStmt = $this->pdo->prepare(
                'INSERT INTO categories (id, slug, name, description, tech_fields_json, active, sort_order)
                 VALUES (:id, :slug, :name, :desc, :tf, :act, :ord)'
            );
            foreach (($data['categories'] ?? []) as $idx => $cat) {
                $catStmt->execute([
                    ':id'   => (string) $cat['id'],
                    ':slug' => (string) ($cat['slug'] ?? Security::slugify((string) $cat['name'])),
                    ':name' => (string) $cat['name'],
                    ':desc' => (string) ($cat['description'] ?? ''),
                    ':tf'   => json_encode($cat['techFields'] ?? self::DEFAULT_CATEGORY_TECH_FIELDS, JSON_UNESCAPED_UNICODE),
                    ':act'  => !empty($cat['active']) ? 1 : 0,
                    ':ord'  => (int) ($cat['sortOrder'] ?? ($idx + 1)),
                ]);
            }

            $prodStmt = $this->pdo->prepare(
                'INSERT INTO products (id, slug, code, name, category_id, active, badge, image_url, short_description, stat1_label, stat1_value, stat2_label, stat2_value, specs_json, tech_sheet_json, sort_order)
                 VALUES (:id, :slug, :code, :name, :cid, :act, :badge, :img, :sdesc, :s1l, :s1v, :s2l, :s2v, :specs, :sheet, :ord)'
            );
            foreach (($data['products'] ?? []) as $idx => $p) {
                $prodStmt->execute([
                    ':id'    => (string) $p['id'],
                    ':slug'  => (string) ($p['slug'] ?? Security::slugify((string) $p['name'])),
                    ':code'  => (string) $p['code'],
                    ':name'  => (string) $p['name'],
                    ':cid'   => (string) $p['categoryId'],
                    ':act'   => !empty($p['active']) ? 1 : 0,
                    ':badge' => (string) ($p['badge'] ?? ''),
                    ':img'   => (string) $p['imageUrl'],
                    ':sdesc' => (string) ($p['shortDescription'] ?? ''),
                    ':s1l'   => (string) ($p['highlightStat1Label'] ?? ''),
                    ':s1v'   => (string) ($p['highlightStat1Value'] ?? ''),
                    ':s2l'   => (string) ($p['highlightStat2Label'] ?? ''),
                    ':s2v'   => (string) ($p['highlightStat2Value'] ?? ''),
                    ':specs' => json_encode($p['specs'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':sheet' => json_encode($p['technicalSheet'] ?? [], JSON_UNESCAPED_UNICODE),
                    ':ord'   => (int) ($p['sortOrder'] ?? ($idx + 1)),
                ]);
            }

            $partStmt = $this->pdo->prepare(
                'INSERT INTO parts (id, product_id, code, name, image_url, active)
                 VALUES (:id, :pid, :code, :name, :img, :act)'
            );
            foreach (($data['parts'] ?? []) as $pt) {
                $partStmt->execute([
                    ':id'   => (string) $pt['id'],
                    ':pid'  => (string) $pt['productId'],
                    ':code' => (string) $pt['code'],
                    ':name' => (string) $pt['name'],
                    ':img'  => (string) ($pt['imageUrl'] ?? ''),
                    ':act'  => isset($pt['active']) ? ($pt['active'] ? 1 : 0) : 1,
                ]);
            }

            $this->pdo->exec('DELETE FROM clients');
            $clStmt = $this->pdo->prepare('INSERT INTO clients (id, position, name, logo_url, active) VALUES (:id, :pos, :name, :url, 1)');
            foreach (($data['clients'] ?? []) as $idx => $cl) {
                $clStmt->execute([
                    ':id'   => (string) ($cl['id'] ?? ('cli-' . ($idx + 1))),
                    ':pos'  => $idx + 1,
                    ':name' => (string) ($cl['name'] ?? ('Cliente ' . ($idx + 1))),
                    ':url'  => (string) $cl['logoUrl'],
                ]);
            }

            $this->pdo->exec('DELETE FROM faqs');
            $fStmt = $this->pdo->prepare('INSERT INTO faqs (id, position, question, answer, active) VALUES (:id, :pos, :q, :a, 1)');
            foreach (array_slice($data['faqs'] ?? [], 0, 5) as $idx => $fq) {
                $fStmt->execute([
                    ':id'  => (string) ($fq['id'] ?? ('faq-' . ($idx + 1))),
                    ':pos' => $idx + 1,
                    ':q'   => (string) ($fq['question'] ?? ''),
                    ':a'   => (string) ($fq['answer'] ?? ''),
                ]);
            }

            // Remove o snapshot restaurado para permitir múltiplos rollbacks em sequência
            $this->pdo->prepare('DELETE FROM catalog_snapshots WHERE id = :id')->execute([':id' => $row['id']]);
            $this->pdo->commit();

            $auth->logAudit($actor['id'], $actor['username'], 'restore_snapshot', 'catalog', (string) $row['id'], [
                'restored_summary' => $row['summary'],
            ]);

            return ['ok' => true];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('ETK restore snapshot error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'error' => 'Falha ao restaurar atualização anterior.'];
        }
    }

    public function saveHomeSettings(array $payload, Auth $auth, array $actor): array
    {
        $slidesInput = $payload['slides'] ?? [];
        $clientsInput = $payload['clients'] ?? [];
        $featuredId = trim((string) ($payload['featuredProductId'] ?? ''));
        $cat1Id = trim((string) ($payload['homeFirstCategoryId'] ?? ''));
        $cat2Id = trim((string) ($payload['homeSecondCategoryId'] ?? ''));

        $popupIn = is_array($payload['homePopup'] ?? null) ? $payload['homePopup'] : [];
        $popupActive = !empty($popupIn['active']) ? 1 : 0;
        $popupImage = Security::sanitizeUrl((string) ($popupIn['imageUrl'] ?? ''), true, false);
        $popupLink = Security::sanitizeUrl((string) ($popupIn['linkUrl'] ?? ''), true, true);
        if ($popupActive && $popupImage === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Para ativar o Pop-up da Home, informe uma imagem válida.'];
        }

        $cleanSlides = [];
        for ($i = 0; $i < 3; $i++) {
            $s = $slidesInput[$i] ?? [];
            $desktopImg = Security::sanitizeUrl((string) ($s['desktopImageUrl'] ?? ''), true, false);
            $mobileImg = Security::sanitizeUrl((string) ($s['mobileImageUrl'] ?? ''), true, false);
            $linkUrl = Security::sanitizeUrl((string) ($s['linkUrl'] ?? ''), true, true);
            $active = !empty($s['active']);

            if ($active && $desktopImg === '') {
                return ['ok' => false, 'status' => 422, 'error' => 'Slide ' . ($i + 1) . ' ativo precisa de uma URL/imagem Desktop válida.'];
            }

            $cleanSlides[] = [
                'id'              => 'slide-' . ($i + 1),
                'position'        => $i + 1,
                'active'          => $active ? 1 : 0,
                'title'           => trim((string) ($s['title'] ?? ('Slide ' . ($i + 1)))),
                'subtitle'        => trim((string) ($s['subtitle'] ?? '')),
                'cta_label'       => trim((string) ($s['ctaLabel'] ?? '')),
                'link_url'        => $linkUrl,
                'desktop_image'   => $desktopImg,
                'mobile_image'    => $mobileImg !== '' ? $mobileImg : $desktopImg,
            ];
        }

        $cleanClients = [];
        $pos = 1;
        foreach ($clientsInput as $rawLine) {
            $url = Security::sanitizeUrl((string) $rawLine, true, false);
            if ($url !== '') {
                $cleanClients[] = [
                    'id'       => 'cli-' . $pos,
                    'position' => $pos,
                    'name'     => 'Cliente ' . $pos,
                    'logo_url' => $url,
                ];
                $pos++;
            }
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Atualização da aba Home');

        $this->pdo->beginTransaction();
        try {
            $stmtSlide = $this->pdo->prepare(
                'INSERT INTO slides (id, position, active, title, subtitle, cta_label, link_url, desktop_image_url, mobile_image_url)
                 VALUES (:id, :pos, :act, :title, :sub, :cta, :link, :dimg, :mimg)
                 ON DUPLICATE KEY UPDATE
                   active = VALUES(active),
                   title = VALUES(title),
                   subtitle = VALUES(subtitle),
                   cta_label = VALUES(cta_label),
                   link_url = VALUES(link_url),
                   desktop_image_url = VALUES(desktop_image_url),
                   mobile_image_url = VALUES(mobile_image_url)'
            );
            foreach ($cleanSlides as $cs) {
                $stmtSlide->execute([
                    ':id'    => $cs['id'],
                    ':pos'   => $cs['position'],
                    ':act'   => $cs['active'],
                    ':title' => $cs['title'],
                    ':sub'   => $cs['subtitle'],
                    ':cta'   => $cs['cta_label'],
                    ':link'  => $cs['link_url'],
                    ':dimg'  => $cs['desktop_image'],
                    ':mimg'  => $cs['mobile_image'],
                ]);
            }

            $this->pdo->prepare(
                'UPDATE site_settings
                 SET featured_product_id = :feat,
                     home_first_category_id = :c1,
                     home_second_category_id = :c2,
                     popup_active = :pop_act,
                     popup_image_url = :pop_img,
                     popup_link_url = :pop_link
                 WHERE id = 1'
            )->execute([
                ':feat'     => $featuredId,
                ':c1'       => $cat1Id,
                ':c2'       => $cat2Id,
                ':pop_act'  => $popupActive,
                ':pop_img'  => $popupImage,
                ':pop_link' => $popupLink,
            ]);

            $this->pdo->exec('DELETE FROM clients');
            $clStmt = $this->pdo->prepare('INSERT INTO clients (id, position, name, logo_url, active) VALUES (:id, :pos, :name, :url, 1)');
            foreach ($cleanClients as $cl) {
                $clStmt->execute([
                    ':id'   => $cl['id'],
                    ':pos'  => $cl['position'],
                    ':name' => $cl['name'],
                    ':url'  => $cl['logo_url'],
                ]);
            }

            $this->pdo->commit();
            $auth->logAudit($actor['id'], $actor['username'], 'update_home', 'home', '1', ['clients_count' => count($cleanClients)]);
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('ETK saveHomeSettings error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'error' => 'Erro ao salvar configurações da Home.'];
        }
    }

    public function saveCategory(array $payload, Auth $auth, array $actor): array
    {
        $id = trim((string) ($payload['id'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));
        $desc = trim((string) ($payload['description'] ?? ''));
        $active = !empty($payload['active']) ? 1 : 0;
        $extraFields = is_array($payload['extraTechFields'] ?? null) ? $payload['extraTechFields'] : [];
        $techFields = self::normalizeCategoryTechFields($extraFields);

        if ($name === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'O nome da categoria é obrigatório.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Categoria: ' . $name);

        if ($id !== '') {
            $slug = $this->ensureUniqueSlug('categories', $name, $id);
            $stmt = $this->pdo->prepare(
                'UPDATE categories SET slug = :slug, name = :name, description = :desc, tech_fields_json = :tf, active = :act WHERE id = :id'
            );
            $stmt->execute([
                ':slug' => $slug,
                ':name' => $name,
                ':desc' => $desc,
                ':tf'   => json_encode($techFields, JSON_UNESCAPED_UNICODE),
                ':act'  => $active,
                ':id'   => $id,
            ]);
            $auth->logAudit($actor['id'], $actor['username'], 'update_category', 'category', $id, ['name' => $name]);
            return ['ok' => true, 'id' => $id];
        }

        $newId = 'cat-' . bin2hex(random_bytes(5));
        $slug = $this->ensureUniqueSlug('categories', $name, null);
        $maxOrder = (int) $this->pdo->query('SELECT COALESCE(MAX(sort_order), 0) FROM categories')->fetchColumn();

        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (id, slug, name, description, tech_fields_json, active, sort_order)
             VALUES (:id, :slug, :name, :desc, :tf, :act, :ord)'
        );
        $stmt->execute([
            ':id'   => $newId,
            ':slug' => $slug,
            ':name' => $name,
            ':desc' => $desc,
            ':tf'   => json_encode($techFields, JSON_UNESCAPED_UNICODE),
            ':act'  => $active,
            ':ord'  => $maxOrder + 1,
        ]);

        $auth->logAudit($actor['id'], $actor['username'], 'create_category', 'category', $newId, ['name' => $name]);
        return ['ok' => true, 'id' => $newId];
    }

    public function toggleCategory(string $categoryId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, active FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $categoryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Categoria não encontrada.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Alternar categoria: ' . $row['name']);
        $next = (int) $row['active'] === 1 ? 0 : 1;
        $this->pdo->prepare('UPDATE categories SET active = :a WHERE id = :id')->execute([':a' => $next, ':id' => $categoryId]);
        $auth->logAudit($actor['id'], $actor['username'], 'toggle_category', 'category', $categoryId, ['active' => (bool) $next]);
        return ['ok' => true, 'active' => (bool) $next];
    }

    public function saveProduct(array $payload, Auth $auth, array $actor): array
    {
        $id = trim((string) ($payload['id'] ?? ''));
        $code = trim((string) ($payload['code'] ?? ''));
        $categoryId = trim((string) ($payload['categoryId'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));
        $imageUrl = Security::sanitizeUrl((string) ($payload['imageUrl'] ?? ''), true, false);
        $shortDesc = trim((string) ($payload['shortDescription'] ?? ''));
        $s1Label = trim((string) ($payload['highlightStat1Label'] ?? ''));
        $s1Val = trim((string) ($payload['highlightStat1Value'] ?? ''));
        $s2Label = trim((string) ($payload['highlightStat2Label'] ?? ''));
        $s2Val = trim((string) ($payload['highlightStat2Value'] ?? ''));
        $specs = is_array($payload['specs'] ?? null)
            ? array_values(array_filter(array_map(fn($x) => trim((string) $x), $payload['specs'])))
            : [];
        $active = !empty($payload['active']) ? 1 : 0;

        $sheetIn = is_array($payload['technicalSheet'] ?? null) ? $payload['technicalSheet'] : [];
        $technicalSheet = [
            'modelo'           => trim((string) ($sheetIn['modelo'] ?? $code)),
            'capacidade'       => trim((string) ($sheetIn['capacidade'] ?? '')),
            'dimensoes'        => trim((string) ($sheetIn['dimensoes'] ?? '')),
            'pesoBruto'        => trim((string) ($sheetIn['pesoBruto'] ?? '')),
            'potenciaConexao'  => trim((string) ($sheetIn['potenciaConexao'] ?? '')),
            'dimensoesEmbalada'=> trim((string) ($sheetIn['dimensoesEmbalada'] ?? '')),
            'espacamentos'     => trim((string) ($sheetIn['espacamentos'] ?? '')),
            'certificacoes'    => trim((string) ($sheetIn['certificacoes'] ?? '')),
        ];

        if ($code === '' || $name === '' || $categoryId === '' || $imageUrl === '' || $shortDesc === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Preencha código, categoria, nome, imagem válida e descrição curta.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Produto: ' . $code);

        if ($id !== '') {
            $slug = $this->ensureUniqueSlug('products', $name, $id);
            $stmt = $this->pdo->prepare(
                'UPDATE products SET
                   slug = :slug, code = :code, name = :name, category_id = :cid, active = :act,
                   image_url = :img, short_description = :sdesc,
                   stat1_label = :s1l, stat1_value = :s1v, stat2_label = :s2l, stat2_value = :s2v,
                   specs_json = :specs, tech_sheet_json = :sheet
                 WHERE id = :id'
            );
            $stmt->execute([
                ':slug'  => $slug,
                ':code'  => $code,
                ':name'  => $name,
                ':cid'   => $categoryId,
                ':act'   => $active,
                ':img'   => $imageUrl,
                ':sdesc' => $shortDesc,
                ':s1l'   => $s1Label,
                ':s1v'   => $s1Val,
                ':s2l'   => $s2Label,
                ':s2v'   => $s2Val,
                ':specs' => json_encode($specs, JSON_UNESCAPED_UNICODE),
                ':sheet' => json_encode($technicalSheet, JSON_UNESCAPED_UNICODE),
                ':id'    => $id,
            ]);
            $auth->logAudit($actor['id'], $actor['username'], 'update_product', 'product', $id, ['code' => $code]);
            if ($active === 0) {
                $this->autoDeactivateEmptyCategory($categoryId, $auth, $actor);
            }
            return ['ok' => true, 'id' => $id];
        }

        $newId = 'prod-' . bin2hex(random_bytes(5));
        $slug = $this->ensureUniqueSlug('products', $name, null);
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (id, slug, code, name, category_id, active, badge, image_url, short_description, stat1_label, stat1_value, stat2_label, stat2_value, specs_json, tech_sheet_json, sort_order)
             VALUES (:id, :slug, :code, :name, :cid, :act, :badge, :img, :sdesc, :s1l, :s1v, :s2l, :s2v, :specs, :sheet, 0)'
        );
        $stmt->execute([
            ':id'    => $newId,
            ':slug'  => $slug,
            ':code'  => $code,
            ':name'  => $name,
            ':cid'   => $categoryId,
            ':act'   => $active,
            ':badge' => 'Novo',
            ':img'   => $imageUrl,
            ':sdesc' => $shortDesc,
            ':s1l'   => $s1Label,
            ':s1v'   => $s1Val,
            ':s2l'   => $s2Label,
            ':s2v'   => $s2Val,
            ':specs' => json_encode($specs, JSON_UNESCAPED_UNICODE),
            ':sheet' => json_encode($technicalSheet, JSON_UNESCAPED_UNICODE),
        ]);

        $auth->logAudit($actor['id'], $actor['username'], 'create_product', 'product', $newId, ['code' => $code]);
        return ['ok' => true, 'id' => $newId];
    }

    public function toggleProduct(string $productId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare('SELECT id, code, category_id, active FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $productId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Produto não encontrado.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Alternar produto: ' . $row['code']);
        $next = (int) $row['active'] === 1 ? 0 : 1;
        $this->pdo->prepare('UPDATE products SET active = :a WHERE id = :id')->execute([':a' => $next, ':id' => $productId]);
        $auth->logAudit($actor['id'], $actor['username'], 'toggle_product', 'product', $productId, ['active' => (bool) $next]);

        if ($next === 0) {
            $this->autoDeactivateEmptyCategory((string) $row['category_id'], $auth, $actor);
        }

        return ['ok' => true, 'active' => (bool) $next];
    }

    private function autoDeactivateEmptyCategory(string $categoryId, Auth $auth, array $actor): void
    {
        if ($categoryId === '') {
            return;
        }
        $cntStmt = $this->pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = :cid AND active = 1');
        $cntStmt->execute([':cid' => $categoryId]);
        $activeCount = (int) $cntStmt->fetchColumn();
        if ($activeCount === 0) {
            $this->pdo->prepare('UPDATE categories SET active = 0 WHERE id = :cid AND active = 1')
                ->execute([':cid' => $categoryId]);
            $auth->logAudit($actor['id'], $actor['username'], 'auto_deactivate_category', 'category', $categoryId, [
                'reason' => 'all_products_deactivated',
            ]);
        }
    }

    public function togglePart(string $partId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare('SELECT id, code, active FROM parts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $partId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Peça não encontrada.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Alternar peça: ' . $row['code']);
        $next = (int) $row['active'] === 1 ? 0 : 1;
        $this->pdo->prepare('UPDATE parts SET active = :a WHERE id = :id')->execute([':a' => $next, ':id' => $partId]);
        $auth->logAudit($actor['id'], $actor['username'], 'toggle_part', 'part', $partId, ['active' => (bool) $next]);
        return ['ok' => true, 'active' => (bool) $next];
    }

    public function savePart(array $payload, Auth $auth, array $actor): array
    {
        $productId = trim((string) ($payload['productId'] ?? ''));
        $code = trim((string) ($payload['code'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));
        $imageUrl = Security::sanitizeUrl((string) ($payload['imageUrl'] ?? ''), true, false);

        if ($productId === '' || $code === '' || $name === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Selecione o produto e preencha código e nome da peça.'];
        }

        if (!empty($payload['imageUrl']) && $imageUrl === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'URL de imagem da peça inválida.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Nova peça: ' . $code);
        $newId = 'part-' . bin2hex(random_bytes(5));
        $stmt = $this->pdo->prepare(
            'INSERT INTO parts (id, product_id, code, name, image_url, active) VALUES (:id, :pid, :code, :name, :img, 1)'
        );
        $stmt->execute([
            ':id'   => $newId,
            ':pid'  => $productId,
            ':code' => $code,
            ':name' => $name,
            ':img'  => $imageUrl,
        ]);

        $auth->logAudit($actor['id'], $actor['username'], 'create_part', 'part', $newId, ['code' => $code]);
        return ['ok' => true, 'id' => $newId];
    }

    public function deletePart(string $partId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare('SELECT id, code FROM parts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $partId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Peça não encontrada.'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Remover peça: ' . $row['code']);
        $this->pdo->prepare('DELETE FROM parts WHERE id = :id')->execute([':id' => $partId]);
        $auth->logAudit($actor['id'], $actor['username'], 'delete_part', 'part', $partId, ['code' => $row['code']]);
        return ['ok' => true];
    }

    public function saveAboutSettings(array $payload, Auth $auth, array $actor): array
    {
        $c = $payload['contactInfo'] ?? [];
        $trust = $payload['trustSection'] ?? [];
        $faqs = is_array($payload['faqs'] ?? null) ? $payload['faqs'] : [];

        $waNum = preg_replace('/\D+/', '', (string) ($c['whatsappNumber'] ?? ''));
        $waDisp = trim((string) ($c['whatsappDisplay'] ?? ''));
        if ($waNum === '' || $waDisp === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Informe o WhatsApp (número e exibição).'];
        }

        $this->saveSnapshot($actor['id'], $actor['username'], 'Atualização da aba Sobre ETK');

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'UPDATE site_settings SET
                   whatsapp_number = :wa_num,
                   whatsapp_display = :wa_disp,
                   phone_display = :phone,
                   email = :email,
                   support_email = :sup_email,
                   support_hours = :hours,
                   tagline = :tagline,
                   trust_title = :ttitle,
                   trust_description = :tdesc
                 WHERE id = 1'
            )->execute([
                ':wa_num'    => $waNum,
                ':wa_disp'   => $waDisp,
                ':phone'     => trim((string) ($c['phoneDisplay'] ?? '')),
                ':email'     => trim((string) ($c['email'] ?? '')),
                ':sup_email' => trim((string) ($c['supportEmail'] ?? '')),
                ':hours'     => trim((string) ($c['supportHours'] ?? '')),
                ':tagline'   => trim((string) ($c['tagline'] ?? '')),
                ':ttitle'    => trim((string) ($trust['title'] ?? 'Por que confiar na ETK')),
                ':tdesc'     => trim((string) ($trust['description'] ?? '')),
            ]);

            $mStmt = $this->pdo->prepare(
                'INSERT INTO trust_metrics (id, position, metric_value, metric_label)
                 VALUES (:id, :pos, :val, :lbl)
                 ON DUPLICATE KEY UPDATE metric_value = VALUES(metric_value), metric_label = VALUES(metric_label)'
            );
            $metrics = is_array($trust['metrics'] ?? null) ? $trust['metrics'] : [];
            for ($i = 0; $i < 4; $i++) {
                $m = $metrics[$i] ?? [];
                $mStmt->execute([
                    ':id'  => 'm-' . ($i + 1),
                    ':pos' => $i + 1,
                    ':val' => trim((string) ($m['value'] ?? '')),
                    ':lbl' => trim((string) ($m['label'] ?? '')),
                ]);
            }

            $fStmt = $this->pdo->prepare(
                'INSERT INTO faqs (id, position, question, answer, active)
                 VALUES (:id, :pos, :q, :a, 1)
                 ON DUPLICATE KEY UPDATE question = VALUES(question), answer = VALUES(answer)'
            );
            for ($i = 0; $i < 5; $i++) {
                $fq = $faqs[$i] ?? [];
                $q = trim((string) ($fq['question'] ?? ''));
                $a = trim((string) ($fq['answer'] ?? ''));
                if ($q === '' || $a === '') {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'status' => 422, 'error' => 'Todas as 5 perguntas frequentes precisam de pergunta e resposta.'];
                }
                $fStmt->execute([
                    ':id'  => 'faq-' . ($i + 1),
                    ':pos' => $i + 1,
                    ':q'   => $q,
                    ':a'   => $a,
                ]);
            }

            $this->pdo->commit();
            $auth->logAudit($actor['id'], $actor['username'], 'update_about', 'about', '1', []);
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log('ETK saveAboutSettings error: ' . $e->getMessage());
            return ['ok' => false, 'status' => 500, 'error' => 'Erro ao salvar configurações Sobre ETK.'];
        }
    }

    public function listAuditLogs(int $limit = 60): array
    {
        $limit = max(1, min(200, $limit));
        $stmt = $this->pdo->prepare(
            'SELECT id, actor_username, action, entity_type, entity_id, details_json, ip_address, created_at
             FROM audit_logs
             ORDER BY id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function listRepresentatives(bool $onlyPublic = false): array
    {
        if ($onlyPublic) {
            $stmt = $this->pdo->query(
                "SELECT id, name, phone, email, gender, state_uf, city, region, active, created_at
                 FROM representatives
                 WHERE status = 'approved' AND active = 1
                 ORDER BY region ASC, state_uf ASC, name ASC"
            );
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $stmt = $this->pdo->query(
            'SELECT * FROM representatives ORDER BY CASE WHEN status = \'pending\' THEN 0 ELSE 1 END, created_at DESC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function submitRepresentativeApplication(array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $gender = strtolower(trim((string) ($payload['gender'] ?? 'outro')));
        if (!in_array($gender, ['masculino', 'feminino', 'outro'], true)) {
            $gender = 'outro';
        }
        $stateUf = strtoupper(substr(trim((string) ($payload['state_uf'] ?? '')), 0, 2));
        $city = trim((string) ($payload['city'] ?? ''));
        $region = trim((string) ($payload['region'] ?? ''));
        $hasCommercialExp = !empty($payload['has_commercial_exp']) ? 1 : 0;
        $expPeriod = $hasCommercialExp ? trim((string) ($payload['exp_period'] ?? '')) : '';
        $foodEquipmentExp = ($hasCommercialExp && !empty($payload['food_equipment_exp'])) ? 1 : 0;

        $digits = preg_replace('/\D+/', '', $phone);
        if ($name === '' || strlen($digits) < 10 || $stateUf === '' || $city === '' || $region === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Preencha nome, WhatsApp/contato válido, região, estado e cidade.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 422, 'error' => 'E-mail inválido.'];
        }
        if ($hasCommercialExp && $expPeriod === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Informe o período de atuação na área comercial.'];
        }

        $newId = 'rep-' . bin2hex(random_bytes(5));
        $stmt = $this->pdo->prepare(
            'INSERT INTO representatives (id, name, phone, email, gender, state_uf, city, region, has_commercial_exp, exp_period, food_equipment_exp, status, active)
             VALUES (:id, :name, :phone, :email, :gender, :uf, :city, :region, :has_exp, :period, :food_exp, \'pending\', 0)'
        );
        $stmt->execute([
            ':id'       => $newId,
            ':name'     => $name,
            ':phone'    => $phone,
            ':email'    => $email,
            ':gender'   => $gender,
            ':uf'       => $stateUf,
            ':city'     => $city,
            ':region'   => $region,
            ':has_exp'  => $hasCommercialExp,
            ':period'   => $expPeriod,
            ':food_exp' => $foodEquipmentExp,
        ]);

        return ['ok' => true, 'id' => $newId];
    }

    public function createRepresentativeDirect(array $payload, Auth $auth, array $actor): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $region = trim((string) ($payload['region'] ?? ''));
        $stateUf = strtoupper(substr(trim((string) ($payload['state_uf'] ?? '')), 0, 2));
        $city = trim((string) ($payload['city'] ?? ''));
        $gender = strtolower(trim((string) ($payload['gender'] ?? 'outro')));
        if (!in_array($gender, ['masculino', 'feminino', 'outro'], true)) {
            $gender = 'outro';
        }
        $active = !empty($payload['active']) ? 1 : 0;

        if ($name === '' || $phone === '' || $region === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Preencha nome, contato e região do representante.'];
        }

        $newId = 'rep-' . bin2hex(random_bytes(5));
        $stmt = $this->pdo->prepare(
            'INSERT INTO representatives (id, name, phone, email, gender, state_uf, city, region, status, active, approved_by, approved_at)
             VALUES (:id, :name, :phone, :email, :gender, :uf, :city, :region, \'approved\', :act, :aby, NOW())'
        );
        $stmt->execute([
            ':id'     => $newId,
            ':name'   => $name,
            ':phone'  => $phone,
            ':email'  => trim((string) ($payload['email'] ?? '')),
            ':gender' => $gender,
            ':uf'     => $stateUf,
            ':city'   => $city,
            ':region' => $region,
            ':act'    => $active,
            ':aby'    => $actor['id'],
        ]);

        $auth->logAudit($actor['id'], $actor['username'], 'create_representative', 'representative', $newId, ['name' => $name, 'region' => $region]);
        return ['ok' => true, 'id' => $newId];
    }

    public function approveRepresentative(string $repId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM representatives WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $repId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Solicitação de representante não encontrada.'];
        }

        $this->pdo->prepare(
            "UPDATE representatives SET status = 'approved', active = 1, approved_by = :aby, approved_at = NOW() WHERE id = :id"
        )->execute([':aby' => $actor['id'], ':id' => $repId]);

        $auth->logAudit($actor['id'], $actor['username'], 'approve_representative', 'representative', $repId, [
            'name'   => $row['name'],
            'region' => $row['region'],
        ]);

        return [
            'ok'             => true,
            'representative' => [
                'id'     => $row['id'],
                'name'   => $row['name'],
                'phone'  => $row['phone'],
                'gender' => $row['gender'],
                'region' => $row['region'],
            ],
        ];
    }

    public function toggleRepresentative(string $repId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare("SELECT id, name, active, status FROM representatives WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $repId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Representante não encontrado.'];
        }

        $next = (int) $row['active'] === 1 ? 0 : 1;
        $this->pdo->prepare('UPDATE representatives SET active = :a WHERE id = :id')->execute([':a' => $next, ':id' => $repId]);
        $auth->logAudit($actor['id'], $actor['username'], 'toggle_representative', 'representative', $repId, ['active' => (bool) $next]);
        return ['ok' => true, 'active' => (bool) $next];
    }

    public function updateRepresentative(string $repId, array $payload, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare("SELECT id, status FROM representatives WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $repId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Representante não encontrado.'];
        }

        $name = trim((string) ($payload['name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $region = trim((string) ($payload['region'] ?? ''));
        $stateUf = strtoupper(substr(trim((string) ($payload['state_uf'] ?? '')), 0, 2));
        $city = trim((string) ($payload['city'] ?? ''));
        $gender = strtolower(trim((string) ($payload['gender'] ?? 'outro')));
        if (!in_array($gender, ['masculino', 'feminino', 'outro'], true)) {
            $gender = 'outro';
        }
        $active = !empty($payload['active']) ? 1 : 0;

        if ($name === '' || $phone === '' || $region === '') {
            return ['ok' => false, 'status' => 422, 'error' => 'Preencha nome, contato e região do representante.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'status' => 422, 'error' => 'E-mail inválido.'];
        }

        $this->pdo->prepare(
            'UPDATE representatives
             SET name = :name, phone = :phone, email = :email, gender = :gender,
                 region = :region, state_uf = :uf, city = :city, active = :act
             WHERE id = :id'
        )->execute([
            ':name'   => $name,
            ':phone'  => $phone,
            ':email'  => $email,
            ':gender' => $gender,
            ':region' => $region,
            ':uf'     => $stateUf,
            ':city'   => $city,
            ':act'    => $active,
            ':id'     => $repId,
        ]);

        $auth->logAudit($actor['id'], $actor['username'], 'update_representative', 'representative', $repId, ['name' => $name, 'region' => $region]);
        return ['ok' => true, 'id' => $repId];
    }

    public function deleteRepresentative(string $repId, Auth $auth, array $actor): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name FROM representatives WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $repId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => false, 'status' => 404, 'error' => 'Representante não encontrado.'];
        }

        $this->pdo->prepare('DELETE FROM representatives WHERE id = :id')->execute([':id' => $repId]);
        $auth->logAudit($actor['id'], $actor['username'], 'delete_representative', 'representative', $repId, ['name' => $row['name']]);
        return ['ok' => true];
    }

    private function ensureUniqueSlug(string $table, string $name, ?string $ignoreId): string
    {
        $base = Security::slugify($name);
        $candidate = $base;
        $counter = 2;

        while (true) {
            if ($ignoreId !== null) {
                $stmt = $this->pdo->prepare("SELECT id FROM {$table} WHERE slug = :s AND id <> :id LIMIT 1");
                $stmt->execute([':s' => $candidate, ':id' => $ignoreId]);
            } else {
                $stmt = $this->pdo->prepare("SELECT id FROM {$table} WHERE slug = :s LIMIT 1");
                $stmt->execute([':s' => $candidate]);
            }

            if (!$stmt->fetch()) {
                return $candidate;
            }
            $candidate = $base . '-' . $counter;
            $counter++;
        }
    }
}
