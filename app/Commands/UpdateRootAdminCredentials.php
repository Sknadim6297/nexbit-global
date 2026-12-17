<?php

declare(strict_types=1);

namespace App\Commands;

use App\Models\MemberProfileModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Shield\Models\UserModel;
use RuntimeException;
use Throwable;

/**
 * Safely rename the existing root admin/member ID and reset its password.
 * Password is accepted only through NEXBIT_ROOT_ADMIN_PASSWORD at runtime.
 */
class UpdateRootAdminCredentials extends BaseCommand
{
    protected $group       = 'Security';
    protected $name        = 'admin:update-root-credentials';
    protected $description = 'Dry-run or update the existing root admin identity and sponsor ID.';
    protected $usage       = 'admin:update-root-credentials [--new-root-id ROOT0001] [--dry-run] [--confirm UPDATE_ROOT_ADMIN]';
    protected $options     = [
        '--new-root-id' => 'Target root username and Member ID (default ROOT0001).',
        '--dry-run'     => 'Preview the target account and reference counts (default).',
        '--confirm'     => 'Must equal UPDATE_ROOT_ADMIN to apply the transaction.',
    ];

    public function run(array $params)
    {
        $targetId = strtoupper(trim((string) (CLI::getOption('new-root-id') ?? 'ROOT0001')));
        $confirm  = CLI::getOption('confirm');
        $dryRun   = CLI::getOption('dry-run') !== null || $confirm !== 'UPDATE_ROOT_ADMIN';

        if (! preg_match('/^[A-Z0-9]{1,32}$/', $targetId)) {
            CLI::error('Root ID must contain 1-32 letters or digits.');
            return EXIT_ERROR;
        }

        $db       = db_connect();
        $profiles = model(MemberProfileModel::class);
        $users    = model(UserModel::class);
        $roots    = $profiles->where('is_root_sponsor', 1)->findAll();
        if (count($roots) !== 1) {
            CLI::error('Expected exactly one existing root sponsor profile; found ' . count($roots) . '. No changes made.');
            return EXIT_ERROR;
        }

        $profile = $roots[0];
        $user    = $users->findById((int) $profile->user_id);
        if ($user === null || ! $user->inGroup('admin') || (int) $user->active !== 1) {
            CLI::error('The existing root profile is not linked to an active admin account. No changes made.');
            return EXIT_ERROR;
        }

        $collision = $profiles->where('member_id', $targetId)->first();
        if ($collision !== null && (int) $collision->user_id !== (int) $user->id) {
            CLI::error('Target Member ID already belongs to a different user. No changes made.');
            return EXIT_ERROR;
        }
        $usernameCollision = $users->where('username', $targetId)->first();
        if ($usernameCollision !== null && (int) $usernameCollision->id !== (int) $user->id) {
            CLI::error('Target username already belongs to a different user. No changes made.');
            return EXIT_ERROR;
        }

        $oldId = (string) $profile->member_id;
        $refs  = [
            'sponsor_relationships' => $db->table('sponsor_relationships')->where('sponsor_member_id', $oldId)->countAllResults(),
        ];
        if ($db->tableExists('purchase_sponsor_snapshots')
            && in_array('sponsor_member_id', $db->getFieldNames('purchase_sponsor_snapshots'), true)
        ) {
            $refs['purchase_sponsor_snapshots'] = $db->table('purchase_sponsor_snapshots')
                ->where('sponsor_member_id', $oldId)->countAllResults();
        }

        CLI::write(json_encode([
            'database' => (string) config('Database')->default['database'],
            'mode' => $dryRun ? 'DRY-RUN' : 'APPLY',
            'user_id' => (int) $user->id,
            'old_username' => (string) $user->username,
            'old_member_id' => $oldId,
            'target_id' => $targetId,
            'admin_group_preserved' => true,
            'sponsor_id_reference_counts' => $refs,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        if ($dryRun) {
            CLI::write('Dry run only. No database changes made.');
            return EXIT_SUCCESS;
        }

        $password = getenv('NEXBIT_ROOT_ADMIN_PASSWORD');
        if (! is_string($password) || strlen($password) < 8 || strlen($password) > 72) {
            CLI::error('Set NEXBIT_ROOT_ADMIN_PASSWORD through a secure runtime secret input (8-72 characters). No changes made.');
            return EXIT_ERROR;
        }

        $db->transBegin();
        try {
            $user->username = $targetId;
            $user->setPassword($password); // Shield hashes through its configured passwords service.
            if (! $users->save($user)) {
                throw new RuntimeException('Shield could not save the existing admin identity.');
            }

            if (! $profiles->update((int) $profile->id, ['member_id' => $targetId])) {
                throw new RuntimeException('Could not update the existing root member profile.');
            }
            $db->table('sponsor_relationships')->where('sponsor_member_id', $oldId)
                ->update(['sponsor_member_id' => $targetId]);
            if (array_key_exists('purchase_sponsor_snapshots', $refs)) {
                $db->table('purchase_sponsor_snapshots')->where('sponsor_member_id', $oldId)
                    ->update(['sponsor_member_id' => $targetId]);
            }

            if ($db->transStatus() === false) {
                throw new RuntimeException('Database transaction reported a failed write.');
            }
            $db->transCommit();
            CLI::write('Existing root admin updated. Set platform.rootSponsorId=' . $targetId . ' in the deployment environment.');
            return EXIT_SUCCESS;
        } catch (Throwable $e) {
            $db->transRollback();
            CLI::error($e->getMessage());
            return EXIT_ERROR;
        } finally {
            putenv('NEXBIT_ROOT_ADMIN_PASSWORD');
            unset($_ENV['NEXBIT_ROOT_ADMIN_PASSWORD'], $_SERVER['NEXBIT_ROOT_ADMIN_PASSWORD']);
        }
    }
}
