<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Paritas skema dengan DDL `docs/04-DATABASE.md` §5 (T-011).
 *
 * DDL dokumen dijadikan sumber pembanding langsung (bukan salinan), sehingga
 * perubahan dokumen tanpa perubahan migrasi — atau sebaliknya — langsung gagal.
 *
 * Diuji pada MariaDB saja: generated column STORED, `information_schema`, dan
 * CHECK constraint tidak didukung SQLite (uji lokal), dan migrasi konten
 * memang melewati fitur itu di driver selain mysql/mariadb.
 *
 * RefreshDatabase wajib: uji ini membaca tabel hasil migrasi. Tanpa itu uji
 * hanya lulus di mesin yang kebetulan sudah dimigrasi manual, tetapi gagal di
 * CI yang database-nya kosong.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    /** @var TestCase $this */
    if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
        $this->markTestSkipped('Paritas skema 04 §5 diuji pada MariaDB (CI).');
    }
});

/**
 * Baris dokumen 04 (di-cache per proses).
 *
 * Memakai `dirname(__DIR__, 3)` agar tetap bisa dipanggil saat Pest menyusun
 * dataset, yaitu sebelum container aplikasi siap.
 *
 * @return list<string>
 */
function parityDocument(): array
{
    /** @var list<string>|null $lines */
    static $lines = null;

    if ($lines === null) {
        $path = dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'docs'.DIRECTORY_SEPARATOR.'04-DATABASE.md';
        $lines = is_file($path) ? preg_split('/\R/', (string) file_get_contents($path)) ?: [] : [];
    }

    return $lines;
}

/**
 * Blok DDL satu tabel dari dokumen.
 *
 * @return list<string>
 */
function parityBlock(string $table): array
{
    $lines = parityDocument();
    $start = null;

    foreach ($lines as $index => $line) {
        if (preg_match('/^CREATE TABLE `?'.preg_quote($table, '/').'`? \(/', trim($line)) === 1) {
            $start = $index;

            break;
        }
    }

    if ($start === null) {
        throw new RuntimeException("DDL `{$table}` tidak ditemukan di 04 §5.");
    }

    $block = [];

    for ($i = $start; $i < count($lines); $i++) {
        $block[] = $lines[$i];

        if (str_starts_with(trim($lines[$i]), ')')) {
            break;
        }
    }

    return $block;
}

/**
 * Kolom menurut DDL dokumen.
 *
 * @return list<array{name: string, type: string, size: string, unsigned: bool, nullable: bool}>
 */
function parityColumns(string $table): array
{
    $columns = [];
    $block = parityBlock($table);

    foreach (array_slice($block, 1) as $raw) {
        // Buang komentar SQL dan koma penutup.
        $line = rtrim(trim((string) preg_replace('/\s--\s.*$/', '', $raw)), ',');

        // Baris penutup `) /* tbl */;` mengakhiri definisi kolom.
        if ($line === '' || str_starts_with($line, ')')) {
            continue;
        }

        if (preg_match('/^(KEY|CONSTRAINT|UNIQUE|PRIMARY|INDEX)\b/i', $line) === 1) {
            continue;
        }

        if (preg_match('/^`?([A-Za-z_][A-Za-z0-9_]*)`?\s+(.+)$/s', $line, $m) !== 1) {
            throw new RuntimeException("Baris DDL tidak dikenali pada `{$table}`: {$line}");
        }

        // Tipe = token pertama; sisanya diurai terpisah agar `UNSIGNED` dan
        // `(200)` tidak ikut terbaca sebagai bagian `rest`.
        if (preg_match('/^([A-Za-z]+)(\([^)]*\))?(.*)$/s', $m[2], $t) !== 1) {
            throw new RuntimeException("Tipe DDL tidak dikenali pada `{$table}.{$m[1]}`: {$m[2]}");
        }

        // Grup ketiga selalu ada (boleh kosong) karena regex di atas.
        $rest = $t[3];

        // Di MariaDB kolom PRIMARY KEY selalu NOT NULL walau DDL tidak
        // menulis kata `NOT NULL` (mis. `id ... AUTO_INCREMENT PRIMARY KEY`).
        $isPrimaryKey = preg_match('/\bPRIMARY KEY\b/i', $m[2]) === 1;

        $columns[] = [
            'name' => $m[1],
            'type' => strtolower($t[1]),
            // Grup opsional `(...)` hadir sebagai string kosong bila tidak ada.
            'size' => $t[2],
            'unsigned' => preg_match('/\bUNSIGNED\b/i', $rest) === 1,
            'nullable' => ! $isPrimaryKey && preg_match('/\bNOT NULL\b/i', $rest) !== 1,
        ];
    }

    return $columns;
}

/**
 * Kolom hasil migrasi, dinormalisasi ke bentuk pembanding.
 *
 * @return array<string, array{type: string, nullable: bool}>
 */
function parityActual(string $table): array
{
    $columns = [];

    foreach (DB::select("SHOW FULL COLUMNS FROM `{$table}`") as $row) {
        $type = strtolower((string) $row->Type);

        // MariaDB menambahkan lebar tampilan integer (`bigint(20)`) yang tidak
        // bermakna; lebarnya dibuang, `unsigned` dan `tinyint(1)` dipertahankan.
        if (preg_match('/^(tinyint|smallint|mediumint|int|bigint)\((\d+)\)/', $type, $m) === 1) {
            $keepWidth = $m[1] === 'tinyint' && $m[2] === '1';
            $type = str_replace($m[0], $m[1].($keepWidth ? '(1)' : ''), $type);
        }

        $columns[(string) $row->Field] = [
            'type' => $type,
            // `Null` bisa datang sebagai string 'NO'/'YES' atau boolean
            // tergantung driver; dinormalkan ke boolean.
            'nullable' => in_array(strtoupper((string) (is_bool($row->Null) ? ($row->Null ? 'YES' : 'NO') : $row->Null)), ['YES', '1'], true),
        ];
    }

    return $columns;
}

/**
 * Memetakan tipe DDL ke bentuk yang dipakai MariaDB.
 *
 * @param  array{type: string, size: string, unsigned: bool, nullable: bool}  $column
 */
function parityExpectedType(array $column): string
{
    $type = $column['type'];
    $unsigned = $column['unsigned'] && in_array($type, ['bigint', 'int', 'smallint', 'tinyint', 'mediumint'], true);

    return match ($type) {
        'bigint', 'int', 'smallint', 'mediumint', 'tinyint' => $type.$column['size'].($unsigned ? ' unsigned' : ''),
        'varchar', 'char' => $type.$column['size'],
        // Nilai enum ikut dibandingkan agar daftar opsi berbeda langsung gagal.
        'enum' => 'enum'.$column['size'],
        // MariaDB menyimpan JSON sebagai longtext + CHECK(JSON_VALID(...)).
        'json' => 'longtext',
        default => $type,
    };
}

/**
 * Tabel konten, statistik klik, dan media yang menjadi cakupan T-011.
 *
 * @return list<string>
 */
function parityTables(): array
{
    return [
        'units',
        'unit_programs',
        'content_blocks',
        'faqs',
        'facilities',
        'unit_facilities',
        'testimonials',
        'testimonial_units',
        'posts',
        'post_units',
        'content_revisions',
        'site_settings',
        'redirects',
        'spmb_clicks',
        'pages',
        'albums',
        'staff',
        'staff_units',
        'achievements',
        'events',
        'downloads',
        'announcements',
    ];
}

/**
 * Dataset per kolom: `[indeks kolom, tabel]`.
 *
 * Dipecah per kolom agar satu selisih menunjuk tepat satu nama kolom, bukan
 * menggagalkan seluruh tabel dan menyembunyikan selisih berikutnya.
 *
 * @return array<string, array{int, string}>
 */
function parityColumnCases(): array
{
    $cases = [];

    foreach (parityTables() as $table) {
        foreach (parityColumns($table) as $index => $column) {
            $cases["{$table}.{$column['name']}"] = [$index, $table];
        }
    }

    return $cases;
}

/**
 * Dataset per kolom untuk pemeriksaan tipe (sama dengan parityColumnCases,
 * dipisah agar nama uji tetap terbaca).
 *
 * @return array<string, array{int, string}>
 */
function parityTypeCases(): array
{
    return parityColumnCases();
}

/**
 * Nama constraint (FK + CHECK) pada satu tabel dari information_schema.
 *
 * @return list<string>
 */
function constraintNames(string $table): array
{
    $fk = DB::select(
        'SELECT CONSTRAINT_NAME AS name FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_TYPE = ?',
        [$table, 'FOREIGN KEY'],
    );

    $check = DB::select(
        'SELECT CONSTRAINT_NAME AS name FROM information_schema.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_TYPE = ?',
        [$table, 'CHECK'],
    );

    $names = [];

    foreach (array_merge($fk, $check) as $row) {
        $names[] = (string) $row->name;
    }

    return $names;
}

it('membuat semua tabel konten 04 §5.2 dan §5.3', function (string $table): void {
    expect(Schema::hasTable($table))->toBeTrue("Tabel `{$table}` belum dibuat.");
})->with(parityTables());

it('mencocokkan nama dan urutan kolom DDL', function (string $table): void {
    $documented = array_map(static fn (array $c): string => $c['name'], parityColumns($table));

    expect(array_keys(parityActual($table)))->toBe($documented, "Kolom `{$table}` berbeda dari 04 §5.");
})->with(parityTables());

it('mencocokkan tipe kolom DDL', function (int $index, string $table): void {
    $actual = parityActual($table);
    $column = parityColumns($table)[$index];
    $name = $column['name'];
    $expected = parityExpectedType($column);

    if (! array_key_exists($name, $actual)) {
        throw new RuntimeException("Kolom `{$table}.{$name}` tidak ada.");
    }

    expect($actual[$name]['type'])->toBe(
        $expected,
        "Tipe `{$table}.{$name}` diharapkan `{$expected}`, ditemukan `{$actual[$name]['type']}` (04 §5).",
    );
})->with(fn () => parityTypeCases());

it('mencocokkan nullability kolom DDL', function (int $index, string $table): void {
    $actual = parityActual($table);
    $column = parityColumns($table)[$index];

    expect($actual[$column['name']]['nullable'])->toBe(
        $column['nullable'],
        "Nullability `{$table}.{$column['name']}` berbeda dari 04 §5.",
    );
})->with(fn () => parityColumnCases());

it('memakai nama index dan unique key sesuai DDL', function (string $table): void {
    $block = implode("\n", parityBlock($table));

    preg_match_all('/\b(?:UNIQUE KEY|KEY|INDEX)\s+`?([a-z0-9_]+)`?/i', $block, $m);
    preg_match_all('/\bCONSTRAINT\s+`?([a-z0-9_]+)`?\s+FOREIGN KEY/i', $block, $fk);

    $expectedIndexes = array_values(array_unique($m[1]));

    // FK yang kolomnya sudah tercakup index biasa tidak membuat index
    // tersendiri di MariaDB; yang tetap wajib ada adalah constraint-nya.
    expect($expectedIndexes)->not->toBeEmpty("DDL `{$table}` tidak mendefinisikan index.");

    $actual = array_map(static fn (object $row): string => (string) $row->Key_name, DB::select("SHOW INDEX FROM `{$table}`"));

    foreach ($expectedIndexes as $key) {
        expect(in_array($key, $actual, true))->toBeTrue("Index `{$key}` pada `{$table}` tidak ada.");
    }

    // Primary key perdana dan constraint tanpa kolom FK eksplisit dilewati.
    $actualConstraints = constraintNames($table);

    foreach (array_values(array_unique($fk[1])) as $constraint) {
        expect(in_array($constraint, $actualConstraints, true))
            ->toBeTrue("Foreign key `{$constraint}` pada `{$table}` tidak ada.");
    }
})->with(parityTables());

/**
 * Tabel yang punya `CONSTRAINT ... CHECK` pada 04 §5.2.
 *
 * @return list<string>
 */
function parityCheckedTables(): array
{
    return ['testimonials', 'posts', 'redirects', 'events', 'announcements'];
}

it('memakai nama CHECK constraint sesuai DDL', function (string $table): void {
    preg_match_all('/\bCONSTRAINT\s+`?([a-z0-9_]+)`?\s+CHECK/i', implode("\n", parityBlock($table)), $m);

    $expected = array_values(array_unique($m[1]));

    expect($expected)->not->toBeEmpty("DDL `{$table}` tidak mendefinisikan CHECK.");

    $actual = constraintNames($table);

    foreach ($expected as $constraint) {
        expect(in_array($constraint, $actual, true))
            ->toBeTrue("CHECK `{$constraint}` pada `{$table}` tidak ada.");
    }
})->with(parityCheckedTables());

it('menutup index antrean revisi dengan scope_unit_id', function (): void {
    // 04 §5.2: idx_revisions_queue (status, scope_unit_id, created_at) hanya
    // terbentuk setelah generated column STORED tersedia.
    $columns = array_map(
        static fn (object $row): string => (string) $row->Column_name,
        DB::select('SHOW INDEX FROM `content_revisions` WHERE Key_name = ?', ['idx_revisions_queue']),
    );

    expect($columns)->toBe(['status', 'scope_unit_id', 'created_at']);
});

it('mendefinisikan kedua generated column scope_unit_id', function (): void {
    foreach (['content_revisions', 'site_settings'] as $table) {
        $row = DB::selectOne("SHOW FULL COLUMNS FROM `{$table}` WHERE Field = 'scope_unit_id'");

        expect($row)->not->toBeNull("Kolom `{$table}.scope_unit_id` tidak ada.");

        $extra = (string) $row->Extra;

        expect(str_contains($extra, 'STORED GENERATED'))
            ->toBeTrue("Kolom `{$table}.scope_unit_id` bukan STORED GENERATED (Extra: `{$extra}`).");
    }
});
