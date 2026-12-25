<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

function deployWorkflow(): string
{
    return str_replace("\r\n", "\n", File::get(base_path('.github/workflows/deploy.yml')));
}

/** Isi satu job (indentasi 4 spasi) tanpa memerlukan paket YAML. */
function workflowJob(string $name): string
{
    preg_match("/^    {$name}:\n((?:        .*\n|\n)+)/m", deployWorkflow(), $match);

    return $match[1] ?? '';
}

it('templat .htaccess storage sama dengan yang dipakai aplikasi (09 §7.3)', function (): void {
    $normalize = static fn (string $path): string => str_replace("\r\n", "\n", File::get($path));

    expect($normalize(base_path('deploy/htaccess/storage-public.htaccess')))
        ->toBe($normalize(storage_path('app/public/.htaccess')));
});

it('deploy hanya bisa dipicu manual dan tidak menyimpan rahasia di berkas', function (): void {
    preg_match('/^on:\n((?:[ \t].*\n|\n)+)/m', deployWorkflow(), $match);
    preg_match_all('/^    ([a-z_]+):/m', $match[1] ?? '', $triggers);

    expect($triggers[1])->toBe(['workflow_dispatch']);
    expect(deployWorkflow())->toContain('secrets.DEPLOY_SSH_KEY');
    expect(deployWorkflow())->not->toContain('PRIVATE KEY');
});

it('job build tidak bisa menjangkau rahasia deploy', function (): void {
    expect(workflowJob('build'))->toContain('composer install', 'npm ci');
    expect(workflowJob('build'))->not->toContain('secrets.');
    expect(workflowJob('build'))->not->toMatch('/^        environment:/m');
});

it('produksi hanya membangun tag versi, bukan cabang yang bernama sama', function (): void {
    expect(workflowJob('build'))->toContain(
        "ref: \${{ inputs.environment == 'production' && format('refs/tags/{0}', inputs.ref) || inputs.ref }}",
        '^v[0-9]+\.[0-9]+\.[0-9]+$',
    );
});

it('job deploy hanya mengunduh artefak lalu SSH', function (): void {
    $job = workflowJob('deploy');

    preg_match_all('/uses: (\S+)/', $job, $actions);

    expect($job)->toContain('needs: build', 'environment: ${{ inputs.environment }}', 'secrets.DEPLOY_SSH_KEY');

    foreach (['composer', 'npm ', 'actions/checkout'] as $forbidden) {
        expect($job)->not->toContain($forbidden);
    }

    expect($actions[1])->toHaveCount(1)
        ->and($actions[1][0])->toStartWith('actions/download-artifact@');
});

it('mengunci action pihak ketiga dan pengangkut artefak ke commit SHA', function (): void {
    preg_match_all('/uses: (\S+)/', deployWorkflow(), $actions);

    $unpinned = array_filter(
        $actions[1],
        static fn (string $action): bool => preg_match('#^actions/(checkout|setup-node)@#', $action) !== 1
            && preg_match('/@[0-9a-f]{40}$/', $action) !== 1,
    );

    expect($actions[1])->not->toBeEmpty()
        ->and($unpinned)->toBe([]);
});
