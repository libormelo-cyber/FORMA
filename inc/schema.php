<?php
declare(strict_types=1);

function install_schema(): void
{
    $sqlite = db_driver() === 'sqlite';
    $id = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
    $eng = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci';
    $key = $sqlite ? 'VARCHAR(100)' : 'VARCHAR(100)';

    $t = [];
    $t[] = "CREATE TABLE IF NOT EXISTS settings (k $key PRIMARY KEY, v TEXT)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS users (
        id $id, email VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL DEFAULT '',
        pass_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'admin', created DATETIME NOT NULL)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS series (
        id $id, slug VARCHAR(120) NOT NULL UNIQUE, name VARCHAR(160) NOT NULL, tagline VARCHAR(255) NOT NULL DEFAULT '',
        description TEXT, image VARCHAR(80), sort $int NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS categories (
        id $id, series_id $int NOT NULL, slug VARCHAR(120) NOT NULL, name VARCHAR(160) NOT NULL,
        description TEXT, sort $int NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1,
        UNIQUE (series_id, slug))$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS products (
        id $id, category_id $int NOT NULL, name VARCHAR(255) NOT NULL, slug VARCHAR(190) NOT NULL UNIQUE,
        code VARCHAR(40) NOT NULL DEFAULT '', manufacturer VARCHAR(120) NOT NULL DEFAULT '',
        perex VARCHAR(500) NOT NULL DEFAULT '', description TEXT, params TEXT, unit VARCHAR(30) NOT NULL DEFAULT 'balení',
        image VARCHAR(80), sort $int NOT NULL DEFAULT 0, featured TINYINT NOT NULL DEFAULT 0, active TINYINT NOT NULL DEFAULT 1,
        created DATETIME NOT NULL)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS news (
        id $id, title VARCHAR(255) NOT NULL, slug VARCHAR(190) NOT NULL UNIQUE, perex VARCHAR(500) NOT NULL DEFAULT '',
        body TEXT, image VARCHAR(80), published_at DATETIME NOT NULL, active TINYINT NOT NULL DEFAULT 1)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS inquiries (
        id $id, created DATETIME NOT NULL, name VARCHAR(160) NOT NULL, company VARCHAR(190) NOT NULL DEFAULT '',
        ico VARCHAR(20) NOT NULL DEFAULT '', email VARCHAR(190) NOT NULL, phone VARCHAR(50) NOT NULL DEFAULT '',
        message TEXT, status VARCHAR(20) NOT NULL DEFAULT 'new', note TEXT, ip VARCHAR(45) NOT NULL DEFAULT '',
        mail_sent TINYINT NOT NULL DEFAULT 0)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS inquiry_items (
        id $id, inquiry_id $int NOT NULL, product_id $int, name VARCHAR(255) NOT NULL, qty $int NOT NULL DEFAULT 1,
        unit VARCHAR(30) NOT NULL DEFAULT '')$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS downloads (
        id $id, title VARCHAR(190) NOT NULL, file VARCHAR(120) NOT NULL, sort $int NOT NULL DEFAULT 0)$eng";
    $t[] = "CREATE TABLE IF NOT EXISTS rate_log (id $id, k VARCHAR(120) NOT NULL, created DATETIME NOT NULL)$eng";

    foreach ($t as $sql) {
        db()->exec($sql);
    }
    $idx = [
        'CREATE INDEX idx_products_cat ON products (category_id, active)',
        'CREATE INDEX idx_inq_status ON inquiries (status, created)',
        'CREATE INDEX idx_rate ON rate_log (k, created)',
        'CREATE INDEX idx_items_inq ON inquiry_items (inquiry_id)',
    ];
    foreach ($idx as $sql) {
        try {
            db()->exec($sql);
        } catch (Throwable $e) { /* už existuje */
        }
    }
}

function default_settings(): array
{
    return [
        'company_name' => 'Qualitop s.r.o.',
        'company_tagline' => 'velkoobchod s papírovým zbožím',
        'address' => "Orlovská 345/156\n713 00 Ostrava – Heřmanice",
        'ico' => '61942936',
        'dic' => 'CZ61942936',
        'register' => 'Společnost je zapsána u Obchodního rejstříku vedeného Krajským soudem v Ostravě, oddíl C, vložka 7165.',
        'phone' => '+420 596 236 427',
        'email' => 'info@qualitop.cz',
        'sales_name' => 'Romana Kejval Grušková',
        'sales_email' => 'odbyt-ostrava@qualitop.cz',
        'sales_phone' => '+420 596 236 427',
        'inquiry_email' => 'odbyt-ostrava@qualitop.cz',
        'mail_from' => 'web@qualitop.cz',
        'hero_title' => 'Papírové hygienické zboží pro firmy, provozovny i prodejny',
        'hero_text' => 'Velkoobchod Qualitop dodává toaletní papír, papírové ručníky, kuchyňské role a ubrousky. Skladem, s dopravou zdarma až ke klientovi.',
        'usp' => "Od roku 1994|Rodinná firma s tradicí od roku 1994.\n300 položek skladem|Vše připraveno k okamžitému odběru.\nDoprava zdarma|Dodání až ke klientovi.\nVýroba na míru|Vy navrhnete, my vyrobíme.\nDlouhodobá spolupráce|Proklientský přístup a stálé ceny.",
        'meta_description' => 'Qualitop – velkoobchod s papírovým hygienickým zbožím. Toaletní papír, ručníky, kuchyňské role, ubrousky. Ostrava.',
    ];
}

/** Formát: "# slug|Název|Tagline", "## slug|Název kategorie", pak řádky = názvy produktů. */
function seed_catalog(?string $seedDir = null): void
{
    $data = <<<'TXT'
# puffi|Puffi|Toaletní papír a kuchyňské role pro domácnosti
## toaletni-papir-malo-spotrebitelsky|Toaletní papír málo spotřebitelský
Puffi Etno
Puffi Expert
Puffi Familijny
Puffi Heřmánkový 16
Puffi Lumio
Puffi Magic
Puffi Mango
Puffi Heřmánkový
## kuchynske-role|Kuchyňské role
Puffi Bigi
Puffi Duo
Puffi Flexi
Puffi Vivo
# snuffi|Snuffi|Výhodný toaletní papír pro malospotřebitele
## toaletni-papir-malo-spotrebitelsky|Toaletní papír málo spotřebitelský
Snuffi Budget
Snuffi Profi
# cliro|Cliro|Recyklovaný papír pro provozovny
## toaletni-papir-malo-spotrebitelsky|Toaletní papír málo spotřebitelský
Recyklovaný toaletní papír málo spotřebitelský, tedy ideální do každé domácnosti. CLIRO 400 s návinem 34 a Cliro 1000 s návinem 66 metrů je určen pro běžného malospotřebitele. V balení je nejčastěji 24 nebo 32 roliček. Můžete vybírat mezi jednovrstvým nebo dvojvrstvým provedením v barvě bílé, růžové, zelené a žluté. Pevný, a přesto šetrný.
Cliro 400
Cliro 30
Cliro 1000 Bílý
## toaletni-papir-do-zasobniku|Toaletní papír do zásobníku
Jednovrstvý nebo dvojvrstvý toaletní papír CLIRO JUMBO, vhodný do zásobníku. Jde o recyklovaný materiál, perforovaný, šedé barvy různé intenzity. Stupeň bělosti se pohybuje od 65 do 75 %. Role o návinu od 130 m až do 300 m pohodlně vystačí do běžných provozoven, jako jsou restaurace, hotely, penziony a zdravotnická zařízení. K odběru pouze celá balení. V jednom balení je 6 rolí a palety obsahují 48, 80 nebo 96 balení.
Cliro - Jumbo 190 1.vr. šedý
Cliro - Jumbo 240 1.vr. šedý
Cliro - Jumbo 280 1.vr. šedý
Cliro - Jumbo 190 2.vr. 65% bělost
Cliro - Jumbo 240 2.vr. 65% bělost
Cliro - Jumbo 280 2.vr. 65% bělost
Cliro - Jumbo 190 2.vr. 75% bělost
Cliro - Jumbo 240 2.vr. 75% bělost
Cliro - Jumbo 280 2.vr. 75% bělost
## rucniky-na-roli-midi-max|Ručníky na roli Midi Max
Cliro - Ručník Midi 1-vr. 65m zelený
Cliro - Ručník Maxi 1-vr. 150m zelený
Cliro - Ručník Midi 2-vr. 60m 75% bělost
Cliro - Ručník Maxi 2-vr. 138m 75% bělost
## prumyslove-role|Průmyslové role
Cliro - Servis 1-vr. zelený
Cliro - Servis 2-vr. zelený
Cliro - Servis 2-vr. modrý
## rucniky-zz-25x23|Ručníky ZZ 20x25
Cliro - Ručník Z-Z 1.vr 5000ks 20x25 zelený
Cliro - Ručník Z-Z 1.vr 5000ks 20x25 šedý
Cliro - Ručník Z-Z 1.vr 4000ks 20x25 75% bělost
Cliro - Ručník Z-Z 1.vr 5000ks 20x25 75% bělost
# cliro-premium|Cliro Premium|Bílé skládané ručníky ZZ
## rucniky-zz-25x23|Ručníky ZZ 25x23
Cliro - Ručník Z-Z 2-vr. 3000ks 25x23 65% bělost
Cliro - Ručník Z-Z 2-vr. 4000ks 25x23 65% bělost
Cliro - Ručník Z-Z 2-vr. 3000ks 25x23 75% bělost
Cliro - Ručník Z-Z 2-vr. 3200ks 25x23 75% bělost
Cliro - Ručník Z-Z 2-vr. 4000ks 25x23 75% bělost
## rucniky-zz-22x23|Ručníky ZZ 22x23
Cliro - Ručník Z-Z 2-vr. 3000ks 22x23 75% bělost
Cliro - Ručník Z-Z 2-vr. 4000ks 22x23 75% bělost
Cliro - Ručník Z-Z 2-vr. 3000ks 22x23 65% bělost
Cliro - Ručník Z-Z 2-vr. 4000ks 22x23 65% bělost
## rucniky-zz-21x23|Ručníky ZZ 21x23
Cliro - Ručník Z-Z 2-vr. 3000ks 21x23 65% bělost
Cliro - Ručník Z-Z 2-vr. 4000ks 21x23 65% bělost
Cliro - Ručník Z-Z 2-vr. 3000ks 21x23 75% bělost
Cliro - Ručník Z-Z 2-vr. 4000ks 21x23 75% bělost
# karen|Karen|Celulózový papír pro provozovny
## toaletni-papir-do-zasobniku|Toaletní papír do zásobníku
Karen - Jumbo 190 2-vr. 130m celulóza
Karen - Jumbo 240 2-vr. 200m celulóza
Karen - Jumbo 280 2-vr. 280m celulóza
Karen - Jumbo 190 2-vr. 150m celulóza bez ražby
Karen - Jumbo 190 2-vr. 180m celulóza SMART
## rucniky-na-roli-midi-max|Ručníky na roli Midi Max
Karen - Ručník Midi 1-vr. 90m celulóza
Karen - Ručník Midi 2-vr. 65m celulóza
Karen - Ručník Maxi 1-vr. 215m celulóza
Karen - Ručník Maxi 2-vr. 110m celulóza
Karen - Ručník Maxi 2-vr. 150m celulóza
## prumyslove-role|Průmyslové role
Karen - Servis 3,2 2-vr. 310m celulóza
Karen - Servis 3,9 2-vr. 380m celulóza
Karen - Servis 7 2-vr. 750m celulóza
Karen - Servis 200 2-vr. 200m lepená celulóza
Karen - Servis 240 2-vr. 240m lepená celulóza
## rucniky-zz-25x23|Ručníky ZZ 25x23
Karen - Ručník Z-Z 1-vr. 4000ks 25x23
Karen - Ručník Z-Z 2-vr. 3000ks 25x23
## karen-pro-domacnosti|Karen pro domácnosti
Toaletní Papír - Karen Home 8
Kuchyňská role - Karen Home
Kuchyňská role - Karen Home MINI
Kuchyňská role - Karen Home MAXI
Kapesníčky v krabičce - Karen 100
Kapesníčky v krabičce - Karen 150
Papírová prostěradla 50/50
Papírová prostěradla 50/80
Papírová prostěradla 60/50
Papírová prostěradla 60/80
Ubrousky Serie 33x33cm 135g
Ubrousky Style 30x30cm 100ks
Ubrousky Style 33x33cm 100ks
# karen-premium-plus|Karen Premium Plus|Prémiová lepená celulóza
## toaletni-papir-do-zasobniku|Toaletní papír do zásobníku
Karen Premium - Jumbo 190 2-vr. 105m lepená celulóza
Karen Premium - Jumbo 240 2-vr. 180m lepená celulóza
Karen Premium - Jumbo 280 2-vr. 265m lepená celulóza
Karen Premium - Skládaný toaletní papír 16x20cm
Karen Premium - Skládaný toaletní papír 16x23cm
## rucniky-na-roli-midi-max|Ručníky na roli Midi Max
Karen Premium Plus - Ručník Maxi 2-vr. 110m lepená celulóza
Karen Premium Plus - Ručník Midi 2-vr. 50m lepená celulóza
## rucniky-zz-25x23|Ručníky ZZ 25x23
Karen Premium - Ručník Z-Z 2-vr. 3000ks 25x23 lepená celulóza
Karen Premium - Ručník Z-Z 2-vr. 3200ks 25x23 lepená celulóza
Karen Premium - Ručník Z-Z 2-vr. 4000ks 25x23 lepená celulóza
## rucniky-zz-22x23|Ručníky ZZ 22x23
Karen Premium Q - Ručník Z-Z 2-vr. 3000ks 22x23 lepená celulóza
Karen Premium Q - Ručník Z-Z 2-vr. 3200ks 22x23 lepená celulóza
Karen Premium Q - Ručník Z-Z 2-vr. 4000ks 22x23 lepená celulóza
## rucniky-zz-21x23|Ručníky ZZ 21x23
Karen Premium E - Ručník Z-Z 2-vr. 3000ks 21x23 lepená celulóza
Karen Premium E - Ručník Z-Z 2-vr. 3200ks 21x23 lepená celulóza
Karen Premium E - Ručník Z-Z 2-vr. 4000ks 21x23 lepená celulóza
# harmony|Harmony|Značkové hygienické zboží
## toaletni-papir-malo-spotrebitelsky|Toaletní papír málo spotřebitelský
Harmasan Mýval
Harmasan Maxi
Harmony Comfort 8
Harmony Comfort 16
Harmony Comfort 24
Harmony Dino 8
Harmony Soft Flora Aroma 8
Harmony Soft 16
Harmony Soft XXL 24
Harmony Exclusive Herbal 8
Harmony Exclusive Pure 8
Harmony Delicate Care Shea Butter
## kuchynske-role|Kuchyňské role
Harmony Everyday 11m
Harmony GoodForFood 2.vr 19m
Harmony CleanExpert 35m
Harmony GoodForFood 3.vr 16m
## papirove-kapesniky|Papírové kapesníky
Harmony Prima 3.vrstvé
Harmony Ladies 3.vrstvé
Harmony Gentleman 3.vrstvé
Harmony Premium 4.vrstvé
## papirove-kapesniky-v-krabicce|Papírové kapesníky v krabičce
Kapesníčky v krabičce - Harmony Universal 150ks 2.vrstvé
Kapesníčky v krabičce - Harmony Cube Box 60ks 3.vrstvé
## ubrousky|Ubrousky
Harmony Prima na stolování
Harmony Professional Gastro 400 1.vrstvé
Harmony Professional Comfort 250 2.vrstvé
Harmony Color 50ks 1.vrstvé - 4 různé barvy
Harmony Různé motivy - 30ks 33x33cm 1.vrstvé
TXT;

    $now = date('Y-m-d H:i:s');
    $sid = $cid = 0;
    $sort = 0;
    $pending = null; // popis kategorie
    foreach (preg_split('~\R~', $data) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (str_starts_with($line, '## ')) {
            [$slug, $name] = explode('|', substr($line, 3));
            q('INSERT INTO categories (series_id, slug, name, sort) VALUES (?,?,?,?)', [$sid, $slug, $name, ++$sort]);
            $cid = (int) db()->lastInsertId();
            continue;
        }
        if (str_starts_with($line, '# ')) {
            [$slug, $name, $tag] = explode('|', substr($line, 2));
            q('INSERT INTO series (slug, name, tagline, sort) VALUES (?,?,?,?)', [$slug, $name, $tag, ++$sort]);
            $sid = (int) db()->lastInsertId();
            continue;
        }
        if (mb_strlen($line) > 120) { // popis kategorie
            q('UPDATE categories SET description = ? WHERE id = ?', [$line, $cid]);
            continue;
        }
        q('INSERT INTO products (category_id, name, slug, params, sort, created) VALUES (?,?,?,?,?,?)',
            [$cid, $line, unique_slug('products', $line), '', ++$sort, $now]);
    }
    seed_enrich($seedDir ?? ROOT . '/tools/seed');
    seed_downloads($seedDir ?? ROOT . '/tools/seed');

    // Zvýrazněné produkty na úvodní stránce
    q("UPDATE products SET featured = 1 WHERE name IN ('Cliro - Jumbo 240 2.vr. 75% bělost','Karen - Jumbo 280 2-vr. 280m celulóza','Karen - Ručník Maxi 2-vr. 110m celulóza','Harmony Comfort 16')");
}

/** Doplní obrázky, kódy, parametry a popisy z exportu starého webu (tools/seed/catalog.json). */
function seed_enrich(string $dir): void
{
    if (!is_file("$dir/catalog.json")) {
        return;
    }
    $data = json_decode((string) file_get_contents("$dir/catalog.json"), true, 512, JSON_THROW_ON_ERROR);
    foreach ($data as $path => $rows) {
        [$series, $cat] = explode('/', $path);
        $ids = q_all('SELECT p.id FROM products p JOIN categories c ON c.id = p.category_id JOIN series s ON s.id = c.series_id
                      WHERE s.slug = ? AND c.slug = ? ORDER BY p.sort', [$series, $cat]);
        if (count($ids) !== count($rows)) {
            throw new RuntimeException("Nesedí počet produktů v kategorii $path");
        }
        foreach ($rows as $i => $r) {
            if ($r['image'] && !is_file(ROOT . '/uploads/' . $r['image'])) {
                copy("$dir/img/{$r['image']}", ROOT . '/uploads/' . $r['image']);
            }
            q('UPDATE products SET code = ?, manufacturer = ?, description = ?, params = ?, image = ? WHERE id = ?',
                [$r['code'], $r['manufacturer'], $r['description'], $r['params'], $r['image'], $ids[$i]['id']]);
        }
    }
}

/** PDF katalogy ke stažení. */
function seed_downloads(string $dir): void
{
    $list = ['katalog-cliro-karen-harmony' => 'Katalog pro provozovny – Cliro, Karen, Harmony', 'katalog-puffi-snuffi' => 'Katalog Puffi & Snuffi'];
    $sort = 0;
    foreach ($list as $slug => $title) {
        $src = "$dir/pdf/$slug.pdf";
        if (!is_file($src)) {
            continue;
        }
        $name = substr(sha1_file($src), 0, 16) . "-$slug.pdf";
        copy($src, ROOT . '/uploads/' . $name);
        q('INSERT INTO downloads (title, file, sort) VALUES (?,?,?)', [$title, $name, ++$sort]);
    }
}
